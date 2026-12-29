<?php
declare(strict_types=1);

namespace App\Contratos;

/** Se inyecta en el adaptador de Gemini: permite probarlo SIN internet. */
interface ClienteHttp
{
    /** @return array{codigo:int, cuerpo:string} codigo 0 = error de red */
    public function postJson(string $url, array $cabeceras, string $json): array;
}
