<?php
declare(strict_types=1);

namespace App\Infraestructura;

use App\Contratos\AlmacenConversacion;
use App\Dominio\Conversacion;

/** Guarda la conversación serializada en memoria (como lo haría la sesión, pero sin servidor web). */
final class AlmacenConversacionMemoria implements AlmacenConversacion
{
    private mixed $datos = null;

    public function cargar(): Conversacion
    {
        return Conversacion::desdeArreglo($this->datos);
    }

    public function guardar(Conversacion $conversacion): void
    {
        $this->datos = $conversacion->aArreglo();
    }
}
