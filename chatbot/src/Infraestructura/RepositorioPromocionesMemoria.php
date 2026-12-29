<?php
declare(strict_types=1);

namespace App\Infraestructura;

use App\Contratos\RepositorioPromociones;
use App\Dominio\Promocion;

final class RepositorioPromocionesMemoria implements RepositorioPromociones
{
    /** @param Promocion[] $promociones */
    public function __construct(private readonly array $promociones = []) {}

    public function vigentes(): array
    {
        return $this->promociones;
    }
}
