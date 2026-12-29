<?php
declare(strict_types=1);

namespace App\Dominio;

/**
 * Entidad: estado de la conversación de un cliente.
 *  - historial ACOTADO de turnos (invariante: nunca más de $maxTurnos), para la memoria de la IA;
 *  - productos mostrados recientemente ("¿y si llevo 2 de esos?");
 *  - flujo guiado en curso;
 *  - página desde la que escribe (solo para esta petición, no se guarda).
 *
 * No sabe DÓNDE se guarda: eso lo decide un AlmacenConversacion (sesión, memoria...).
 */
final class Conversacion
{
    public const MAX_TURNOS = 12;
    private const MAX_PRODUCTOS = 10;

    /** @var list<array{rol:string, texto:string}> */
    private array $turnos = [];
    /** @var int[] */
    private array $productosRecientes = [];
    private ?EstadoFlujo $flujo = null;
    private string $pagina = '';
    private int $productoEnPantalla = 0;

    public function __construct(private readonly int $maxTurnos = self::MAX_TURNOS) {}

    // ── Página actual (por petición) ──────────────────────────────
    public function ubicarEn(string $pagina, int $productoId): void
    {
        $this->pagina = $pagina;
        $this->productoEnPantalla = max(0, $productoId);
    }

    public function pagina(): string { return $this->pagina; }
    public function productoEnPantalla(): int { return $this->productoEnPantalla; }

    // ── Historial ─────────────────────────────────────────────────
    public function registrar(Mensaje $mensaje, Respuesta $respuesta): void
    {
        if (!$mensaje->esApertura()) {
            $this->agregarTurno('user', Texto::recortar($mensaje->texto(), 400));
        }
        $texto = $respuesta->texto;
        $ids = $respuesta->idsProductos();
        if ($ids !== []) {
            $texto .= "\n[Productos mostrados: IDs " . implode(', ', $ids) . ']';
            $this->productosRecientes = array_slice(array_values(array_unique(array_merge($ids, $this->productosRecientes))), 0, self::MAX_PRODUCTOS);
        }
        $this->agregarTurno('model', Texto::recortar($texto, 700));
    }

    /** @return list<array{rol:string, texto:string}> copia: el exterior no puede alterar el estado */
    public function turnos(): array { return $this->turnos; }
    public function cantidadTurnos(): int { return count($this->turnos); }
    /** @return int[] más recientes primero */
    public function productosRecientes(): array { return $this->productosRecientes; }

    // ── Flujos guiados ────────────────────────────────────────────
    public function flujo(): ?EstadoFlujo { return $this->flujo; }

    public function tieneFlujo(string $tipo): bool
    {
        return $this->flujo !== null && $this->flujo->tipo === $tipo;
    }

    public function iniciarFlujo(string $tipo, string $paso, array $datos = []): void
    {
        $this->flujo = new EstadoFlujo($tipo, $paso, $datos);
    }

    public function terminarFlujo(): void
    {
        $this->flujo = null;
    }

    // ── Persistencia (la usa el almacén) ──────────────────────────
    public function aArreglo(): array
    {
        return ['turnos' => $this->turnos, 'productos' => $this->productosRecientes, 'flujo' => $this->flujo?->aArreglo()];
    }

    public static function desdeArreglo(mixed $datos, int $maxTurnos = self::MAX_TURNOS): self
    {
        $c = new self($maxTurnos);
        if (!is_array($datos)) {
            return $c;
        }
        foreach ((array)($datos['turnos'] ?? []) as $t) {
            if (is_array($t) && in_array($t['rol'] ?? '', ['user', 'model'], true) && is_string($t['texto'] ?? null)) {
                $c->agregarTurno($t['rol'], $t['texto']);
            }
        }
        $c->productosRecientes = array_slice(array_values(array_filter(array_map('intval', (array)($datos['productos'] ?? [])))), 0, self::MAX_PRODUCTOS);
        $c->flujo = EstadoFlujo::desdeArreglo($datos['flujo'] ?? null);
        return $c;
    }

    private function agregarTurno(string $rol, string $texto): void
    {
        $this->turnos[] = ['rol' => $rol, 'texto' => $texto];
        if (count($this->turnos) > $this->maxTurnos) {
            $this->turnos = array_slice($this->turnos, -$this->maxTurnos);
        }
    }
}
