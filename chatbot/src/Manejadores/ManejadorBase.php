<?php
declare(strict_types=1);

namespace App\Manejadores;

use App\Contratos\Manejador;
use App\Dominio\{Conversacion, Intencion, Mensaje, Respuesta};

/**
 * Clase ABSTRACTA + patrón Template Method.
 * manejar() es el algoritmo fijo de la cadena (¿puedo? → respondo → si no, delego);
 * cada hijo solo completa los pasos puedeManejar(), responder() e intencion().
 */
abstract class ManejadorBase implements Manejador
{
    private ?Manejador $siguiente = null;

    final public function establecerSiguiente(Manejador $siguiente): Manejador
    {
        $this->siguiente = $siguiente;
        return $siguiente;   // permite encadenar: $a->establecerSiguiente($b)->establecerSiguiente($c)
    }

    final public function manejar(Mensaje $mensaje, Conversacion $conversacion): ?Respuesta
    {
        if ($this->puedeManejar($mensaje, $conversacion)) {
            $respuesta = $this->responder($mensaje, $conversacion);
            if ($respuesta !== null) {
                return $respuesta->conIntencionSiFalta($this->intencion());
            }
        }
        return $this->siguiente?->manejar($mensaje, $conversacion);
    }

    abstract protected function puedeManejar(Mensaje $mensaje, Conversacion $conversacion): bool;

    /** Devuelve null para dejar pasar el mensaje al siguiente eslabón. */
    abstract protected function responder(Mensaje $mensaje, Conversacion $conversacion): ?Respuesta;

    /** Intención con la que se registra la respuesta en las estadísticas. */
    abstract protected function intencion(): Intencion;
}
