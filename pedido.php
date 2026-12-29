<?php
require_once __DIR__ . '/includes/funciones.php';

$_base       = BASE_URL;
$_config_ws  = DB::config('whatsapp') ?? '';
$_page_title = 'Realizar Pedido — Dicho con Amor';
$_page_desc  = 'Finaliza tu pedido de flores, chocofresas o regalo personalizado. Confirmación inmediata por WhatsApp.';
$_page_url   = BASE_URL . 'pedido.php';

$whatsapp_url = '';
$pedido_id_confirmado = 0;
$items = carrito();
$confirmacion_pendiente = $_SESSION['pedido_confirmacion'] ?? null;
if (empty($items) && !$confirmacion_pendiente) { redirect('carrito.php'); }
if ($confirmacion_pendiente && isset($_GET['confirmado'])) {
    $whatsapp_url = (string)($confirmacion_pendiente['url'] ?? '');
    $pedido_id_confirmado = (int)($confirmacion_pendiente['id'] ?? 0);
    unset($_SESSION['pedido_confirmacion']);
}
$total = carritoSubtotal();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre    = mb_substr(trim($_POST['nombre']    ?? ''), 0, 120);
    $telefono  = mb_substr(trim($_POST['telefono']  ?? ''), 0, 30);
    $email     = mb_substr(trim($_POST['email']     ?? ''), 0, 120);
    $direccion = mb_substr(trim($_POST['direccion'] ?? ''), 0, 255);
    $notas     = mb_substr(trim($_POST['notas']     ?? ''), 0, 1000);

    if (!csrfCheck()) {
        $error = t('Sesión expirada. Recarga la página e intenta de nuevo.', 'Session expired. Reload the page and try again.');
    } elseif (!empty($_POST['web'])) {
        // Honeypot: un bot rellenó el campo oculto; se ignora sin dar pistas
        redirect('index.php');
    } elseif (!$nombre || !$telefono) {
        $error = t('Nombre y teléfono son requeridos.', 'Name and phone are required.');
    } elseif (strlen(preg_replace('/\D/', '', $telefono)) < 7) {
        $error = t('Ingresa un teléfono válido (mínimo 7 dígitos).', 'Enter a valid phone number (at least 7 digits).');
    } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = t('El correo electrónico no es válido.', 'The email address is not valid.');
    } elseif ($_sin_stock = productosSinStock()) {
        // Antes salía «Error al registrar el pedido» sin decir que el problema era el stock
        $error = t('No hay stock suficiente de: ', 'Not enough stock for: ') . implode(', ', $_sin_stock)
               . t('. Ajusta la cantidad o quita el producto en el carrito.', '. Adjust the quantity or remove it from the cart.');
    } elseif (!rateLimit('pedido', 5, 600)) {
        $error = t('Demasiados intentos. Espera unos minutos e intenta de nuevo.', 'Too many attempts. Please wait a few minutes.');
    } else {
        // Registrar el pedido en la BD con metodo_pago = whatsapp
        $pedido_id = crearPedido([
            'nombre'      => $nombre,
            'telefono'    => $telefono,
            'email'       => $email,
            'direccion'   => $direccion,
            'notas'       => $notas,
            'metodo_pago' => 'whatsapp',
            'total'       => $total,
        ], (int)($_SESSION['cupon_id'] ?? 0));

        if ($pedido_id) {
            unset($_SESSION['cupon_id']);

            // Aviso por correo a la tienda (opcional; si mail() falla, no afecta el pedido)
            $_mail_to = DB::config('email');
            if ($_mail_to && filter_var($_mail_to, FILTER_VALIDATE_EMAIL)) {
                $_lineas = [];
                foreach ($items as $it) {
                    $_q = (int)($it['qty'] ?? $it['cantidad'] ?? 1);
                    $_lineas[] = '- ' . $it['nombre'] . ' x' . $_q . ' = S/ ' . number_format($it['precio'] * $_q, 2);
                }
                $_cuerpo = "Nuevo pedido #{$pedido_id}\n\nCliente: {$nombre}\nTeléfono: {$telefono}\n"
                         . ($email ? "Correo: {$email}\n" : '')
                         . ($direccion ? "Dirección: {$direccion}\n" : '')
                         . ($notas ? "Notas: {$notas}\n" : '')
                         . "\n" . implode("\n", $_lineas) . "\n\nTotal: S/ " . number_format($total, 2) . "\n";
                $_cab = "Content-Type: text/plain; charset=UTF-8\r\nFrom: pedidos@" . parse_url(BASE_URL, PHP_URL_HOST);
                if ($email) { $_cab .= "\r\nReply-To: " . str_replace(["\r", "\n"], '', $email); }
                @mail($_mail_to, '=?UTF-8?B?' . base64_encode("Nuevo pedido #{$pedido_id} — Dicho con Amor") . '?=', $_cuerpo, $_cab);
            }

            // No redirigir automáticamente a un enlace externo: algunos navegadores
            // móviles bloquean la apertura de WhatsApp después de un POST.
            // Mostramos un botón real para que el cliente lo abra con un toque.
            $whatsapp_url = mensajeWhatsApp($pedido_id);
            $pedido_id_confirmado = $pedido_id;
            $_SESSION['pedido_confirmacion'] = ['id' => $pedido_id, 'url' => $whatsapp_url];
            vaciarCarrito();
            redirect('pedido.php?confirmado=1');
        } else {
            $error = t('Error al registrar el pedido. Intenta de nuevo.', 'Error placing order. Please try again.');
        }
    }
}

include __DIR__ . '/includes/header.php';
?>

<?php if ($whatsapp_url !== ''): ?>
<style>
.pedido-confirmado { max-width:720px; margin:3rem auto; padding:2rem 1.25rem; }
.pedido-confirmado-card { background:#fff; border:1px solid #eadfce; border-radius:18px; padding:clamp(1.25rem,4vw,2rem); box-shadow:0 8px 30px rgba(55,35,22,.08); text-align:center; }
.pedido-confirmado-card h1 { color:var(--afd-cafe); font-family:'Playfair Display',serif; }
.pedido-wa-action { display:flex; justify-content:center; align-items:center; gap:.6rem; width:100%; max-width:480px; margin:1.25rem auto .75rem; padding:1rem; border-radius:999px; background:#1fae59; color:#fff; text-decoration:none; font-weight:700; font-size:1.05rem; }
.pedido-wa-action:hover { color:#fff; background:#168d47; }
.pedido-ayuda { color:#71675f; font-size:.92rem; line-height:1.55; }
</style>
<main class="pedido-confirmado">
  <section class="pedido-confirmado-card">
    <div style="font-size:3rem;color:#1fae59;"><i class="bi bi-check-circle-fill"></i></div>
    <h1>¡Pedido registrado!</h1>
    <p>Tu pedido <strong>#<?php echo (int)$pedido_id_confirmado ?></strong> quedó guardado en nuestra tienda.</p>
    <p class="pedido-ayuda">Para terminar, pulsa el botón. Se abrirá WhatsApp con el detalle completo del pedido, incluidos todos los productos, cantidades, total y tus datos.</p>
    <a class="pedido-wa-action" href="<?php echo e($whatsapp_url) ?>" target="_blank" rel="noopener noreferrer">
      <i class="bi bi-whatsapp" style="font-size:1.35rem"></i> Abrir WhatsApp y enviar pedido
    </a>
    <p class="pedido-ayuda">Importante: WhatsApp prepara el mensaje, pero debes pulsar <strong>Enviar</strong> dentro de WhatsApp para que la tienda lo reciba.</p>
    <a href="<?php echo e(BASE_URL . 'catalogo.php') ?>">Volver al catálogo</a>
  </section>
</main>
<?php include __DIR__ . '/includes/footer.php'; exit; ?>
<?php endif; ?>


<style>
.pedido-wrap { max-width: 860px; margin: 0 auto; padding: 2rem 1rem 4rem; }
.pedido-titulo { font-family:'Playfair Display',serif; font-size:1.8rem; font-weight:700; color:var(--afd-cafe); margin-bottom:1.5rem; }
.pedido-card { background:#fff; border-radius:12px; box-shadow:0 2px 12px rgba(0,0,0,.07); padding:1.5rem; margin-bottom:1.25rem; }
.pedido-card h5 { font-weight:700; color:var(--afd-cafe); margin-bottom:1rem; font-size:1rem; }
.resumen-item { display:flex; justify-content:space-between; font-size:.9rem; margin-bottom:.4rem; }
.resumen-total { display:flex; justify-content:space-between; font-weight:700; font-size:1.1rem; color:var(--afd-cafe); border-top:2px solid var(--afd-borde); padding-top:.75rem; margin-top:.5rem; }
.btn-wa-submit { display:flex; align-items:center; justify-content:center; gap:.6rem; background:#25D366; color:#fff; border:none; border-radius:10px; padding:1rem; font-size:1.1rem; font-weight:700; width:100%; cursor:pointer; transition:background .2s; }
.btn-wa-submit:hover { background:#1ebe5d; }
.btn-wa-submit i { font-size:1.4rem; }
.volver-link { display:block; text-align:center; margin-top:.75rem; color:var(--afd-cafe2); font-size:.9rem; text-decoration:none; }
.volver-link:hover { text-decoration:underline; }
.wa-nota { background:#f0fdf4; border:1px solid #bbf7d0; border-radius:8px; padding:.75rem 1rem; font-size:.85rem; color:#166534; display:flex; gap:.5rem; align-items:flex-start; margin-bottom:1.25rem; }
</style>

<div class="pedido-wrap">
  <h1 class="pedido-titulo">
    <i class="bi bi-clipboard-check me-2"></i><?php echo t('Finalizar pedido','Place order') ?>
  </h1>

  <?php if ($error): ?>
  <div class="alert alert-danger"><?php echo e($error) ?></div>
  <?php endif; ?>

  <div class="wa-nota">
    <i class="bi bi-whatsapp" style="font-size:1.2rem;margin-top:1px;"></i>
    <span><?php echo t(
      'Al confirmar, se abrirá WhatsApp con el resumen de tu pedido. Solo escríbenos y coordinamos la entrega.',
      'On confirm, WhatsApp will open with your order summary. Just send it and we will coordinate delivery.'
    ) ?></span>
  </div>

  <div class="row g-4">

    <!-- Formulario -->
    <div class="col-lg-7">
      <form method="post" class="needs-validation" novalidate>
        <input type="hidden" name="csrf_token" value="<?php echo csrfToken() ?>">
        <div style="position:absolute;left:-9999px;" aria-hidden="true">
          <label>Web <input type="text" name="web" tabindex="-1" autocomplete="off"></label>
        </div>

        <div class="pedido-card">
          <h5><i class="bi bi-person me-2"></i><?php echo t('Tus datos','Your details') ?></h5>
          <div class="row g-3">
            <div class="col-sm-6">
              <label class="form-label"><?php echo t('Nombre completo *','Full name *') ?></label>
              <input type="text" name="nombre" class="form-control" required autocomplete="name"
                     value="<?php echo e($_POST['nombre'] ?? '') ?>" placeholder="Ej: María Quispe">
              <div class="invalid-feedback"><?php echo t('El nombre es requerido.','Name is required.') ?></div>
            </div>
            <div class="col-sm-6">
              <label class="form-label"><?php echo t('Teléfono / WhatsApp *','Phone / WhatsApp *') ?></label>
              <input type="tel" name="telefono" class="form-control" required autocomplete="tel" pattern="[0-9+\s\-]{7,20}" maxlength="30"
                     value="<?php echo e($_POST['telefono'] ?? '') ?>" placeholder="51XXXXXXXXX">
              <div class="invalid-feedback"><?php echo t('El teléfono es requerido.','Phone is required.') ?></div>
            </div>
            <div class="col-12">
              <label class="form-label"><?php echo t('Correo electrónico (opcional)','Email (optional)') ?></label>
              <input type="email" name="email" class="form-control" autocomplete="email"
                     value="<?php echo e($_POST['email'] ?? '') ?>"
                     placeholder="tu@correo.com">
            </div>
            <div class="col-12">
              <label class="form-label"><?php echo t('Dirección de entrega (opcional)','Delivery address (optional)') ?></label>
              <input type="text" name="direccion" class="form-control" autocomplete="street-address"
                     value="<?php echo e($_POST['direccion'] ?? '') ?>"
                     placeholder="<?php echo t('Calle, número, barrio…','Street, number, district…') ?>">
            </div>
            <div class="col-12">
              <label class="form-label"><?php echo t('Notas adicionales','Additional notes') ?></label>
              <textarea name="notas" class="form-control" rows="2"
                        placeholder="<?php echo t('Horario de entrega, dedicatoria, instrucciones…','Delivery time, dedication, special instructions…') ?>"><?php echo e($_POST['notas'] ?? '') ?></textarea>
            </div>
          </div>
        </div>

        <button type="submit" class="btn-wa-submit">
          <i class="bi bi-whatsapp"></i>
          <?php echo t('Confirmar y enviar por WhatsApp','Confirm & send via WhatsApp') ?>
        </button>
        <a href="<?php echo $_base ?>carrito.php" class="volver-link">
          <i class="bi bi-arrow-left me-1"></i><?php echo t('Volver al carrito','Back to cart') ?>
        </a>

      </form>
    </div>

    <!-- Resumen lateral -->
    <div class="col-lg-5">
      <div class="pedido-card sticky-top" style="top:1rem;">
        <h5><i class="bi bi-receipt me-2"></i><?php echo t('Tu pedido','Your order') ?></h5>
        <?php foreach ($items as $item):
          $q = (int)($item['qty'] ?? $item['cantidad'] ?? 1);
        ?>
        <div class="resumen-item">
          <span class="text-muted" style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
            <?php echo e($item['nombre']) ?> ×<?php echo $q ?>
          </span>
          <span class="fw-semibold"><?php echo moneda($item['precio'] * $q) ?></span>
        </div>
        <?php endforeach; ?>
        <div class="resumen-item text-muted">
          <span><?php echo t('Envío','Shipping') ?></span>
          <span><?php echo t('A coordinar','To arrange') ?></span>
        </div>
        <div class="resumen-total">
          <span><?php echo t('Total','Total') ?></span>
          <span><?php echo moneda($total) ?></span>
        </div>
      </div>
    </div>

  </div>
</div>

<script>
(function() {
  'use strict';
  document.querySelectorAll('.needs-validation').forEach(function(form) {
    form.addEventListener('submit', function(e) {
      if (!form.checkValidity()) {
        e.preventDefault();
        e.stopPropagation();
      }
      form.classList.add('was-validated');
    });
  });
})();
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
