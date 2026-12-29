<?php
declare(strict_types=1);

namespace App\Contratos;

use App\Dominio\Pedido;

interface RepositorioPedidos
{
    /** Devuelve el pedido SOLO si los últimos 4 dígitos del teléfono coinciden. */
    public function buscarVerificado(int $id, string $ultimos4): ?Pedido;
}
