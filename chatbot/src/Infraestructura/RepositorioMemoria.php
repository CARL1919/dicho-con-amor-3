<?php
declare(strict_types=1);

namespace App\Infraestructura;

use App\Contratos\{CatalogoProductos, RepositorioProductos};
use App\Dominio\{Categoria, FiltroProductos, Producto, Texto};

/**
 * Misma interfaz que RepositorioProductosPDO, pero con datos en memoria.
 * Sirve para probar la cadena completa sin base de datos.
 */
final class RepositorioMemoria implements RepositorioProductos, CatalogoProductos
{
    /**
     * @param Producto[]         $productos
     * @param Categoria[]        $categorias
     * @param array<int,int>     $categoriaDe idProducto => idCategoría
     * @param array<int,string>  $slugDe      idProducto => slug
     */
    public function __construct(
        private readonly array $productos,
        private readonly array $categorias = [],
        private readonly array $categoriaDe = [],
        private readonly array $slugDe = [],
    ) {}

    public function buscar(string $texto, int $limite = 5): array
    {
        $claves = array_filter(explode(' ', Texto::normalizar($texto)), static fn(string $w) => mb_strlen($w) >= 4);
        $res = [];
        foreach ($this->productos as $p) {
            $donde = Texto::normalizar($p->nombre . ' ' . $p->categoria);
            foreach ($claves as $k) {
                if (str_contains($donde, rtrim($k, 's'))) {
                    $res[] = $p;
                    break;
                }
            }
        }
        return array_slice($res, 0, $limite);
    }

    public function porIds(array $ids): array
    {
        $porId = [];
        foreach ($this->productos as $p) {
            $porId[$p->id] = $p;
        }
        return array_values(array_filter(array_map(static fn($id) => $porId[(int)$id] ?? null, $ids)));
    }

    public function categorias(): array
    {
        return array_values(array_filter($this->categorias, static fn(Categoria $c) => $c->totalProductos > 0));
    }

    public function filtrar(FiltroProductos $filtro): array
    {
        $aceptados = array_values(array_filter(
            $this->productos,
            fn(Producto $p) => $filtro->acepta($p, $this->categoriaDe[$p->id] ?? null, $this->slugDe[$p->id] ?? ''),
        ));
        $afinidad = static fn(Producto $p) => count(array_filter($filtro->palabras, static fn($w) => str_contains(Texto::normalizar($p->nombre), $w)));
        usort($aceptados, static fn(Producto $a, Producto $b) => $afinidad($b) <=> $afinidad($a));
        return array_slice($aceptados, 0, $filtro->limite);
    }
}
