<?php
declare(strict_types=1);

namespace App\Contratos;

use App\Dominio\ResumenCarrito;

/** Carrito del visitante (en la tienda vive en la sesión; en las pruebas, en memoria). */
interface Carrito
{
    public function resumen(): ResumenCarrito;
}
