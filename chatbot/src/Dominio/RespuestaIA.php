<?php
declare(strict_types=1);

namespace App\Dominio;

/** Objeto de valor: lo que devolvió el proveedor de IA, ya interpretado. */
final class RespuestaIA
{
    /**
     * @param int[]    $productosIds
     * @param string[] $sugerencias
     */
    public function __construct(
        public readonly string $texto,
        public readonly array $productosIds = [],
        public readonly array $sugerencias = [],
        public readonly bool $derivarHumano = false,
        public readonly string $modelo = '',
    ) {}
}
