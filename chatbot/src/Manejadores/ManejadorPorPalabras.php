<?php
declare(strict_types=1);

namespace App\Manejadores;

use App\Dominio\{Conversacion, Mensaje};

/**
 * Manejador que se activa con un botón del menú (BOTON) o con frases clave (PALABRAS).
 * Las subclases solo declaran sus constantes: herencia para una relación «es un».
 */
abstract class ManejadorPorPalabras extends ManejadorBase
{
    protected const BOTON = '';
    protected const PALABRAS = [];

    protected function puedeManejar(Mensaje $mensaje, Conversacion $conversacion): bool
    {
        return $this->coincide($mensaje, $conversacion);
    }

    protected function coincide(Mensaje $mensaje, Conversacion $conversacion): bool
    {
        return (static::BOTON !== '' && $mensaje->esBoton(static::BOTON)) || $mensaje->contieneAlguna(static::PALABRAS);
    }
}
