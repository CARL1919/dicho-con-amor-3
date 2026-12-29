<?php
declare(strict_types=1);

namespace App\Infraestructura;

use App\Contratos\RegistroMensajes;
use App\Dominio\{Mensaje, Respuesta};

/** Doble de pruebas del registro: guarda lo que se registraría en la tabla chatbot_mensajes. */
final class RegistroMensajesMemoria implements RegistroMensajes
{
    /** @var array<int, array{mensaje:string, origen:string, intencion:?string, util:?bool}> */
    public array $filas = [];

    public function registrar(Mensaje $mensaje, Respuesta $respuesta, string $pagina, int $tiempoMs): ?int
    {
        $id = count($this->filas) + 1;
        $this->filas[$id] = [
            'mensaje'   => $respuesta->mensajeSensible ? '[dato privado oculto]' : RegistroMensajesPDO::enmascarar($mensaje->texto()),
            'origen'    => $respuesta->origen->value,
            'intencion' => $respuesta->intencion?->value,
            'util'      => null,
        ];
        return $id;
    }

    public function valorar(int $id, bool $util): bool
    {
        if (!isset($this->filas[$id])) {
            return false;
        }
        $this->filas[$id]['util'] = $util;
        return true;
    }
}
