<?php
declare(strict_types=1);

namespace App\Manejadores;

use App\Contratos\{CatalogoProductos, Enlaces};
use App\Dominio\{Categoria, Conversacion, FiltroProductos, Intencion, Mensaje, Respuesta};

/** Muestra destacados y ofrece las categorías como botones. */
final class ManejadorCatalogo extends ManejadorInformativo
{
    protected const BOTON = '🌹 Ver productos';
    protected const PALABRAS = ['ver productos', 'mostrar productos', 'catalogo', 'que venden', 'que tienen', 'que ofrecen',
        'que productos', 'todos los productos'];

    public function __construct(
        private readonly CatalogoProductos $catalogo,
        private readonly Enlaces $enlaces,
    ) {}

    protected function responder(Mensaje $m, Conversacion $c): ?Respuesta
    {
        $nombres = array_map(static fn(Categoria $cat) => $cat->nombre, $this->catalogo->categorias());
        return Respuesta::texto('🌷 Estos son algunos de nuestros favoritos.'
            . ($nombres !== [] ? ' Tenemos: ' . implode(', ', $nombres) . '.' : '')
            . "\nTambién puedes escribirme el nombre de un producto, una ocasión o tu presupuesto.")
            ->conProductos($this->catalogo->filtrar(FiltroProductos::destacados()))
            ->conEnlace('Ver catálogo completo', $this->enlaces->tienda('catalogo.php'))
            ->conBotones(array_merge(['🎁 Ayúdame a elegir'], array_slice($nombres, 0, 5)));
    }

    protected function intencion(): Intencion { return Intencion::CATALOGO; }
}
