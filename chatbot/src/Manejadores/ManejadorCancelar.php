<?php
declare(strict_types=1);

namespace App\Manejadores;

use App\Dominio\{Conversacion, Intencion, Mensaje, Menu, Respuesta};

/** Primer eslabón: permite salir de un flujo guiado en cualquier momento. */
final class ManejadorCancelar extends ManejadorBase
{
    private const SALIDA = ['cancelar', 'salir', 'menu principal', 'menu', 'inicio', 'empezar de nuevo'];

    protected function puedeManejar(Mensaje $m, Conversacion $c): bool
    {
        return $c->flujo() !== null && ($m->contieneAlguna(self::SALIDA) || $m->esBoton(Menu::VOLVER));
    }

    protected function responder(Mensaje $m, Conversacion $c): ?Respuesta
    {
        $c->terminarFlujo();
        if (!$m->contieneAlguna(['cancelar', 'salir'])) {
            return null;   // "menú": el saludo mostrará el menú principal
        }
        return Respuesta::texto('Listo, lo dejamos ahí 👍 ¿En qué más te puedo ayudar?')->conBotones(Menu::PRINCIPAL);
    }

    protected function intencion(): Intencion { return Intencion::CANCELAR; }
}
