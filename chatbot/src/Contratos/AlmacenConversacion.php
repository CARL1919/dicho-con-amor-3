<?php
declare(strict_types=1);

namespace App\Contratos;

use App\Dominio\Conversacion;

/** Dónde se guarda la conversación entre mensajes (sesión PHP, memoria...). */
interface AlmacenConversacion
{
    public function cargar(): Conversacion;

    public function guardar(Conversacion $conversacion): void;
}
