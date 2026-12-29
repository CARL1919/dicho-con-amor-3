<?php
declare(strict_types=1);

namespace App\Infraestructura;

use App\Contratos\RepositorioPedidos;
use App\Dominio\Pedido;
use DateTimeImmutable;
use PDO;

final class RepositorioPedidosPDO implements RepositorioPedidos
{
    public function __construct(private readonly PDO $pdo) {}

    public function buscarVerificado(int $id, string $ultimos4): ?Pedido
    {
        if ($id <= 0 || preg_match('/^\d{4}$/', $ultimos4) !== 1) {
            return null;
        }
        $st = $this->pdo->prepare('SELECT id, nombre_cliente, telefono, estado, total, created_at FROM pedidos WHERE id = ?');
        $st->execute([$id]);
        $f = $st->fetch(PDO::FETCH_ASSOC);
        if (!is_array($f)) {
            return null;
        }
        $telefono = preg_replace('/\D+/', '', (string)$f['telefono']) ?? '';
        // hash_equals: comparación en tiempo constante (no revela cuántos dígitos acertó).
        if (strlen($telefono) < 4 || !hash_equals(substr($telefono, -4), $ultimos4)) {
            return null;
        }
        $st = $this->pdo->prepare('SELECT nombre_producto, cantidad FROM pedido_items WHERE pedido_id = ?');
        $st->execute([$id]);
        $items = array_map(
            static fn(array $i) => ['nombre' => (string)$i['nombre_producto'], 'cantidad' => (int)$i['cantidad']],
            $st->fetchAll(PDO::FETCH_ASSOC),
        );
        return new Pedido((int)$f['id'], (string)$f['nombre_cliente'], (string)$f['estado'], (float)$f['total'],
            new DateTimeImmutable((string)$f['created_at']), $items);
    }
}
