<?php
declare(strict_types=1);

namespace App\Manejadores;

use App\Contratos\{CatalogoProductos, Enlaces};
use App\Dominio\{Categoria, Conversacion, FiltroProductos, Intencion, Mensaje, Respuesta};

/** Productos de una categoría cuando el cliente la nombra ("chocofresas", "ver peluches"). */
final class ManejadorCategoria extends ManejadorInformativo
{
    public function __construct(
        private readonly CatalogoProductos $catalogo,
        private readonly Enlaces $enlaces,
    ) {}

    protected function coincide(Mensaje $m, Conversacion $c): bool
    {
        return $this->categoriaMencionada($m) !== null;
    }

    protected function responder(Mensaje $m, Conversacion $c): ?Respuesta
    {
        $cat = $this->categoriaMencionada($m);
        if ($cat === null) {
            return null;
        }
        $productos = $this->catalogo->filtrar(FiltroProductos::deCategoria($cat->id));
        return Respuesta::texto($productos !== []
                ? '🌸 Productos de ' . $cat->nombre . ':'
                : 'Todavía no hay productos publicados en ' . $cat->nombre . '.')
            ->conProductos($productos)
            ->conEnlace('Abrir catálogo', $this->enlaces->tienda('catalogo.php?categoria=' . $cat->id))
            ->conBotones(['🎁 Ayúdame a elegir', '🌹 Ver productos', '🎉 Promociones']);
    }

    private function categoriaMencionada(Mensaje $m): ?Categoria
    {
        foreach ($this->catalogo->categorias() as $cat) {
            if ($cat->esMencionadaEn($m)) {
                return $cat;
            }
        }
        return null;
    }

    protected function intencion(): Intencion { return Intencion::CATEGORIA; }
}
