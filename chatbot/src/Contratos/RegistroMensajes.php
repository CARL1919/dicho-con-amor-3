<?php
declare(strict_types=1);

namespace App\Contratos;

use App\Dominio\{Mensaje, Respuesta};

/** Bitácora de conversaciones para el panel «Asistente virtual» del administrador. */
interface RegistroMensajes
{
    /** Devuelve el ID del registro o null si no se pudo guardar (nunca rompe el chat). */
    public function registrar(Mensaje $mensaje, Respuesta $respuesta, string $pagina, int $tiempoMs): ?int;

    /** Valoración 👍 (true) / 👎 (false) del cliente sobre una respuesta suya. */
    public function valorar(int $id, bool $util): bool;
}
