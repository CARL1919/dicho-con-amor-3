<?php
declare(strict_types=1);

namespace App\Aplicacion;

use App\Contratos\{Carrito, CatalogoProductos, ConfiguracionTienda, Enlaces, Limitador, ProveedorIA, Reloj,
    RepositorioPedidos, RepositorioProductos, RepositorioPromociones};

/**
 * Objeto de parámetros: agrupa las dependencias (todas INTERFACES) que necesitan los manejadores.
 * La raíz de composición lo llena con implementaciones reales; las pruebas, con dobles en memoria.
 */
final class ServiciosTienda
{
    public function __construct(
        public readonly RepositorioProductos $productos,
        public readonly CatalogoProductos $catalogo,
        public readonly RepositorioPedidos $pedidos,
        public readonly RepositorioPromociones $promociones,
        public readonly ConfiguracionTienda $configuracion,
        public readonly Carrito $carrito,
        public readonly Enlaces $enlaces,
        public readonly Reloj $reloj,
        public readonly ProveedorIA $ia,
        public readonly Limitador $cuotaIA,
        public readonly Limitador $intentosPedido,
        public readonly string $negocio = 'Dicho con Amor',
    ) {}
}
