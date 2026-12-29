<?php
declare(strict_types=1);

namespace App\Infraestructura;

use App\Contratos\RepositorioPedidos;
use App\Dominio\Pedido;

final class RepositorioPedidosMemoria implements RepositorioPedidos
{
    /**
     * @param Pedido[]          $pedidos
     * @param array<int,string> $telefonos idPedido => teléfono
     */
    public function __construct(
        private readonly array $pedidos,
        private readonly array $telefonos,
    ) {}

    public function buscarVerificado(int $id, string $ultimos4): ?Pedido
    {
        $telefono = preg_replace('/\D+/', '', $this->telefonos[$id] ?? '') ?? '';
        if (strlen($telefono) < 4 || !hash_equals(substr($telefono, -4), $ultimos4)) {
            return null;
        }
        foreach ($this->pedidos as $p) {
            if ($p->id === $id) {
                return $p;
            }
        }
        return null;
    }
}
