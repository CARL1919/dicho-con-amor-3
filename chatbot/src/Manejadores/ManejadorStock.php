<?php
declare(strict_types=1);

namespace App\Manejadores;

use App\Contratos\{Enlaces, RepositorioProductos};
use App\Dominio\{Conversacion, Intencion, Mensaje, Producto, Respuesta};

/** Disponibilidad de productos concretos ("¿tienen stock de girasoles?"). El stock sale de la BD. */
final class ManejadorStock extends ManejadorInformativo
{
    protected const PALABRAS = ['stock', 'disponibilidad', 'disponible', 'disponibles', 'quedan', 'les queda', 'hay todavia'];

    public function __construct(
        private readonly RepositorioProductos $productos,
        private readonly Enlaces $enlaces,
    ) {}

    protected function responder(Mensaje $m, Conversacion $c): ?Respuesta
    {
        $lista = $this->productos->buscar($m->normalizado());
        if ($lista === []) {
            return null;   // que lo intente la IA o la búsqueda general
        }
        $lineas = array_merge(
            ['📦 Esto es lo que tenemos ahora mismo:'],
            array_map(static fn(Producto $p) => '• ' . $p->nombre . ': ' . $p->disponibilidad(), $lista),
        );
        return Respuesta::texto(implode("\n", $lineas))
            ->conProductos($lista)
            ->conEnlace('Confirmar disponibilidad', $this->enlaces->whatsapp('Hola, quisiera confirmar disponibilidad: ' . $m->texto()))
            ->conBotones(['🛒 Cómo comprar', '🚚 Delivery']);
    }

    protected function intencion(): Intencion { return Intencion::STOCK; }
}
