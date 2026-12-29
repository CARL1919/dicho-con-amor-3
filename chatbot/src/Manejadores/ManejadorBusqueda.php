<?php
declare(strict_types=1);

namespace App\Manejadores;

use App\Contratos\RepositorioProductos;
use App\Dominio\{Conversacion, Intencion, Mensaje, Origen, Respuesta};

/** Si la IA no respondió, busca en el catálogo con las palabras del cliente. */
final class ManejadorBusqueda extends ManejadorBase
{
    public function __construct(private readonly RepositorioProductos $productos) {}

    protected function puedeManejar(Mensaje $m, Conversacion $c): bool
    {
        return !$m->esApertura();
    }

    protected function responder(Mensaje $m, Conversacion $c): ?Respuesta
    {
        $lista = $this->productos->buscar($m->normalizado());
        return $lista === [] ? null
            : Respuesta::texto('🌷 Encontré estas opciones relacionadas con tu búsqueda:', Origen::BUSQUEDA)
                ->conProductos($lista)
                ->conBotones(['🛒 Cómo comprar', '🚚 Delivery', '💳 Formas de pago']);
    }

    protected function intencion(): Intencion { return Intencion::BUSQUEDA; }
}
