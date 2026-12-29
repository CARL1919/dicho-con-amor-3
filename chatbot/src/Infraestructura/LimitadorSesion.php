<?php
declare(strict_types=1);

namespace App\Infraestructura;

use App\Contratos\Limitador;

/** Ventana deslizante guardada en la sesión del visitante. */
final class LimitadorSesion implements Limitador
{
    public function __construct(
        private readonly int $maximo,
        private readonly int $ventanaSeg,
    ) {}

    public function permitir(string $clave): bool
    {
        $k = 'rl_' . $clave;
        $ahora = time();
        $marcas = array_values(array_filter((array)($_SESSION[$k] ?? []), fn($t) => is_int($t) && $t > $ahora - $this->ventanaSeg));
        $permitido = count($marcas) < $this->maximo;
        if ($permitido) {
            $marcas[] = $ahora;
        }
        $_SESSION[$k] = $marcas;
        return $permitido;
    }
}
