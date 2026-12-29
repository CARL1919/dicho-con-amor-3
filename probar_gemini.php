<?php
require_once __DIR__ . '/config/config.local.php';
header('Content-Type: text/plain; charset=utf-8');
if (!defined('GEMINI_API_KEY') || trim((string)GEMINI_API_KEY) === '' || GEMINI_API_KEY === 'PEGA_AQUI_TU_CLAVE') {
    http_response_code(400); exit("FALTA CONFIGURAR GEMINI_API_KEY en config/config.local.php\n");
}
if (!function_exists('curl_init')) {
    http_response_code(500); exit("ERROR: la extensión cURL no está habilitada en PHP.\n");
}
$model = defined('GEMINI_MODEL') ? GEMINI_MODEL : 'gemini-3.8-flash';
$payload = ['contents' => [['role' => 'user', 'parts' => [['text' => 'Responde solamente: Gemini funciona correctamente.']]]]];
$url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model) . ':generateContent';
$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'x-goog-api-key: ' . trim((string)GEMINI_API_KEY)],
    CURLOPT_POSTFIELDS => json_encode($payload), CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_TIMEOUT => 35,
    CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2
]);
$raw = curl_exec($ch); $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); $err = curl_error($ch); unset($ch);
echo "Modelo: {$model}\nHTTP: {$http}\n";
if ($raw === false) { echo "Error cURL: {$err}\nRevisa conexión HTTPS y certificados CA de PHP.\n"; exit; }
$data = json_decode($raw, true);
if ($http >= 200 && $http < 300) {
    $parts = $data['candidates'][0]['content']['parts'] ?? [];
    foreach ($parts as $part) if (isset($part['text'])) echo $part['text'] . "\n";
} else {
    echo "Error de Google: " . ($data['error']['message'] ?? 'Respuesta no reconocida') . "\n";
}
