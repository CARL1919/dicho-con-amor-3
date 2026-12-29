<?php
declare(strict_types=1);

namespace App\Manejadores;

use App\Contratos\ConfiguracionTienda;
use App\Dominio\{Conversacion, Intencion, Mensaje, Respuesta};

/** Dirección de la tienda y enlace al mapa. */
final class ManejadorUbicacion extends ManejadorInformativo
{
    protected const BOTON = '📍 Ubicación';
    protected const PALABRAS = ['ubicacion', 'ubicados', 'direccion', 'donde estan', 'donde queda', 'donde se encuentran',
        'tienda fisica', 'local fisico', 'su local', 'el local', 'mapa'];

    public function __construct(private readonly ConfiguracionTienda $config) {}

    protected function responder(Mensaje $m, Conversacion $c): ?Respuesta
    {
        $direccion = $this->config->valor('direccion') ?: 'Puno, Perú';
        return Respuesta::texto('📍 Nos encuentras en: ' . $direccion . '.')
            ->conEnlace('Ver en el mapa', $this->config->valor('mapa_url'))
            ->conBotones(['🕐 Horario', '🚚 Delivery', '👩‍💼 Hablar con una persona']);
    }

    protected function intencion(): Intencion { return Intencion::UBICACION; }
}
