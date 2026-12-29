<?php
declare(strict_types=1);

namespace App\Manejadores;

use App\Dominio\{Conversacion, Intencion, Mensaje, Respuesta};

/** Agradecimientos y despedidas cortas ("gracias", "chau"). */
final class ManejadorDespedida extends ManejadorPorPalabras
{
    protected const PALABRAS = ['gracias', 'muchas gracias', 'chau', 'chao', 'adios', 'hasta luego', 'nos vemos', 'ok gracias', 'listo gracias'];

    protected function coincide(Mensaje $m, Conversacion $c): bool
    {
        // "gracias, ¿y cuánto cuesta el ramo?" no es una despedida.
        return $m->cantidadPalabras() <= 4 && parent::coincide($m, $c);
    }

    protected function responder(Mensaje $m, Conversacion $c): ?Respuesta
    {
        return Respuesta::texto('¡Con mucho gusto! 💐 Gracias por escribirnos. Aquí estaré cuando necesites algo más.')
            ->conBotones(['🌹 Ver productos', '🎉 Promociones']);
    }

    protected function intencion(): Intencion { return Intencion::DESPEDIDA; }
}
