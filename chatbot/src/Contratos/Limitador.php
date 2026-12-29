<?php
declare(strict_types=1);

namespace App\Contratos;

interface Limitador
{
    /** true si la clave (p. ej. una IP) aún tiene cuota en la ventana actual. */
    public function permitir(string $clave): bool;
}
