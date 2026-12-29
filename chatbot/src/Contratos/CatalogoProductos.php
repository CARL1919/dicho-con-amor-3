<?php
declare(strict_types=1);

namespace App\Contratos;

use App\Dominio\{Categoria, FiltroProductos, Producto};

/**
 * Segregación de interfaces: navegar el catálogo es un contrato distinto de buscar.
 * Un mismo repositorio puede implementar ambos, pero cada manejador pide solo lo que usa.
 */
interface CatalogoProductos
{
    /** @return Categoria[] solo las que tienen productos publicados */
    public function categorias(): array;

    /** @return Producto[] */
    public function filtrar(FiltroProductos $filtro): array;
}
