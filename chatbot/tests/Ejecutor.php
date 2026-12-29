<?php
declare(strict_types=1);

/**
 * Mini-ejecutor de pruebas (sin Composer ni PHPUnit).
 * Cada prueba es una función anónima; si lanza una excepción, falla.
 */
final class Ejecutor
{
    private int $correctas = 0;
    /** @var string[] */
    private array $fallas = [];

    public function bloque(string $titulo): void
    {
        echo "\n" . $titulo . "\n";
    }

    public function prueba(string $nombre, callable $prueba): void
    {
        try {
            $prueba();
            $this->correctas++;
            echo "  OK    {$nombre}\n";
        } catch (Throwable $e) {
            $this->fallas[] = $nombre;
            echo "  FALLA {$nombre} → {$e->getMessage()} (" . basename($e->getFile()) . ':' . $e->getLine() . ")\n";
        }
    }

    public static function afirmar(bool $condicion, string $mensaje = 'afirmación falsa'): void
    {
        if (!$condicion) {
            throw new RuntimeException($mensaje);
        }
    }

    public static function iguales(mixed $esperado, mixed $obtenido, string $que = 'valor'): void
    {
        if ($esperado !== $obtenido) {
            throw new RuntimeException("{$que}: se esperaba " . var_export($esperado, true) . ', se obtuvo ' . var_export($obtenido, true));
        }
    }

    public static function lanza(string $claseExcepcion, callable $f): void
    {
        try {
            $f();
        } catch (Throwable $e) {
            self::afirmar($e instanceof $claseExcepcion, 'lanzó ' . $e::class . " en vez de {$claseExcepcion}");
            return;
        }
        throw new RuntimeException("no lanzó {$claseExcepcion}");
    }

    public function terminar(): int
    {
        $total = $this->correctas + count($this->fallas);
        echo "\nResultado: {$this->correctas} de {$total} correctas, " . count($this->fallas) . " con falla\n";
        return $this->fallas === [] ? 0 : 1;
    }
}
