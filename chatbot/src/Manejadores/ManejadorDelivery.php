<?php
declare(strict_types=1);

namespace App\Manejadores;

use App\Contratos\{Carrito, ConfiguracionTienda, Enlaces};
use App\Dominio\{Conversacion, Intencion, Mensaje, Respuesta, Texto};

/**
 * Delivery y envío gratis: calcula cuánto le falta al carrito del cliente.
 * El delivery es SOLO dentro de la ciudad de Puno: si el cliente nombra otra
 * ciudad, se lo decimos claramente antes de dar la información general.
 */
final class ManejadorDelivery extends ManejadorInformativo
{
    protected const BOTON = '🚚 Delivery';

    /** Ciudades y distritos fuera de la zona de reparto (texto normalizado, sin tildes). */
    private const OTRAS_CIUDADES = [
        'juliaca' => 'Juliaca', 'ilave' => 'Ilave', 'chucuito' => 'Chucuito', 'acora' => 'Acora',
        'juli' => 'Juli', 'yunguyo' => 'Yunguyo', 'desaguadero' => 'Desaguadero', 'puno rural' => 'zonas rurales',
        'azangaro' => 'Azángaro', 'ayaviri' => 'Ayaviri', 'lampa' => 'Lampa', 'huancane' => 'Huancané',
        'arequipa' => 'Arequipa', 'cusco' => 'Cusco', 'cuzco' => 'Cusco', 'tacna' => 'Tacna',
        // «Lima» solo como destino: la tienda está en el Jr. Lima de Puno
        'a lima' => 'Lima', 'para lima' => 'Lima', 'hasta lima' => 'Lima', 'en lima' => 'Lima',
        'moquegua' => 'Moquegua', 'otra ciudad' => 'otras ciudades', 'otras ciudades' => 'otras ciudades',
        'provincia' => 'provincias', 'provincias' => 'provincias', 'fuera de puno' => 'fuera de Puno',
    ];

    protected const PALABRAS = ['delivery', 'envio', 'envios', 'enviar', 'envian', 'entrega', 'entregan', 'despacho',
        'domicilio', 'mismo dia', 'llevan', 'reparto', 'reparten', 'llegan a', 'cobertura', 'zona de reparto'];

    public function __construct(
        private readonly ConfiguracionTienda $config,
        private readonly Carrito $carrito,
        private readonly Enlaces $enlaces,
    ) {}

    protected function responder(Mensaje $m, Conversacion $c): ?Respuesta
    {
        $otra = $this->otraCiudad($m);
        $texto = $otra !== null
            ? "🚚 Lo sentimos, no hacemos delivery a {$otra}: nuestras entregas son solo dentro de la ciudad de Puno."
            : '🚚 ' . $this->config->valor('info_delivery');

        $gratisDesde = (float)$this->config->valor('envio_gratis_desde');
        if ($otra === null && $gratisDesde > 0) {
            $texto .= "\n🎉 Envío gratis dentro de Puno en compras desde " . Texto::soles($gratisDesde) . '.';
            $carrito = $this->carrito->resumen();
            if (!$carrito->estaVacio()) {
                $falta = $carrito->faltaPara($gratisDesde);
                $texto .= $falta <= 0
                    ? "\n✅ Tu carrito (" . Texto::soles($carrito->subtotal) . ') ya alcanza el envío gratis.'
                    : "\n🛒 Tu carrito suma " . Texto::soles($carrito->subtotal) . '; te faltan ' . Texto::soles($falta) . ' para el envío gratis.';
            }
        }
        if ($otra !== null) {
            $texto .= "\nSi alguien puede recibirlo en Puno, con gusto coordinamos la entrega aquí.";
        }

        return Respuesta::texto($texto)
            ->conEnlace('Coordinar delivery', $this->enlaces->whatsapp('Hola, quisiera coordinar un delivery dentro de Puno.'))
            ->conBotones(['🛒 Cómo comprar', '💳 Formas de pago', '🕐 Horario']);
    }

    /** Si el mensaje nombra una ciudad fuera de la zona de reparto, devuelve su nombre. */
    private function otraCiudad(Mensaje $m): ?string
    {
        foreach (self::OTRAS_CIUDADES as $clave => $nombre) {
            if ($m->contieneAlguna([$clave])) {
                return $nombre;
            }
        }
        return null;
    }

    protected function intencion(): Intencion { return Intencion::DELIVERY; }
}
