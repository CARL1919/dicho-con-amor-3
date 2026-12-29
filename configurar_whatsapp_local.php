<?php
/**
 * Configuración temporal de WhatsApp para XAMPP local.
 * Accesible únicamente desde localhost. ELIMINAR este archivo después de usarlo.
 */
require_once __DIR__ . '/includes/funciones.php';

$host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
$ip   = (string)($_SERVER['REMOTE_ADDR'] ?? '');
$esLocal = in_array($host, ['localhost', 'localhost:80', '127.0.0.1', '127.0.0.1:80', '[::1]', '[::1]:80'], true)
    && in_array($ip, ['127.0.0.1', '::1'], true);

if (!$esLocal) {
    http_response_code(403);
    exit('Acceso permitido únicamente desde este equipo mediante localhost.');
}

$mensaje = '';
$error = '';
$actual = DB::config('whatsapp', '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    $numero = preg_replace('/\D+/', '', (string)($_POST['whatsapp'] ?? ''));

    if ($numero === '' || strlen($numero) < 8 || strlen($numero) > 15) {
        $error = 'Escribe el número completo con código de país, entre 8 y 15 dígitos.';
    } else {
        $existe = DB::get()->fetchOne("SELECT id FROM configuracion WHERE clave='whatsapp' LIMIT 1");
        if ($existe) {
            DB::get()->query("UPDATE configuracion SET valor=? WHERE clave='whatsapp'", [$numero]);
        } else {
            DB::get()->query("INSERT INTO configuracion (clave, valor) VALUES ('whatsapp', ?)", [$numero]);
        }
        $actual = $numero;
        $mensaje = 'Número de WhatsApp guardado correctamente.';
    }
}
$prueba = $actual !== '' ? 'https://wa.me/' . $actual . '?text=' . rawurlencode('Hola, estoy probando el WhatsApp de Dicho con Amor.') : '';
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Configurar WhatsApp — Dicho con Amor</title>
<style>
*{box-sizing:border-box}body{margin:0;padding:24px;background:#fff8f0;color:#352519;font:16px/1.5 Arial,sans-serif}
main{max-width:560px;margin:5vh auto;background:#fff;padding:28px;border:1px solid #eadcc8;border-radius:16px;box-shadow:0 8px 28px #3a210f18}
h1{font-family:Georgia,serif;color:#bd1234;margin-top:0}label{display:block;font-weight:bold;margin:18px 0 6px}
input{width:100%;padding:13px;border:1px solid #cdbb9d;border-radius:9px;font-size:18px}
button,.link{display:inline-block;margin-top:16px;padding:12px 18px;border:0;border-radius:9px;background:#c8102e;color:#fff;font-weight:bold;text-decoration:none;cursor:pointer}
.note{background:#fff4d8;padding:12px;border-radius:9px;font-size:14px}.ok{color:#147b45}.err{color:#b42318}
small{color:#66594d}
</style>
</head>
<body><main>
<h1>🌹 Dicho con Amor</h1>
<h2>Configurar WhatsApp de la tienda</h2>
<p>Escribe el número que usa tu WhatsApp personal. No necesitas compartirlo en el chat.</p>
<p class="note"><b>Formato:</b> Perú = 51 + los 9 dígitos del celular. Escribe solo números, sin +, espacios ni guiones. Ejemplo ficticio: 51987654321.</p>
<?php if ($mensaje): ?><p class="ok"><?= htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
<?php if ($error): ?><p class="err"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
<form method="post">
<?= csrfField() ?>
<label for="whatsapp">Número de WhatsApp</label>
<input id="whatsapp" name="whatsapp" type="tel" inputmode="numeric" maxlength="15" required value="<?= htmlspecialchars($actual, ENT_QUOTES, 'UTF-8') ?>" placeholder="519XXXXXXXX">
<button type="submit">Guardar número</button>
</form>
<?php if ($prueba): ?>
<a class="link" href="<?= htmlspecialchars($prueba, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">Probar WhatsApp</a>
<?php endif; ?>
<hr style="margin:24px 0;border:0;border-top:1px solid #eadcc8">
<p class="note"><b>Seguridad:</b> esta es una herramienta temporal para XAMPP local. Después de guardar y probar el número, elimina <code>configurar_whatsapp_local.php</code> de la carpeta principal del proyecto. Luego podrás cambiarlo desde Administración → Configuración.</p>
</main></body></html>
