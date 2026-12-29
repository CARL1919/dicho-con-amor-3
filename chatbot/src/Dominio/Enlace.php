<?php
declare(strict_types=1);

namespace App\Dominio;

/** Objeto de valor: un botón-enlace que acompaña a una respuesta. */
final class Enlace
{
    public function __construct(
        public readonly string $texto,
        public readonly string $url,
    ) {}
}
