<?php
declare(strict_types=1);

namespace App\Infraestructura;

use App\Contratos\ClienteHttp;

final class ClienteHttpCurl implements ClienteHttp
{
    public function __construct(private readonly int $tiempoMaximoSeg = 20) {}

    public function postJson(string $url, array $cabeceras, string $json): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $json,
            CURLOPT_HTTPHEADER     => $cabeceras,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => $this->tiempoMaximoSeg,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);
        $cuerpo = curl_exec($ch);
        $codigo = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($cuerpo === false) {
            error_log('ClienteHttpCurl: ' . curl_error($ch));
            $codigo = 0;
        }
        unset($ch);                                  // PHP 8.5: curl_close() está obsoleto y ensuciaba la respuesta del chat
        return ['codigo' => $codigo, 'cuerpo' => is_string($cuerpo) ? $cuerpo : ''];
    }
}
