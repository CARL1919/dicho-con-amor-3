<?php
declare(strict_types=1);

namespace App\Contratos;

use App\Dominio\{Conversacion, Mensaje, Respuesta};

/** Chain of Responsibility: cada eslabón responde o delega al siguiente. */
interface Manejador
{
    public function establecerSiguiente(Manejador $siguiente): Manejador;

    public function manejar(Mensaje $mensaje, Conversacion $conversacion): ?Respuesta;
}
