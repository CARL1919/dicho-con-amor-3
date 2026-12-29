<?php
require_once __DIR__ . '/includes/funciones.php';

$_base       = BASE_URL;
$_config_ws  = DB::config('whatsapp') ?? '';
$_page_title = 'Contacto — Dicho con Amor · Puno';
$_page_desc  = 'Contáctanos por WhatsApp o correo. Florería Dicho con Amor en Puno — atención personalizada y delivery a domicilio.';
$_page_url   = BASE_URL . 'contacto.php';

include __DIR__ . '/includes/header.php';

$wa  = numeroWhatsApp();
$wa_url = urlWhatsApp('Hola, necesito información');
$em  = DB::config('email');
$tn  = DB::config('nombre_tienda');
// Coordenadas aproximadas del centro de Puno, usadas solo como punto ficticio de demostración académica.
$mapa_referencial = 'https://www.google.com/maps?q=-15.8402218,-70.0218805';
$direccion_referencial = 'Jr. Lima 123, Puno, Perú';
?>

<div class="container py-5">
  <div class="section-title text-center mb-5" id="contacto">
    <h1><?php echo t('Contáctanos','Contact us') ?></h1>
    <p class="text-muted"><?php echo t('Estamos para ayudarte. Escríbenos por WhatsApp o por correo.','We\'re here to help. Message us on WhatsApp or by email.') ?></p>
    <?php if (!$wa): ?><div class="alert alert-warning d-inline-block">El WhatsApp de la tienda aún no está configurado. Puedes escribirnos por correo mientras tanto.</div><?php endif; ?>
  </div>

  <div class="row g-4 justify-content-center">
    <!-- WhatsApp card -->
    <div class="col-md-4 col-sm-6">
      <a href="<?php echo $wa ? htmlspecialchars($wa_url, ENT_QUOTES, 'UTF-8') : '#contacto' ?>"
         <?php echo $wa ? 'target="_blank" rel="noopener noreferrer"' : 'aria-disabled="true"' ?> class="text-decoration-none">
        <div class="card border-0 shadow-sm h-100 text-center p-4 card-hover">
          <i class="bi bi-whatsapp text-success" style="font-size:3rem;"></i>
          <h5 class="fw-bold mt-3">WhatsApp</h5>
          <p class="text-muted small"><?php echo t('Respuesta inmediata en horario de atención','Immediate reply during business hours') ?></p>
          <span class="badge bg-success px-3 py-2"><?php echo $wa ? t('Escribir ahora','Write now') : t('Configurar WhatsApp','WhatsApp not configured') ?></span>
        </div>
      </a>
    </div>

    <!-- Email card -->
    <div class="col-md-4 col-sm-6">
      <a href="mailto:<?php echo e($em) ?>" class="text-decoration-none">
        <div class="card border-0 shadow-sm h-100 text-center p-4 card-hover">
          <i class="bi bi-envelope-fill text-primary" style="font-size:3rem;"></i>
          <h5 class="fw-bold mt-3"><?php echo t('Correo electrónico','Email') ?></h5>
          <p class="text-muted small"><?php echo e($em) ?></p>
          <span class="badge bg-primary px-3 py-2"><?php echo t('Enviar correo','Send email') ?></span>
        </div>
      </a>
    </div>

    <!-- Ubicación card -->
    <div class="col-md-4 col-sm-6">
      <div class="card border-0 shadow-sm h-100 text-center p-4">
        <i class="bi bi-geo-alt-fill text-danger" style="font-size:3rem;"></i>
        <h5 class="fw-bold mt-3"><?php echo t('Ubicación','Location') ?></h5>
        <p class="text-muted small mb-1">Puno, Perú</p>
        <p class="small mb-2"><?php echo e($direccion_referencial) ?></p>
        <a href="<?php echo e($mapa_referencial) ?>" target="_blank" rel="noopener noreferrer" class="badge bg-danger text-decoration-none px-3 py-2">
          <?php echo t('Ver ubicación en el mapa','View location on map') ?>
        </a>
      </div>
    </div>
  </div>

  <!-- Horario -->
  <div class="card border-0 shadow-sm mt-5 mx-auto" style="max-width:500px;">
    <div class="card-body text-center">
      <i class="bi bi-clock text-dorado fs-2"></i>
      <h5 class="fw-bold mt-2"><?php echo t('Horario de atención','Business hours') ?></h5>
      <table class="table table-sm text-start mx-auto mt-3" style="max-width:320px;">
        <tr><td><?php echo t('Lunes - Viernes','Monday - Friday') ?></td><td class="fw-bold">8:00 - 18:00</td></tr>
        <tr><td><?php echo t('Sábado','Saturday') ?></td><td class="fw-bold">9:00 - 14:00</td></tr>
        <tr><td><?php echo t('Domingo','Sunday') ?></td><td class="text-muted"><?php echo t('Cerrado','Closed') ?></td></tr>
      </table>
      <p class="small text-muted mt-2">🕐 <?php echo t('Hora de Lima / Puno (GMT-5)','Lima / Puno time (GMT-5)') ?></p>
    </div>
  </div>
</div>

<style>
.card-hover{transition:.3s;cursor:pointer;}
.card-hover:hover{transform:translateY(-5px);box-shadow:0 10px 30px rgba(0,0,0,.12)!important;}
.text-dorado{color:var(--dorado);}
</style>

<?php include __DIR__ . '/includes/footer.php'; ?>
