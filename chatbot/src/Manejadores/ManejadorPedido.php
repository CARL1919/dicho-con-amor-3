<?php
declare(strict_types=1);

namespace App\Manejadores;

use App\Contratos\{Enlaces, Limitador, RepositorioPedidos};
use App\Dominio\{Conversacion, EstadoFlujo, Intencion, Mensaje, Menu, Pedido, Respuesta, Texto};

/**
 * Consulta del estado de un pedido dentro del chat.
 * Flujo: número de pedido → últimos 4 dígitos del teléfono → estado.
 * La verificación por teléfono evita consultar pedidos ajenos, y un Limitador
 * inyectado restringe los intentos (5 cada 10 minutos en la tienda).
 */
final class ManejadorPedido extends ManejadorFlujo
{
    protected const BOTON = '📦 Estado de mi pedido';
    protected const PALABRAS = ['mi pedido', 'estado de pedido', 'estado del pedido', 'estado de mi pedido', 'seguimiento',
        'rastrear', 'donde esta mi pedido', 'ya enviaron', 'consultar pedido', 'consultar mi pedido', 'llego mi pedido'];

    public function __construct(
        private readonly RepositorioPedidos $pedidos,
        private readonly Limitador $intentos,
        private readonly Enlaces $enlaces,
    ) {}

    protected function tipoFlujo(): string { return 'pedido'; }
    protected function intencion(): Intencion { return Intencion::PEDIDO; }

    protected function coincide(Mensaje $m, Conversacion $c): bool
    {
        // También "pedido 12", "pedido #12" o "#12".
        return parent::coincide($m, $c) || preg_match('/(?:^|\s)(?:pedido\s*(?:n[°ºo.]?\s*)?#?|#)\d{1,8}\b/iu', $m->texto()) === 1;
    }

    protected function iniciar(Mensaje $m, Conversacion $c): ?Respuesta
    {
        $numero = self::extraerNumero($m->texto());
        if ($numero !== null) {
            $c->iniciarFlujo('pedido', 'telefono', ['id' => $numero]);
            return $this->pedirTelefono($numero);
        }
        $c->iniciarFlujo('pedido', 'numero');
        return Respuesta::texto('📦 ¡Claro! Escríbeme el número de tu pedido (aparece en la confirmación, por ejemplo #12).')
            ->conBotones([Menu::VOLVER]);
    }

    protected function continuar(Mensaje $m, Conversacion $c, EstadoFlujo $flujo): ?Respuesta
    {
        if ($flujo->paso === 'numero') {
            $numero = self::extraerNumero($m->texto());
            if ($numero === null) {
                return null;
            }
            $c->iniciarFlujo('pedido', 'telefono', ['id' => $numero]);
            return $this->pedirTelefono($numero);
        }
        // Paso "telefono": el mensaje trae dígitos del teléfono → no se guarda en el registro.
        return $this->verificarTelefono($m, $c, (int)($flujo->datos['id'] ?? 0))?->comoMensajeSensible();
    }

    private function verificarTelefono(Mensaje $m, Conversacion $c, int $id): ?Respuesta
    {
        $digitos = preg_replace('/\D+/', '', $m->texto()) ?? '';
        if (strlen($digitos) < 4) {
            return $digitos === '' ? null
                : Respuesta::texto('Necesito los 4 últimos dígitos del teléfono con el que hiciste el pedido 🙏')->conBotones([Menu::VOLVER]);
        }
        $c->terminarFlujo();

        if (!$this->intentos->permitir('pedido')) {
            return Respuesta::texto('Por seguridad, alcanzaste el límite de consultas. Inténtalo en unos minutos o escríbenos por WhatsApp.')
                ->conEnlace('Consultar por WhatsApp', $this->enlaces->whatsapp('Hola, quisiera consultar el estado de mi pedido.'));
        }

        $pedido = $this->pedidos->buscarVerificado($id, substr($digitos, -4));
        if ($pedido === null) {
            return Respuesta::texto("No encontré un pedido #{$id} asociado a ese teléfono 😕. Revisa los datos e inténtalo de nuevo, o escríbenos y lo revisamos contigo.")
                ->conEnlace('Consultar por WhatsApp', $this->enlaces->whatsapp("Hola, quisiera consultar el estado de mi pedido #{$id}."))
                ->conBotones(['📦 Estado de mi pedido', Menu::VOLVER]);
        }
        return Respuesta::texto($this->describir($pedido))
            ->conEnlace('Escribir sobre este pedido', $this->enlaces->whatsapp("Hola, tengo una consulta sobre mi pedido #{$id}."))
            ->conBotones(['🌹 Ver productos', Menu::VOLVER]);
    }

    private function describir(Pedido $p): string
    {
        [$icono, $estado, $detalle] = $p->estadoLegible();
        $lineas = [
            "Hola {$p->nombreCorto()} 👋 Este es el estado de tu pedido #{$p->id}:",
            "{$icono} {$estado}. {$detalle}",
            '📅 Registrado el ' . $p->fecha->format('d/m/Y \a \l\a\s H:i'),
        ];
        if ($p->items !== []) {
            $lineas[] = '🧾 Productos:';
            foreach ($p->items as $it) {
                $lineas[] = '• ' . $it['nombre'] . ' x' . $it['cantidad'];
            }
        }
        $lineas[] = '💰 Total: ' . Texto::soles($p->total);
        return implode("\n", $lineas);
    }

    private function pedirTelefono(int $numero): Respuesta
    {
        return Respuesta::texto("Perfecto, pedido #{$numero}. 🔒 Para proteger tus datos, escríbeme los 4 últimos dígitos del teléfono que usaste en la compra.")
            ->conBotones([Menu::VOLVER]);
    }

    /** "#12", "pedido 12" o solo "12" (hasta 8 dígitos para no confundir con teléfonos). */
    private static function extraerNumero(string $texto): ?int
    {
        if (preg_match('/(?:#|pedido\s*(?:n[°ºo.]?\s*)?)(\d{1,8})\b/iu', $texto, $m) === 1
            || preg_match('/^\s*(\d{1,8})\s*$/', $texto, $m) === 1) {
            return (int)$m[1] > 0 ? (int)$m[1] : null;
        }
        return null;
    }
}
