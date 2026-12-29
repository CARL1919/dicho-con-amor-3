<?php
declare(strict_types=1);

namespace App\Infraestructura;

use App\Contratos\Reloj;
use DateTimeImmutable;

final class RelojSistema implements Reloj
{
    public function ahora(): DateTimeImmutable
    {
        return new DateTimeImmutable('now');
    }
}
