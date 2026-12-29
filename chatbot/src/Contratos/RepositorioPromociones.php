<?php
declare(strict_types=1);

namespace App\Contratos;

use App\Dominio\Promocion;

interface RepositorioPromociones
{
    /** @return Promocion[] activas, dentro de fecha y con usos disponibles */
    public function vigentes(): array;
}
