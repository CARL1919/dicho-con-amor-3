<?php
declare(strict_types=1);

namespace App\Manejadores;

use App\Contratos\{CatalogoProductos, Enlaces, RepositorioPromociones};
use App\Dominio\{Conversacion, FiltroProductos, Intencion, Mensaje, Respuesta};

/** Cupones vigentes y productos con precio de oferta. */
final class ManejadorPromociones extends ManejadorInformativo
{
    protected const BOTON = '🎉 Promociones';
    protected const PALABRAS = ['promocion', 'promociones', 'promo', 'promos', 'descuento', 'descuentos', 'cupon', 'cupones',
        'codigo de descuento', 'oferta', 'ofertas', 'rebaja'];

    public function __construct(
        private readonly RepositorioPromociones $promociones,
        private readonly CatalogoProductos $catalogo,
        private readonly Enlaces $enlaces,
    ) {}

    protected function coincide(Mensaje $m, Conversacion $c): bool
    {
        return $m->esBoton('🎁 Promociones') || parent::coincide($m, $c);   // botón de la versión anterior del widget
    }

    protected function responder(Mensaje $m, Conversacion $c): ?Respuesta
    {
        $promos = $this->promociones->vigentes();
        $ofertas = $this->catalogo->filtrar(FiltroProductos::enOferta());
        if ($promos === [] && $ofertas === []) {
            return Respuesta::texto('🎉 En este momento no tenemos promociones vigentes, pero puedes consultarnos por alguna oferta especial.')
                ->conEnlace('Consultar promociones', $this->enlaces->whatsapp('Hola, ¿tienen alguna promoción vigente?'))
                ->conBotones(['🌹 Ver productos', '🎁 Ayúdame a elegir']);
        }
        $lineas = [];
        if ($promos !== []) {
            $lineas[] = '🎉 Códigos de descuento vigentes:';
            foreach ($promos as $p) {
                $lineas[] = '• ' . $p->describir();
            }
            $lineas[] = 'Aplica el código en el carrito antes de enviar tu pedido.';
        }
        if ($ofertas !== []) {
            $lineas[] = ($promos !== [] ? "\n" : '') . '🏷️ Productos con precio de oferta:';
        }
        return Respuesta::texto(implode("\n", $lineas))
            ->conProductos($ofertas)
            ->conBotones(['🛒 Cómo comprar', '🌹 Ver productos']);
    }

    protected function intencion(): Intencion { return Intencion::PROMOCIONES; }
}
