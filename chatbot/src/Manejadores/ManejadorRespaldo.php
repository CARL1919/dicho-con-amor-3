<?php
declare(strict_types=1);

namespace App\Manejadores;

use App\Contratos\Enlaces;
use App\Dominio\{Conversacion, Intencion, Mensaje, Menu, Origen, Respuesta};

/** Null Object: último eslabón, garantiza que la cadena SIEMPRE devuelve algo. */
final class ManejadorRespaldo extends ManejadorBase
{
    public function __construct(private readonly Enlaces $enlaces) {}

    protected function puedeManejar(Mensaje $m, Conversacion $c): bool
    {
        return true;
    }

    protected function responder(Mensaje $m, Conversacion $c): ?Respuesta
    {
        return Respuesta::texto('🌼 No estoy seguro de haber entendido. Puedes elegir una opción del menú, '
            . 'contarme la ocasión y tu presupuesto, o escribirle a nuestro equipo.', Origen::RESPALDO)
            ->conBotones(Menu::PRINCIPAL)
            ->conEnlace('Consultar por WhatsApp', $this->enlaces->whatsapp('Hola, necesito ayuda con mi consulta: ' . $m->texto()));
    }

    protected function intencion(): Intencion { return Intencion::SIN_RESPUESTA; }
}
