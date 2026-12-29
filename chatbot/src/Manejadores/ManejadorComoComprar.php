<?php
declare(strict_types=1);

namespace App\Manejadores;

use App\Contratos\Enlaces;
use App\Dominio\{Conversacion, Intencion, Mensaje, Respuesta};

/** Pasos para comprar en la tienda. */
final class ManejadorComoComprar extends ManejadorInformativo
{
    protected const BOTON = '🛒 Cómo comprar';
    protected const PALABRAS = ['como comprar', 'como compro', 'como pido', 'como hago un pedido', 'hacer pedido',
        'hacer un pedido', 'pasos para comprar', 'como funciona la compra'];

    public function __construct(private readonly Enlaces $enlaces) {}

    protected function responder(Mensaje $m, Conversacion $c): ?Respuesta
    {
        return Respuesta::texto("🛒 ¿Cómo comprar?\n"
            . "1. Elige tu producto (puedes agregarlo desde aquí mismo con el botón «Agregar»).\n"
            . "2. Revisa tu carrito y aplica tu código de descuento si tienes uno.\n"
            . "3. Completa tus datos de entrega y envía el pedido.\n"
            . '4. Te contactamos para confirmar el pago y la entrega.')
            ->conEnlace('Ir al carrito', $this->enlaces->tienda('carrito.php'))
            ->conBotones(['🎁 Ayúdame a elegir', '💳 Formas de pago', '🚚 Delivery']);
    }

    protected function intencion(): Intencion { return Intencion::COMO_COMPRAR; }
}
