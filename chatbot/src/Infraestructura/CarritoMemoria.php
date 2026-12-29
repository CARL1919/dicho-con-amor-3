<?php
declare(strict_types=1);

namespace App\Infraestructura;

use App\Contratos\Carrito;
use App\Dominio\ResumenCarrito;

final class CarritoMemoria implements Carrito
{
    public function __construct(private readonly ResumenCarrito $resumen = new ResumenCarrito()) {}

    public function resumen(): ResumenCarrito
    {
        return $this->resumen;
    }
}
