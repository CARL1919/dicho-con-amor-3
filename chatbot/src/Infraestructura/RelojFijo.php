<?php
declare(strict_types=1);

namespace App\Infraestructura;

use App\Contratos\Reloj;
use DateTimeImmutable;

/** Doble de pruebas: siempre devuelve la misma hora. */
final class RelojFijo implements Reloj
{
    public function __construct(private readonly DateTimeImmutable $momento) {}

    public function ahora(): DateTimeImmutable
    {
        return $this->momento;
    }
}
