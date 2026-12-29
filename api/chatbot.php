<?php
declare(strict_types=1);
/**
 * api/chatbot.php — Punto de entrada HTTP del asistente (capa de PRESENTACIÓN).
 *
 * Es la RAÍZ DE COMPOSICIÓN: el ÚNICO lugar donde se hace «new» de las clases concretas
 * de infraestructura y se inyectan en el resto del sistema, que solo conoce interfaces.
 *
 * Petición:  POST JSON {"mensaje": "...", "pagina": "...", "producto_id": 0}
 *            POST JSON {"reiniciar": true}   |   {"valorar": 123, "util": true}
 *            Cabecera X-CSRF-Token con el token de la sesión.
 * Respuesta: JSON {texto, origen, productos?, enlace?, botones?, id?}
 */

use App\Aplicacion\{Autocargador, ChatbotFachada, FabricaCadena, PresentadorRespuesta, ServiciosTienda};
use App\Infraestructura\{AlmacenConversacionSesion, CarritoSesion, ConfiguracionPDO, EnlacesTienda, FabricaProveedores,
    LimitadorArchivo, LimitadorCompuesto, LimitadorSesion, RegistroMensajesPDO, RelojSistema, RepositorioPedidosPDO,
    RepositorioProductosPDO, RepositorioPromocionesPDO};

require_once __DIR__ . '/../includes/funciones.php';
$configLocal = __DIR__ . '/../config/config.local.php';   // clave privada: nunca llega al navegador ni a Git
if (is_file($configLocal)) {
    require_once $configLocal;
}
require_once __DIR__ . '/../chatbot/src/Aplicacion/Autocargador.php';
Autocargador::registrar(__DIR__ . '/../chatbot/src');

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

function responderJson(array $datos, int $estado = 200): never
{
    http_response_code($estado);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    responderJson(['texto' => 'Método no permitido.'], 405);
}
// Solo peticiones del propio sitio (token CSRF de la sesión).
if (!csrfCheck()) {
    responderJson(['texto' => 'Tu sesión se actualizó. Recarga la página para seguir conversando 🌸', 'recargar' => true], 403);
}
$entrada = json_decode((string)file_get_contents('php://input', false, null, 0, 20000), true);
if (!is_array($entrada)) {
    responderJson(['texto' => 'No pude leer tu mensaje. Inténtalo nuevamente.'], 400);
}

$enlaces = new EnlacesTienda(BASE_URL, numeroWhatsApp());
try {
    // ── Raíz de composición ───────────────────────────────────────────────
    $pdo      = DB::get()->pdo();
    $reloj    = new RelojSistema();
    $ip       = (string)($_SERVER['REMOTE_ADDR'] ?? 'desconocida');
    $temporal = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'afd_bot';
    $productos = new RepositorioProductosPDO($pdo, static fn(string $ruta): string => imgUrl($ruta));
    $claveIA  = defined('GEMINI_API_KEY') ? (string)GEMINI_API_KEY : '';

    $servicios = new ServiciosTienda(
        productos:      $productos,
        catalogo:       $productos,
        pedidos:        new RepositorioPedidosPDO($pdo),
        promociones:    new RepositorioPromocionesPDO($pdo, $reloj),
        configuracion:  new ConfiguracionPDO($pdo),
        carrito:        new CarritoSesion(),
        enlaces:        $enlaces,
        reloj:          $reloj,
        ia:             FabricaProveedores::crear([
                            'proveedor_ia'   => FabricaProveedores::proveedorSegunClave($claveIA),
                            'gemini_api_key' => $claveIA,
                            'gemini_modelo'  => defined('GEMINI_MODEL') ? (string)GEMINI_MODEL : '',
                        ]),
        cuotaIA:        new LimitadorArchivo($temporal . DIRECTORY_SEPARATOR . 'ia', 300, 86400),   // 300 consultas a la IA por IP al día
        intentosPedido: new LimitadorSesion(5, 600),                                                // 5 verificaciones de pedido cada 10 min
    );

    $bot = new ChatbotFachada(
        FabricaCadena::crear($servicios),
        new AlmacenConversacionSesion(),
        new RegistroMensajesPDO($pdo, RegistroMensajesPDO::sesionDe(session_id()), __DIR__ . '/../config/chatbot_mensajes.sql'),
        new LimitadorCompuesto(new LimitadorSesion(30, 60), new LimitadorArchivo($temporal . DIRECTORY_SEPARATOR . 'ip', 60, 60)),
        $ip,
    );

    // ── Casos de uso ──────────────────────────────────────────────────────
    if (!empty($entrada['reiniciar'])) {
        $bot->reiniciar();
        responderJson(['ok' => true]);
    }
    if (isset($entrada['valorar'])) {
        responderJson(['ok' => $bot->valorar((int)$entrada['valorar'], !empty($entrada['util']))]);
    }

    $pagina = preg_match('/^[a-z_]{1,30}$/', (string)($entrada['pagina'] ?? '')) === 1 ? (string)$entrada['pagina'] : '';
    $resultado = $bot->conversar((string)($entrada['mensaje'] ?? ''), $pagina, max(0, (int)($entrada['producto_id'] ?? 0)));

    responderJson((new PresentadorRespuesta($enlaces))->aArreglo($resultado->respuesta, $resultado->idRegistro), $resultado->limitado ? 429 : 200);
} catch (Throwable $e) {
    error_log('Chatbot Dicho con Amor: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    responderJson([
        'texto'  => 'En este momento no pude consultar la tienda. Inténtalo otra vez o escríbenos por WhatsApp.',
        'enlace' => ['texto' => 'Hablar por WhatsApp', 'url' => urlWhatsApp()],
        'origen' => 'error',
    ]);
}
