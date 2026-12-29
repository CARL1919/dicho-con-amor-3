<?php


require_once __DIR__ . '/includes/admin_auth.php';
requirePerm('configuracion', 'ver');

$page_title = 'Configuración';
$msg = '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    csrfVerify();
    requirePerm('configuracion', 'editar');

    // Guardar WhatsApp en formato internacional, solo dígitos (sin + ni espacios).
    $wa_post = preg_replace('/\\D+/', '', (string)($_POST['whatsapp'] ?? ''));
    if ($wa_post !== '' && (strlen($wa_post) < 8 || strlen($wa_post) > 15)) {
        $msg = '<div class="alert alert-danger">El número de WhatsApp debe incluir el código de país y tener entre 8 y 15 dígitos. Ejemplo de formato: 519XXXXXXXX.</div>';
    } else {
    $_POST['whatsapp'] = $wa_post;
    foreach ($_POST as $clave => $valor) {
        if ($clave === 'csrf_token' || str_starts_with($clave, '_')) continue; // omitir campos ocultos
        $valor = trim($valor);
        $exists = DB::get()->fetchOne("SELECT id FROM configuracion WHERE clave=?", [$clave]);
        if ($exists) {
            DB::get()->query("UPDATE configuracion SET valor=? WHERE clave=?", [$valor, $clave]);
        } else {
            DB::get()->query("INSERT INTO configuracion (clave, valor) VALUES (?,?)", [$clave, $valor]);
        }
    }
    $msg = '<div class="alert alert-success"><i class="bi bi-check-circle me-2"></i>Configuración guardada.</div>';
    }
}

// Cargar todos los valores de config
$config_rows = DB::get()->fetchAll("SELECT clave, valor FROM configuracion");
$cfg = [];
foreach ($config_rows as $row) $cfg[$row['clave']] = $row['valor'];

function cfgVal(array $cfg, string $key, string $default=''): string {
    return htmlspecialchars($cfg[$key] ?? $default);
}

include __DIR__ . '/includes/admin_header.php';
?>

<?php echo $msg ?>

<form method="post">
    <?php echo csrfField() ?>
  <div class="row g-4">
    <!-- TIENDA -->
    <div class="col-lg-6">
      <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
          <h6 class="fw-bold mb-4"><i class="bi bi-shop me-2 text-primary"></i>Datos de la tienda</h6>
          <div class="mb-3">
            <label class="form-label">Nombre de la tienda</label>
            <input type="text" name="nombre_tienda" class="form-control" value="<?php echo cfgVal($cfg,'nombre_tienda','Tienda MYPE') ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Descripción corta (ES)</label>
            <input type="text" name="descripcion" class="form-control" value="<?php echo cfgVal($cfg,'descripcion') ?>" placeholder="Artesanías y productos de Puno">
          </div>
          <div class="mb-3">
            <label class="form-label">Descripción corta (EN)</label>
            <input type="text" name="descripcion_en" class="form-control" value="<?php echo cfgVal($cfg,'descripcion_en') ?>" placeholder="Crafts and products from Puno">
          </div>
          <div class="mb-3">
            <label class="form-label">Moneda (símbolo)</label>
            <input type="text" name="moneda" class="form-control" value="<?php echo cfgVal($cfg,'moneda','S/') ?>" style="max-width:100px;">
          </div>
        </div>
      </div>

      <!-- CONTACTO -->
      <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
          <h6 class="fw-bold mb-4"><i class="bi bi-telephone me-2 text-success"></i>Contacto</h6>
          <div class="mb-3">
            <label class="form-label">Número WhatsApp <small class="text-muted">(código de país + número, solo dígitos)</small></label>
            <div class="form-text mb-2">Perú: escribe 51 seguido de los 9 dígitos de tu celular. No escribas +, espacios ni guiones. Ejemplo: 51987654321.</div>
            <div class="input-group">
              <span class="input-group-text"><i class="bi bi-whatsapp text-success"></i></span>
              <input type="text" name="whatsapp" class="form-control" value="<?php echo cfgVal($cfg,'whatsapp') ?>" placeholder="519XXXXXXXX" inputmode="numeric" maxlength="15" autocomplete="tel">
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label">Email de contacto</label>
            <input type="email" name="email" class="form-control" value="<?php echo cfgVal($cfg,'email') ?>" placeholder="tienda@mype.com">
          </div>
          <div class="mb-3">
            <label class="form-label">Dirección física</label>
            <input type="text" name="direccion" class="form-control" value="<?php echo cfgVal($cfg,'direccion') ?>" placeholder="Jr. Lima 123, Puno">
          </div>
        </div>
      </div>
    </div>

    <!-- SEO & REDES -->
    <div class="col-lg-6">
      <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
          <h6 class="fw-bold mb-4"><i class="bi bi-share me-2 text-info"></i>Redes sociales</h6>
          <div class="mb-3">
            <label class="form-label"><i class="bi bi-facebook me-1 text-primary"></i>Facebook</label>
            <input type="text" name="facebook" class="form-control" value="<?php echo cfgVal($cfg,'facebook') ?>" placeholder="https://facebook.com/tienda">
          </div>
          <div class="mb-3">
            <label class="form-label"><i class="bi bi-instagram me-1" style="color:#E1306C;"></i>Instagram</label>
            <input type="text" name="instagram" class="form-control" value="<?php echo cfgVal($cfg,'instagram') ?>" placeholder="https://instagram.com/tienda">
          </div>
          <div class="mb-3">
            <label class="form-label"><i class="bi bi-tiktok me-1"></i>TikTok</label>
            <input type="text" name="tiktok" class="form-control" value="<?php echo cfgVal($cfg,'tiktok') ?>" placeholder="https://tiktok.com/@tienda">
          </div>
        </div>
      </div>

      <!-- ASISTENTE VIRTUAL -->
      <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
          <h6 class="fw-bold mb-1"><i class="bi bi-chat-heart me-2 text-danger"></i>Asistente virtual (chatbot)</h6>
          <p class="text-muted small mb-4">El asistente y la IA usan estos datos para responder. Escribe un dato por línea.</p>
          <div class="mb-3">
            <label class="form-label">Horario de atención</label>
            <textarea name="horario_atencion" class="form-control" rows="3" placeholder="Lunes a viernes: 8:00 a. m. – 6:00 p. m.&#10;Sábados: 9:00 a. m. – 2:00 p. m.&#10;Domingos: cerrado."><?php echo cfgVal($cfg,'horario_atencion') ?></textarea>
          </div>
          <div class="mb-3">
            <label class="form-label">Medios de pago</label>
            <textarea name="metodos_pago" class="form-control" rows="3" placeholder="Yape&#10;Plin&#10;Transferencia BCP&#10;Efectivo contra entrega"><?php echo cfgVal($cfg,'metodos_pago') ?></textarea>
            <div class="form-text">Si lo dejas vacío, el asistente indicará que los medios de pago se coordinan al confirmar el pedido.</div>
          </div>
          <div class="mb-3">
            <label class="form-label">Información de delivery</label>
            <textarea name="info_delivery" class="form-control" rows="2" placeholder="Hacemos delivery solo dentro de la ciudad de Puno. El costo se confirma al coordinar el pedido."><?php echo cfgVal($cfg,'info_delivery') ?></textarea>
          </div>
          <div class="mb-3">
            <label class="form-label">Envío gratis desde (S/)</label>
            <input type="number" min="0" step="0.01" name="envio_gratis_desde" class="form-control" style="max-width:160px;" value="<?php echo cfgVal($cfg,'envio_gratis_desde','0') ?>">
            <div class="form-text">0 = no aplica.</div>
          </div>
          <div class="mb-0">
            <label class="form-label">Enlace de Google Maps</label>
            <input type="url" name="mapa_url" class="form-control" value="<?php echo cfgVal($cfg,'mapa_url') ?>" placeholder="https://maps.app.goo.gl/...">
          </div>
        </div>
      </div>

      <!-- SEO -->
      <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
          <h6 class="fw-bold mb-4"><i class="bi bi-search me-2 text-warning"></i>SEO</h6>
          <div class="mb-3">
            <label class="form-label">Meta título</label>
            <input type="text" name="meta_titulo" class="form-control" value="<?php echo cfgVal($cfg,'meta_titulo') ?>" placeholder="Tienda MYPE — Artesanías Puno">
          </div>
          <div class="mb-3">
            <label class="form-label">Meta descripción</label>
            <textarea name="meta_descripcion" class="form-control" rows="3" placeholder="Compra artesanías, textiles y más de Puno..."><?php echo cfgVal($cfg,'meta_descripcion') ?></textarea>
          </div>
          <div class="mb-3">
            <label class="form-label">Keywords</label>
            <input type="text" name="meta_keywords" class="form-control" value="<?php echo cfgVal($cfg,'meta_keywords') ?>" placeholder="artesanías puno, textiles peru, candelaria">
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="d-flex gap-2 justify-content-end mt-2">
    <button type="submit" class="btn btn-marino px-5">
      <i class="bi bi-save me-2"></i>Guardar configuración
    </button>
  </div>
</form>

<style>
.btn-marino{background:#1B2A4A;color:#fff;border:none;}
.btn-marino:hover{background:#243454;color:#fff;}
</style>

<?php include __DIR__ . '/includes/admin_footer.php'; ?>
