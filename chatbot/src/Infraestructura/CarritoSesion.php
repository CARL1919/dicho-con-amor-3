<?php
declare(strict_types=1);

namespace App\Infraestructura;

use App\Contratos\Carrito;
use App\Dominio\ResumenCarrito;

/** Adaptador del carrito que la tienda guarda en $_SESSION['carrito']. */
final class CarritoSesion implements Carrito
{
    public function resumen(): ResumenCarrito
    {
        $items = [];
        $subtotal = 0.0;
        foreach ((array)($_SESSION['carrito'] ?? []) as $it) {
            if (!is_array($it)) {
                continue;
            }
            $cantidad = (int)($it['qty'] ?? $it['cantidad'] ?? 1);
            $precio = (float)($it['precio'] ?? 0);
            $items[] = ['producto' => (string)($it['nombre'] ?? ''), 'cantidad' => $cantidad, 'precio' => $precio];
            $subtotal += $precio * $cantidad;
        }
        return new ResumenCarrito($items, round($subtotal, 2));
    }
}
