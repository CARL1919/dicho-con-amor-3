<?php
declare(strict_types=1);

namespace App\Manejadores;

use App\Dominio\{Conversacion, EstadoFlujo, Mensaje, Respuesta};

/**
 * Conversación guiada de varios pasos (recomendador, consulta de pedido).
 * Template Method de segundo nivel: el algoritmo «continuar el flujo o iniciarlo»
 * es fijo (final) y cada hijo define iniciar() y continuar().
 */
abstract class ManejadorFlujo extends ManejadorPorPalabras
{
    abstract protected function tipoFlujo(): string;

    abstract protected function iniciar(Mensaje $mensaje, Conversacion $conversacion): ?Respuesta;

    /** Devuelve null si el mensaje no corresponde al paso actual (el cliente cambió de tema). */
    abstract protected function continuar(Mensaje $mensaje, Conversacion $conversacion, EstadoFlujo $flujo): ?Respuesta;

    final protected function puedeManejar(Mensaje $mensaje, Conversacion $conversacion): bool
    {
        return $conversacion->tieneFlujo($this->tipoFlujo()) || $this->coincide($mensaje, $conversacion);
    }

    final protected function responder(Mensaje $mensaje, Conversacion $conversacion): ?Respuesta
    {
        $flujo = $conversacion->flujo();
        if ($flujo !== null && $flujo->tipo === $this->tipoFlujo()) {
            $respuesta = $this->continuar($mensaje, $conversacion, $flujo);
            if ($respuesta !== null) {
                return $respuesta;
            }
            $conversacion->terminarFlujo();   // cambió de tema: el mensaje sigue por la cadena
        }
        return $this->coincide($mensaje, $conversacion) ? $this->iniciar($mensaje, $conversacion) : null;
    }
}
