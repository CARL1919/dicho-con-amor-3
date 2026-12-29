<?php
declare(strict_types=1);

namespace App\Infraestructura;

use App\Contratos\AlmacenConversacion;
use App\Dominio\Conversacion;

/**
 * Guarda la conversación en la sesión PHP del visitante (en el servidor).
 * Guardarla en el servidor evita que el navegador inyecte respuestas falsas en el contexto de la IA.
 */
final class AlmacenConversacionSesion implements AlmacenConversacion
{
    public function __construct(private readonly string $clave = 'afd_bot') {}

    public function cargar(): Conversacion
    {
        return Conversacion::desdeArreglo($_SESSION[$this->clave] ?? null);
    }

    public function guardar(Conversacion $conversacion): void
    {
        $_SESSION[$this->clave] = $conversacion->aArreglo();
    }
}
