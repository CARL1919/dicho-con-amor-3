<?php
declare(strict_types=1);

namespace App\Infraestructura;

use App\Contratos\{ClienteHttp, ProveedorIA};
use App\Dominio\{RespuestaIA, SolicitudIA};

/**
 * Patrón ADAPTER: traduce nuestro contrato ProveedorIA al formato JSON de la API de Gemini.
 *  - La clave llega por constructor (desde config/config.local.php), NUNCA escrita en el código,
 *    y viaja en la cabecera x-goog-api-key (no en la URL, así no queda en registros).
 *  - Pide una respuesta estructurada (responseSchema): texto + IDs de productos + sugerencias.
 *  - Si el modelo está saturado (429/5xx) reintenta; si no existe (400/404) pasa al de respaldo.
 *  - Depende de ClienteHttp (interfaz), no de cURL: se prueba sin internet.
 */
final class GeminiAdapter implements ProveedorIA
{
    private const URL = 'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent';
    public const MODELO_RESPALDO = 'gemini-3.5-flash-lite';
    private const SIN_CLAVE = ['', 'PEGA_AQUI_TU_CLAVE'];

    /** @var string[] */
    private readonly array $modelos;

    public function __construct(
        private readonly ClienteHttp $http,
        private readonly string $apiKey,
        string $modelo = self::MODELO_RESPALDO,
        private readonly int $tiempoMaximoSeg = 25,
        private readonly int $pausaReintentoMicroseg = 800_000,
    ) {
        $modelo = trim($modelo);
        // gemini-2.5-flash-lite ya no está disponible para claves nuevas (HTTP 404): no se usa como respaldo.
        $this->modelos = array_values(array_unique([$modelo !== '' ? $modelo : self::MODELO_RESPALDO, self::MODELO_RESPALDO]));
    }

    public function nombre(): string
    {
        return 'gemini:' . $this->modelos[0];
    }

    public function responder(SolicitudIA $solicitud): ?RespuestaIA
    {
        if (in_array(trim($this->apiKey), self::SIN_CLAVE, true)) {
            return null;   // sin clave: ni siquiera se llama a la API
        }
        $json = (string)json_encode($this->cuerpo($solicitud), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $cabeceras = ['Content-Type: application/json', 'x-goog-api-key: ' . trim($this->apiKey)];
        $inicio = microtime(true);

        foreach ($this->modelos as $modelo) {
            for ($intento = 1; $intento <= 2; $intento++) {
                if (microtime(true) - $inicio > $this->tiempoMaximoSeg - 4) {
                    return null;   // no dejar al cliente esperando
                }
                if ($intento > 1 && $this->pausaReintentoMicroseg > 0) {
                    usleep($this->pausaReintentoMicroseg);
                }
                $r = $this->http->postJson(sprintf(self::URL, rawurlencode($modelo)), $cabeceras, $json);
                if ($r['codigo'] === 0) {
                    return null;   // problema de red: no tiene sentido probar otro modelo
                }
                if ($r['codigo'] >= 200 && $r['codigo'] < 300) {
                    return $this->interpretar($r['cuerpo'], $modelo);
                }
                $error = json_decode($r['cuerpo'], true);
                error_log("Gemini ({$modelo}) HTTP {$r['codigo']}: " . (is_array($error) ? ($error['error']['message'] ?? '') : ''));
                if (in_array($r['codigo'], [400, 404], true)) {
                    continue 2;    // modelo no válido → siguiente modelo
                }
                if (!in_array($r['codigo'], [429, 500, 503], true)) {
                    return null;
                }
            }
        }
        return null;
    }

    private function cuerpo(SolicitudIA $s): array
    {
        return [
            'systemInstruction' => ['parts' => [['text' => $s->instrucciones]]],
            'contents' => $this->contenidos($s),
            'generationConfig' => [
                'temperature' => 0.5,
                'maxOutputTokens' => 1024,
                'responseMimeType' => 'application/json',
                'responseSchema' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'texto' => ['type' => 'STRING'],
                        'productos_ids' => ['type' => 'ARRAY', 'items' => ['type' => 'INTEGER']],
                        'sugerencias' => ['type' => 'ARRAY', 'items' => ['type' => 'STRING']],
                        'derivar_humano' => ['type' => 'BOOLEAN'],
                    ],
                    'required' => ['texto', 'productos_ids'],
                ],
            ],
        ];
    }

    /** Historial con roles alternados (user/model), como exige Gemini, y el contexto junto a la última pregunta. */
    private function contenidos(SolicitudIA $s): array
    {
        $contenidos = [];
        foreach ($s->historial as $t) {
            $rol = $t['rol'] === 'user' ? 'user' : 'model';
            if ($contenidos === [] && $rol !== 'user') {
                continue;   // debe empezar por el usuario
            }
            $ultimo = array_key_last($contenidos);
            if ($ultimo !== null && $contenidos[$ultimo]['role'] === $rol) {
                $contenidos[$ultimo]['parts'][0]['text'] .= "\n" . $t['texto'];
            } else {
                $contenidos[] = ['role' => $rol, 'parts' => [['text' => $t['texto']]]];
            }
        }
        $mensaje = "CONTEXTO:\n" . json_encode($s->contexto, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            . "\n\nMENSAJE DEL CLIENTE:\n" . $s->pregunta;
        $ultimo = array_key_last($contenidos);
        if ($ultimo !== null && $contenidos[$ultimo]['role'] === 'user') {
            $contenidos[$ultimo]['parts'][0]['text'] .= "\n\n" . $mensaje;
        } else {
            $contenidos[] = ['role' => 'user', 'parts' => [['text' => $mensaje]]];
        }
        return $contenidos;
    }

    private function interpretar(string $cuerpo, string $modelo): ?RespuestaIA
    {
        $data = json_decode($cuerpo, true);
        $texto = '';
        foreach ((array)($data['candidates'][0]['content']['parts'] ?? []) as $parte) {
            if (is_array($parte) && is_string($parte['text'] ?? null) && empty($parte['thought'])) {
                $texto .= $parte['text'];
            }
        }
        if (trim($texto) === '') {
            return null;
        }
        $json = json_decode($texto, true);
        if (!is_array($json) && preg_match('/\{.*\}/s', $texto, $m) === 1) {
            $json = json_decode($m[0], true);
        }
        if (!is_array($json)) {
            return new RespuestaIA(trim($texto), modelo: $modelo);   // texto libre: se usa igual
        }
        $respuesta = trim((string)($json['texto'] ?? ''));
        if ($respuesta === '') {
            return null;
        }
        return new RespuestaIA(
            $respuesta,
            array_values(array_map('intval', array_filter((array)($json['productos_ids'] ?? []), 'is_numeric'))),
            array_values(array_map('strval', array_filter((array)($json['sugerencias'] ?? []), 'is_string'))),
            !empty($json['derivar_humano']),
            $modelo,
        );
    }
}
