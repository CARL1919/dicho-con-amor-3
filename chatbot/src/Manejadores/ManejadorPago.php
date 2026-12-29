<?php
declare(strict_types=1);

namespace App\Manejadores;

use App\Contratos\{ConfiguracionTienda, Enlaces};
use App\Dominio\{Conversacion, Intencion, Mensaje, Respuesta};

/** Medios de pago (editables en Admin → Configuración). Si no están configurados, no los inventa. */
final class ManejadorPago extends ManejadorInformativo
{
    protected const BOTON = '💳 Formas de pago';
    protected const PALABRAS = ['formas de pago', 'forma de pago', 'medios de pago', 'metodos de pago', 'como pago', 'como pagar',
        'yape', 'plin', 'transferencia', 'efectivo', 'tarjeta', 'aceptan tarjeta'];

    public function __construct(
        private readonly ConfiguracionTienda $config,
        private readonly Enlaces $enlaces,
    ) {}

    protected function responder(Mensaje $m, Conversacion $c): ?Respuesta
    {
        $metodos = $this->config->valor('metodos_pago');
        if ($metodos !== '') {
            $lineas = array_filter(array_map('trim', explode("\n", $metodos)));
            $texto = "💳 Medios de pago aceptados:\n" . implode("\n", array_map(static fn($l) => '• ' . ltrim($l, '•- '), $lineas))
                . "\nLos datos para el pago se envían al confirmar tu pedido.";
        } else {
            $texto = '💳 Los medios de pago disponibles y los datos para pagar se confirman al coordinar tu pedido con la tienda.';
        }
        return Respuesta::texto($texto)
            ->conEnlace('Consultar por WhatsApp', $this->enlaces->whatsapp('Hola, ¿qué medios de pago aceptan?'))
            ->conBotones(['🛒 Cómo comprar', '🚚 Delivery']);
    }

    protected function intencion(): Intencion { return Intencion::PAGO; }
}
