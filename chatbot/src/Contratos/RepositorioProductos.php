<?php
declare(strict_types=1);

namespace App\Contratos;

use App\Dominio\Producto;

/** Repository: el dominio no sabe si los productos vienen de MariaDB, SQLite o memoria. */
interface RepositorioProductos
{
    /** @return Producto[] ordenados por relevancia */
    public function buscar(string $texto, int $limite = 5): array;

    /** @param int[] $ids  @return Producto[] en el mismo orden pedido, solo activos */
    public function porIds(array $ids): array;
}
