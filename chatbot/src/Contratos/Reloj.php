<?php
declare(strict_types=1);

namespace App\Contratos;

use DateTimeImmutable;

/** La hora llega inyectada para poder probar «buenos días / buenas noches» sin esperar. */
interface Reloj
{
    public function ahora(): DateTimeImmutable;
}
