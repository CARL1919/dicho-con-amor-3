<?php
/**
 * admin/chatbot.php — Analítica del asistente virtual.
 * Preguntas frecuentes, consultas sin respuesta, valoraciones, uso de la IA
 * y transcripciones de conversaciones (anónimas).
 */
require_once __DIR__ . '/includes/admin_auth.php';
require_once dirname(__DIR__) . '/chatbot/src/Aplicacion/Autocargador.php';
\App\Aplicacion\Autocargador::registrar(dirname(__DIR__) . '/chatbot/src');
requirePerm('reportes', 'ver');

use App\Dominio\Texto;
use App\Infraestructura\RegistroMensajesPDO;

$db = DB::get();
(new RegistroMensajesPDO($db->pdo(), '', dirname(__DIR__) . '/config/chatbot_mensajes.sql'))->asegurarTabla();

// ── Acciones ──────────────────────────────────────────────────────
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'depurar') {
    csrfVerify();
    requirePerm('configuracion', 'editar');
    $dias = in_array((int)($_POST['dias'] ?? 0), [30, 90, 180], true) ? (int)$_POST['dias'] : 90;
    $n = $db->query("DELETE FROM chatbot_mensajes WHERE created_at < DATE_SUB(NOW(), INTERVAL {$dias} DAY)")->rowCount();
    $msg = '<div class="alert alert-success"><i class="bi bi-check-circle me-2"></i>Se eliminaron ' . number_format($n) . " registros con más de {$dias} días.</div>";
}

$periodo = in_array((int)($_GET['dias'] ?? 30), [7, 30, 90], true) ? (int)($_GET['dias'] ?? 30) : 30;
$desde = "created_at >= DATE_SUB(CURDATE(), INTERVAL " . ($periodo - 1) . " DAY)";

// Exportar CSV del período
if (($_GET['exportar'] ?? '') === 'csv') {
    $filas = $db->fetchAll("SELECT created_at, sesion, pagina, mensaje, respuesta, origen, intencion, motor, tiempo_ms, util
                            FROM chatbot_mensajes WHERE {$desde} ORDER BY id");
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="chatbot_' . date('Ymd') . "_{$periodo}d.csv\"");
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // BOM para que Excel lea los acentos
    fputcsv($out, ['fecha', 'conversacion', 'pagina', 'mensaje', 'respuesta', 'origen', 'intencion', 'motor_ia', 'tiempo_ms', 'util'], ';', '"', '');
    foreach ($filas as $f) fputcsv($out, array_values($f), ';', '"', '');
    exit;
}

// ── Transcripción de una conversación ─────────────────────────────
$sesionVer = preg_match('/^[a-f0-9]{16}$/', (string)($_GET['sesion'] ?? '')) ? $_GET['sesion'] : '';

// ── Indicadores ───────────────────────────────────────────────────
$k = $db->fetchOne("SELECT COUNT(*) total,
        COUNT(DISTINCT sesion) conversaciones,
        SUM(origen = 'ia') ia,
        SUM(origen IN ('respaldo','error')) sin_respuesta,
        SUM(util = 1) utiles, SUM(util IS NOT NULL) valorados,
        AVG(CASE WHEN origen = 'ia' THEN tiempo_ms END) tiempo_ia,
        SUM(es_boton = 1) botones
    FROM chatbot_mensajes WHERE {$desde}");
$total = (int)$k['total'];
$pct = static fn($n, $d) => $d > 0 ? round($n * 100 / $d) : 0;

// Mensajes por día y por quién respondió
$porDia = $db->fetchAll("SELECT DATE(created_at) d,
        SUM(origen IN ('reglas','busqueda')) reglas, SUM(origen = 'ia') ia, SUM(origen IN ('respaldo','error')) sin
    FROM chatbot_mensajes WHERE {$desde} GROUP BY DATE(created_at)");
$mapa = array_column($porDia, null, 'd');
$serie = [];
for ($i = $periodo - 1; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-{$i} day"));
    $serie[] = [
        'fecha' => date('d/m', strtotime($d)),
        'reglas' => (int)($mapa[$d]['reglas'] ?? 0),
        'ia' => (int)($mapa[$d]['ia'] ?? 0),
        'sin' => (int)($mapa[$d]['sin'] ?? 0),
    ];
}

$intenciones = $db->fetchAll("SELECT COALESCE(intencion, 'Otro') intencion, COUNT(*) n, SUM(util = 0) negativos
    FROM chatbot_mensajes WHERE {$desde} GROUP BY intencion ORDER BY n DESC LIMIT 12");

$frecuentes = $db->fetchAll("SELECT mensaje_norm, MAX(mensaje) ejemplo, COUNT(*) n,
        SUM(origen IN ('respaldo','error')) sin_respuesta, SUM(origen = 'ia') ia
    FROM chatbot_mensajes WHERE {$desde} AND es_boton = 0 AND mensaje_norm <> ''
    GROUP BY mensaje_norm ORDER BY n DESC, MAX(id) DESC LIMIT 15");

$atencion = $db->fetchAll("SELECT id, sesion, created_at, mensaje, respuesta, origen, util, intencion
    FROM chatbot_mensajes WHERE {$desde} AND (origen IN ('respaldo','error') OR util = 0 OR intencion = 'IA-Derivada')
    ORDER BY id DESC LIMIT 20");

$conversaciones = $db->fetchAll("SELECT sesion, MIN(created_at) inicio, MAX(created_at) fin, COUNT(*) mensajes,
        SUM(origen = 'ia') ia, SUM(util = 1) up, SUM(util = 0) down,
        SUBSTRING_INDEX(GROUP_CONCAT(pagina ORDER BY id SEPARATOR ','), ',', 1) pagina
    FROM chatbot_mensajes WHERE {$desde} GROUP BY sesion ORDER BY MAX(id) DESC LIMIT 15");

$etiquetaOrigen = [
    'reglas' => ['Reglas', 'bg-primary-subtle text-primary'],
    'ia' => ['IA', 'bg-warning-subtle text-warning-emphasis'],
    'busqueda' => ['Búsqueda', 'bg-info-subtle text-info-emphasis'],
    'respaldo' => ['Sin respuesta', 'bg-danger-subtle text-danger'],
    'error' => ['Error', 'bg-danger-subtle text-danger'],
];
function badgeOrigen(array $mapa, string $o): string {
    [$t, $c] = $mapa[$o] ?? [$o, 'bg-secondary-subtle text-secondary'];
    return '<span class="badge ' . $c . '">' . esc($t) . '</span>';
}

$page_title = 'Asistente virtual';
include __DIR__ . '/includes/admin_header.php';
?>

<?php echo $msg ?>

<div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
  <div class="btn-group btn-group-sm" role="group" aria-label="Período">
    <?php foreach ([7 => '7 días', 30 => '30 días', 90 => '90 días'] as $d => $t): ?>
      <a href="?dias=<?php echo $d ?>" class="btn <?php echo $periodo === $d ? 'btn-dark' : 'btn-outline-dark' ?>"><?php echo $t ?></a>
    <?php endforeach; ?>
  </div>
  <a href="?dias=<?php echo $periodo ?>&exportar=csv" class="btn btn-sm btn-outline-success"><i class="bi bi-download me-1"></i>Exportar CSV</a>
</div>

<?php if ($sesionVer):
    $transcripcion = $db->fetchAll("SELECT * FROM chatbot_mensajes WHERE sesion = ? ORDER BY id", [$sesionVer]); ?>
<div class="card border-0 shadow-sm mb-4">
  <div class="card-body">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h6 class="fw-bold mb-0"><i class="bi bi-chat-text me-2"></i>Conversación <code><?php echo esc($sesionVer) ?></code></h6>
      <a href="?dias=<?php echo $periodo ?>" class="btn btn-sm btn-outline-secondary">Cerrar</a>
    </div>
    <div class="cb-chat">
    <?php foreach ($transcripcion as $t): ?>
      <?php if ($t['mensaje'] !== ''): ?>
        <div class="cb-burbuja cb-yo"><?php echo esc($t['mensaje']) ?></div>
      <?php endif; ?>
      <div class="cb-burbuja cb-bot">
        <?php echo nl2br(esc($t['respuesta'])) ?>
        <div class="cb-meta">
          <?php echo date('d/m H:i', strtotime($t['created_at'])) ?> · <?php echo badgeOrigen($etiquetaOrigen, $t['origen']) ?>
          <?php if ($t['intencion']): ?>· <?php echo esc($t['intencion']) ?><?php endif; ?>
          <?php if ($t['tiempo_ms']): ?>· <?php echo number_format((int)$t['tiempo_ms']) ?> ms<?php endif; ?>
          <?php if ($t['util'] !== null): ?>· <?php echo $t['util'] ? '👍' : '👎' ?><?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
    <?php if (!$transcripcion): ?><p class="text-muted mb-0">No hay mensajes para esta conversación.</p><?php endif; ?>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- Indicadores -->
<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card">
      <div class="stat-icon" style="background:#EEF2FF;color:#1F5FAD;"><i class="bi bi-chat-dots"></i></div>
      <div>
        <div class="fs-4 fw-bold"><?php echo number_format($total) ?></div>
        <div class="text-muted small">Mensajes en <?php echo number_format((int)$k['conversaciones']) ?> conversaciones</div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card">
      <div class="stat-icon" style="background:#E6FAF0;color:#2E7D5A;"><i class="bi bi-check2-circle"></i></div>
      <div>
        <div class="fs-4 fw-bold"><?php echo $pct($total - (int)$k['sin_respuesta'], $total) ?>%</div>
        <div class="text-muted small">Resueltos sin ayuda humana</div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card">
      <div class="stat-icon" style="background:#FFF7E6;color:#B7791F;"><i class="bi bi-stars"></i></div>
      <div>
        <div class="fs-4 fw-bold"><?php echo $pct((int)$k['ia'], $total) ?>%</div>
        <div class="text-muted small">Respondidos por IA<?php if ($k['tiempo_ia']): ?> · <?php echo number_format((float)$k['tiempo_ia'] / 1000, 1) ?> s prom.<?php endif; ?></div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card">
      <div class="stat-icon" style="background:#FFF1F0;color:#C53030;"><i class="bi bi-hand-thumbs-up"></i></div>
      <div>
        <div class="fs-4 fw-bold"><?php echo (int)$k['valorados'] ? $pct((int)$k['utiles'], (int)$k['valorados']) . '%' : '—' ?></div>
        <div class="text-muted small">Satisfacción (<?php echo number_format((int)$k['valorados']) ?> valoraciones)</div>
      </div>
    </div>
  </div>
</div>

<!-- Gráfico por día -->
<div class="card border-0 shadow-sm mb-4">
  <div class="card-body pb-2">
    <h6 class="fw-bold mb-1"><i class="bi bi-bar-chart me-2 text-primary"></i>Mensajes por día y quién respondió</h6>
    <p class="text-muted small mb-2">«Sin respuesta» son consultas que el asistente no pudo resolver: revísalas en la tabla de atención.</p>
    <div style="position:relative;height:220px;">
      <canvas id="chartBot" role="img" aria-label="Mensajes por día según quién respondió: reglas, IA o sin respuesta"></canvas>
    </div>
    <details class="mt-2 small">
      <summary class="text-muted">Ver como tabla</summary>
      <div class="table-responsive mt-2" style="max-height:240px;">
        <table class="table table-sm mb-0">
          <thead><tr><th>Día</th><th class="text-end">Reglas y búsqueda</th><th class="text-end">IA</th><th class="text-end">Sin respuesta</th></tr></thead>
          <tbody>
          <?php foreach (array_reverse($serie) as $s): if (!$s['reglas'] && !$s['ia'] && !$s['sin']) continue; ?>
            <tr><td><?php echo $s['fecha'] ?></td><td class="text-end"><?php echo $s['reglas'] ?></td><td class="text-end"><?php echo $s['ia'] ?></td><td class="text-end"><?php echo $s['sin'] ?></td></tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </details>
  </div>
</div>

<div class="row g-4 mb-4">
  <!-- Preguntas frecuentes -->
  <div class="col-lg-7">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-body">
        <h6 class="fw-bold mb-1"><i class="bi bi-question-circle me-2 text-info"></i>Preguntas más frecuentes</h6>
        <p class="text-muted small mb-3">Mensajes escritos por los clientes (no incluye clics en botones).</p>
        <div class="table-responsive">
          <table class="table table-sm align-middle mb-0">
            <thead><tr><th>Pregunta</th><th class="text-end">Veces</th><th>Respondió</th></tr></thead>
            <tbody>
            <?php foreach ($frecuentes as $f): ?>
              <tr>
                <td><?php echo esc(Texto::recortar($f['ejemplo'], 90)) ?></td>
                <td class="text-end fw-semibold"><?php echo (int)$f['n'] ?></td>
                <td>
                  <?php if ((int)$f['sin_respuesta']): ?><span class="badge bg-danger-subtle text-danger">Sin respuesta ×<?php echo (int)$f['sin_respuesta'] ?></span>
                  <?php elseif ((int)$f['ia']): ?><span class="badge bg-warning-subtle text-warning-emphasis">IA</span>
                  <?php else: ?><span class="badge bg-primary-subtle text-primary">Reglas</span><?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$frecuentes): ?><tr><td colspan="3" class="text-muted text-center py-3">Aún no hay mensajes en este período.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <!-- Intenciones -->
  <div class="col-lg-5">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-body">
        <h6 class="fw-bold mb-1"><i class="bi bi-diagram-3 me-2 text-success"></i>Temas atendidos</h6>
        <p class="text-muted small mb-3">Qué parte del asistente respondió cada mensaje.</p>
        <table class="table table-sm align-middle mb-0">
          <thead><tr><th>Tema</th><th class="text-end">Mensajes</th><th class="text-end">%</th><th class="text-end">👎</th></tr></thead>
          <tbody>
          <?php foreach ($intenciones as $it): ?>
            <tr>
              <td><?php echo esc($it['intencion']) ?></td>
              <td class="text-end"><?php echo (int)$it['n'] ?></td>
              <td class="text-end text-muted"><?php echo $pct((int)$it['n'], $total) ?>%</td>
              <td class="text-end <?php echo (int)$it['negativos'] ? 'text-danger fw-semibold' : 'text-muted' ?>"><?php echo (int)$it['negativos'] ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$intenciones): ?><tr><td colspan="4" class="text-muted text-center py-3">Sin datos.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- Requieren atención -->
<div class="card border-0 shadow-sm mb-4">
  <div class="card-body">
    <h6 class="fw-bold mb-1"><i class="bi bi-exclamation-triangle me-2 text-danger"></i>Requieren atención</h6>
    <p class="text-muted small mb-3">Consultas sin respuesta, donde la IA no tenía el dato, o valoradas como «no útil». Úsalas para mejorar la configuración, el catálogo o las descripciones.</p>
    <div class="table-responsive">
      <table class="table table-sm align-middle mb-0">
        <thead><tr><th>Fecha</th><th>Cliente preguntó</th><th>El asistente respondió</th><th>Motivo</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($atencion as $a): ?>
          <tr>
            <td class="text-muted small text-nowrap"><?php echo date('d/m H:i', strtotime($a['created_at'])) ?></td>
            <td><?php echo esc(Texto::recortar($a['mensaje'], 80)) ?></td>
            <td class="small text-muted"><?php echo esc(Texto::recortar((string)$a['respuesta'], 110)) ?></td>
            <td><?php echo $a['util'] !== null && (int)$a['util'] === 0 ? '<span class="badge bg-danger-subtle text-danger">👎 No útil</span>' : ($a['intencion'] === 'IA-Derivada' ? '<span class="badge bg-warning-subtle text-warning-emphasis">IA sin el dato</span>' : badgeOrigen($etiquetaOrigen, $a['origen'])) ?></td>
            <td><a class="btn btn-sm btn-link p-0" href="?dias=<?php echo $periodo ?>&sesion=<?php echo esc($a['sesion']) ?>">Ver</a></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$atencion): ?><tr><td colspan="5" class="text-muted text-center py-3">🎉 Nada pendiente en este período.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Conversaciones recientes -->
<div class="card border-0 shadow-sm mb-4">
  <div class="card-body">
    <h6 class="fw-bold mb-1"><i class="bi bi-people me-2"></i>Conversaciones recientes</h6>
    <p class="text-muted small mb-3">Anónimas: no se guarda la IP ni datos de contacto; los números largos se ocultan.</p>
    <div class="table-responsive">
      <table class="table table-sm align-middle mb-0">
        <thead><tr><th>Inicio</th><th>Página</th><th class="text-end">Mensajes</th><th class="text-end">IA</th><th class="text-end">Valoración</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($conversaciones as $c): ?>
          <tr>
            <td class="small text-nowrap"><?php echo date('d/m H:i', strtotime($c['inicio'])) ?></td>
            <td class="small text-muted"><?php echo esc($c['pagina'] ?: '—') ?></td>
            <td class="text-end"><?php echo (int)$c['mensajes'] ?></td>
            <td class="text-end"><?php echo (int)$c['ia'] ?></td>
            <td class="text-end small"><?php echo (int)$c['up'] ? '👍' . (int)$c['up'] . ' ' : '' ?><?php echo (int)$c['down'] ? '👎' . (int)$c['down'] : '' ?><?php echo !(int)$c['up'] && !(int)$c['down'] ? '<span class="text-muted">—</span>' : '' ?></td>
            <td class="text-end"><a class="btn btn-sm btn-outline-primary py-0" href="?dias=<?php echo $periodo ?>&sesion=<?php echo esc($c['sesion']) ?>">Ver</a></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$conversaciones): ?><tr><td colspan="6" class="text-muted text-center py-3">Sin conversaciones en este período.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php if (hasPerm('configuracion', 'editar')): ?>
<form method="post" class="d-flex flex-wrap align-items-center gap-2 mb-4 small" onsubmit="return confirm('¿Eliminar definitivamente los registros antiguos del asistente? Esta acción no se puede deshacer.');">
  <?php echo csrfField() ?>
  <input type="hidden" name="accion" value="depurar">
  <span class="text-muted"><i class="bi bi-shield-lock me-1"></i>Privacidad: eliminar registros con más de</span>
  <select name="dias" class="form-select form-select-sm" style="width:auto;">
    <option value="30">30 días</option><option value="90" selected>90 días</option><option value="180">180 días</option>
  </select>
  <button class="btn btn-sm btn-outline-danger">Eliminar</button>
</form>
<?php endif; ?>

<style>
.cb-chat{display:flex;flex-direction:column;gap:8px;max-height:460px;overflow-y:auto;padding:6px;background:#FAF7F4;border-radius:10px}
.cb-burbuja{max-width:80%;padding:8px 12px;border-radius:12px;font-size:.86rem;line-height:1.4}
.cb-yo{align-self:flex-end;background:#c8102e;color:#fff;border-bottom-right-radius:3px}
.cb-bot{align-self:flex-start;background:#fff;border:1px solid #eee;border-bottom-left-radius:3px}
.cb-meta{font-size:.7rem;color:#888;margin-top:4px}
</style>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
  var serie = <?php echo json_encode($serie) ?>;
  var el = document.getElementById('chartBot');
  if (!el || typeof Chart === 'undefined') return;
  // Colores categóricos validados (orden fijo): azul, naranja, aqua.
  var ds = [
    { label: 'Reglas y búsqueda', key: 'reglas', color: '#257de0' },
    { label: 'IA', key: 'ia', color: '#f47230' },
    { label: 'Sin respuesta', key: 'sin', color: '#00b894' }
  ].map(function (s, i, arr) {
    return {
      label: s.label,
      data: serie.map(function (d) { return d[s.key]; }),
      backgroundColor: s.color,
      borderColor: '#ffffff',
      borderWidth: { top: 2, right: 0, bottom: 0, left: 0 },
      borderRadius: i === arr.length - 1 ? { topLeft: 4, topRight: 4 } : 0,
      borderSkipped: false,
      maxBarThickness: 28
    };
  });
  new Chart(el, {
    type: 'bar',
    data: { labels: serie.map(function (d) { return d.fecha; }), datasets: ds },
    options: {
      responsive: true, maintainAspectRatio: false,
      interaction: { mode: 'index', intersect: false },
      plugins: {
        legend: { position: 'top', align: 'end', labels: { boxWidth: 10, boxHeight: 10, color: '#444', font: { size: 11 } } },
        tooltip: { callbacks: { footer: function (items) {
          var t = items.reduce(function (s, it) { return s + it.parsed.y; }, 0);
          return 'Total: ' + t;
        } } }
      },
      scales: {
        x: { stacked: true, grid: { display: false }, ticks: { color: '#666', font: { size: 10 }, maxRotation: 0, autoSkip: true } },
        y: { stacked: true, beginAtZero: true, ticks: { precision: 0, color: '#666', font: { size: 10 } }, grid: { color: '#eeeeee' }, border: { display: false } }
      }
    }
  });
})();
</script>

<?php include __DIR__ . '/includes/admin_footer.php'; ?>
