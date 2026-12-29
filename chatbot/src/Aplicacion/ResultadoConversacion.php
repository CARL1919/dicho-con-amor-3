<?php
declare(strict_types=1);

namespace App\Aplicacion;

use App\Dominio\Respuesta;

/** Lo que devuelve la fachada: la respuesta, el ID del registro (para el 👍/👎) y si se aplicó el límite. */
final class ResultadoConversacion
{
    public function __construct(
        public readonly Respuesta $respuesta,
        public readonly ?int $idRegistro = null,
        public readonly bool $limitado = false,
    ) {}
}
