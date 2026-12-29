<?php
declare(strict_types=1);

namespace App\Infraestructura;

use App\Contratos\Limitador;

/** Doble de pruebas: cuenta en memoria, sin archivos ni sesión. */
final class LimitadorMemoria implements Limitador
{
    /** @var array<string,int> */
    private array $contador = [];

    public function __construct(private readonly int $maximo) {}

    public function permitir(string $clave): bool
    {
        $this->contador[$clave] = ($this->contador[$clave] ?? 0) + 1;
        return $this->contador[$clave] <= $this->maximo;
    }
}
