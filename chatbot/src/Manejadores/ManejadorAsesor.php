<?php
declare(strict_types=1);

namespace App\Manejadores;

use App\Contratos\{ConfiguracionTienda, Enlaces};
use App\Dominio\{Conversacion, Intencion, Mensaje, Respuesta};

/** Derivar a una persona del equipo por WhatsApp (o al formulario de contacto). */
final class ManejadorAsesor extends ManejadorPorPalabras
{
    protected const BOTON = '👩‍💼 Hablar con una persona';
    protected const PALABRAS = ['hablar con una persona', 'hablar con alguien', 'hablar con un asesor', 'hablar con una asesora',
        'hablar con un humano', 'persona real', 'asesor', 'asesora', 'vendedor', 'vendedora', 'atencion al cliente',
        'whatsapp', 'wsp', 'numero de contacto', 'telefono de la tienda', 'celular de la tienda'];

    public function __construct(
        private readonly Enlaces $enlaces,
        private readonly ConfiguracionTienda $config,
    ) {}

    protected function responder(Mensaje $m, Conversacion $c): ?Respuesta
    {
        $whatsapp = $this->enlaces->whatsapp('Hola, quisiera hablar con una persona del equipo.');
        if ($whatsapp !== null) {
            return Respuesta::texto('¡Claro! 💐 Nuestro equipo puede atenderte directamente por WhatsApp.')
                ->conEnlace('Hablar por WhatsApp', $whatsapp)
                ->conBotones(['🎁 Ayúdame a elegir', '🌹 Ver productos']);
        }
        $email = $this->config->valor('email');
        return Respuesta::texto('¡Claro! 💐 Puedes escribirnos por el formulario de contacto.' . ($email !== '' ? ' Correo: ' . $email . '.' : ''))
            ->conEnlace('Ir a contacto', $this->enlaces->tienda('contacto.php'))
            ->conBotones(['🌹 Ver productos']);
    }

    protected function intencion(): Intencion { return Intencion::ASESOR; }
}
