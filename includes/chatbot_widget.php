<?php
/**
 * includes/chatbot_widget.php — Burbuja de chat de Dicho con Amor.
 * Habla con api/chatbot.php. La conversación se guarda en sessionStorage
 * para que no se pierda al cambiar de página. Se incluye al final de footer.php.
 */
?>
<style>
#afdBot-btn{position:fixed;left:20px;bottom:24px;z-index:9500;width:58px;height:58px;border-radius:50%;border:none;background:#c8102e;color:#fff;box-shadow:0 4px 16px rgba(200,16,46,.45);cursor:pointer;display:flex;align-items:center;justify-content:center;transition:transform .2s}
#afdBot-btn:hover{transform:scale(1.07)}
#afdBot-btn svg{width:30px;height:30px}
#afdBot-btn .afdBot-dot{position:absolute;top:4px;right:4px;width:12px;height:12px;border-radius:50%;background:#d4a93c;border:2px solid #fff}
#afdBot{position:fixed;left:20px;bottom:94px;z-index:9600;width:360px;max-width:calc(100vw - 40px);height:520px;max-height:calc(100vh - 120px);background:#fff9f4;border-radius:18px;box-shadow:0 12px 40px rgba(42,26,10,.3);display:flex;flex-direction:column;overflow:hidden;font-family:'DM Sans',sans-serif;opacity:0;visibility:hidden;transform:translateY(14px) scale(.97);transform-origin:bottom left;transition:.25s ease}
#afdBot.abierto{opacity:1;visibility:visible;transform:none}
.afdBot-head{background:#c8102e;color:#fff;padding:12px 14px;display:flex;align-items:center;gap:10px}
.afdBot-avatar{width:38px;height:38px;border-radius:50%;background:#fff;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.afdBot-avatar svg{width:28px;height:28px}
.afdBot-title{font-family:'Cormorant Garamond',Georgia,serif;font-weight:700;font-size:1rem;line-height:1.1}
.afdBot-sub{font-size:.72rem;opacity:.9}
.afdBot-sub::before{content:'';display:inline-block;width:7px;height:7px;border-radius:50%;background:#7CFC9A;margin-right:5px}
.afdBot-close{margin-left:auto;background:none;border:none;color:#fff;font-size:1.5rem;line-height:1;cursor:pointer;opacity:.85}
.afdBot-msgs{flex:1;overflow-y:auto;padding:14px;display:flex;flex-direction:column;gap:10px}
.afdBot-msgs>*{flex-shrink:0}
.afdBot-msg{max-width:85%;padding:9px 12px;border-radius:14px;font-size:.88rem;line-height:1.4;white-space:pre-line;word-wrap:break-word}
.afdBot-msg.bot{background:#fff;color:#2a1a0a;border:1px solid #f0d8c8;border-bottom-left-radius:4px;align-self:flex-start}
.afdBot-msg.yo{background:#c8102e;color:#fff;border-bottom-right-radius:4px;align-self:flex-end}
.afdBot-prods{display:flex;gap:8px;overflow-x:auto;padding-bottom:4px;align-self:stretch}
.afdBot-prod{flex:0 0 130px;background:#fff;border:1px solid #f0d8c8;border-radius:12px;overflow:hidden;text-decoration:none !important;color:#2a1a0a !important}
.afdBot-prod img{width:100%;height:90px;object-fit:cover;display:block;background:#f3ece4}
.afdBot-prod div{padding:6px 8px;font-size:.75rem;line-height:1.25}
.afdBot-prod b{display:block;font-size:.8rem;margin-top:3px;color:#c8102e}
.afdBot-prod s{color:#999;font-weight:400;margin-left:4px}
.afdBot-prod .agotado{color:#999;font-size:.7rem}
.afdBot-card{flex:0 0 130px;display:flex;flex-direction:column;background:#fff;border:1px solid #f0d8c8;border-radius:12px;overflow:hidden}
.afdBot-card .afdBot-prod{flex:1 1 auto;border:none;border-radius:0}
.afdBot-add{border:none;border-top:1px solid #f0d8c8;background:#fff5f6;color:#c8102e;font-size:.75rem;font-weight:700;padding:6px 4px;cursor:pointer}
.afdBot-add:hover:not(:disabled){background:#c8102e;color:#fff}
.afdBot-add:disabled{opacity:.6;cursor:default}
.afdBot-msg a{color:inherit;text-decoration:underline;word-break:break-all}
.afdBot-hora{font-size:.62rem;opacity:.55;margin-top:-6px}
.afdBot-hora.yo{align-self:flex-end}
.afdBot-hora.bot{align-self:flex-start;display:flex;align-items:center;gap:6px}
.afdBot-voto{display:inline-flex;gap:2px}
.afdBot-voto button{background:none;border:none;padding:0 3px;font-size:.8rem;cursor:pointer;opacity:.7;filter:grayscale(1);transition:.15s}
.afdBot-voto button:hover,.afdBot-voto button:focus-visible{opacity:1;filter:none}
.afdBot-gracias{font-size:.66rem}
.afdBot-reset{background:none;border:none;color:#fff;font-size:1.05rem;line-height:1;cursor:pointer;opacity:.85;margin-left:auto;padding:4px}
.afdBot-reset:hover,.afdBot-close:hover{opacity:1}
.afdBot-reset + .afdBot-close{margin-left:2px}
.afdBot-link{align-self:flex-start;background:#25D366;color:#fff !important;text-decoration:none !important;font-size:.82rem;font-weight:700;padding:7px 14px;border-radius:20px}
.afdBot-link.otro{background:#2a1a0a}
.afdBot-chips{display:flex;flex-wrap:wrap;gap:6px}
.afdBot-chips button{background:#fff;border:1px solid #c8102e;color:#c8102e;border-radius:16px;padding:5px 11px;font-size:.78rem;cursor:pointer}
.afdBot-chips button:hover{background:#c8102e;color:#fff}
.afdBot-typing{align-self:flex-start;display:flex;gap:4px;padding:12px 14px;background:#fff;border:1px solid #f0d8c8;border-radius:14px}
.afdBot-typing span{width:7px;height:7px;border-radius:50%;background:#c8a0a0;animation:afdBotDot 1s infinite}
.afdBot-typing span:nth-child(2){animation-delay:.15s}.afdBot-typing span:nth-child(3){animation-delay:.3s}
@keyframes afdBotDot{0%,60%,100%{transform:none;opacity:.5}30%{transform:translateY(-4px);opacity:1}}
.afdBot-form{display:flex;gap:8px;padding:10px;border-top:1px solid #f0d8c8;background:#fff}
.afdBot-form input{flex:1;border:1px solid #f0d8c8;border-radius:20px;padding:9px 14px;font-size:.88rem;outline:none}
.afdBot-form input:focus{border-color:#c8102e}
.afdBot-form button{width:40px;height:40px;border-radius:50%;border:none;background:#c8102e;color:#fff;cursor:pointer;font-size:1.1rem}
.afdBot-form button:disabled{opacity:.5}
@media (max-width:600px){
  #afdBot{left:10px;right:10px;bottom:82px;width:auto;max-width:none;height:min(620px,calc(100dvh - 112px));max-height:calc(100dvh - 112px);border-radius:18px}
  #afdBot-btn{left:14px;bottom:16px}
  .afdBot-msg{font-size:.9rem;line-height:1.48}
  .afdBot-form{padding:9px}
}
@media (max-width:360px){
  #afdBot{left:7px;right:7px;bottom:76px;height:calc(100dvh - 100px);max-height:calc(100dvh - 100px)}
  .afdBot-prod{flex-basis:118px}
}
/* Ajustes táctiles y teclado virtual en móviles */
#afdBot{min-width:0;min-height:0}
.afdBot-head,.afdBot-form{flex-shrink:0}
.afdBot-msgs{min-height:0;overscroll-behavior:contain;-webkit-overflow-scrolling:touch}
.afdBot-form input{min-width:0;width:100%;min-height:42px}
.afdBot-form button,.afdBot-close,#afdBot-btn,.afdBot-chips button{touch-action:manipulation}
@media(max-width:600px){
  #afdBot{left:8px;right:8px;bottom:calc(76px + env(safe-area-inset-bottom));width:auto;height:calc(100dvh - 96px - env(safe-area-inset-bottom));max-height:calc(100dvh - 96px - env(safe-area-inset-bottom));}
  #afdBot-btn{bottom:calc(12px + env(safe-area-inset-bottom));}
  .afdBot-head{padding:11px 12px}
  .afdBot-msgs{padding:12px;gap:9px}
  .afdBot-prod{flex-basis:124px}
  .afdBot-form{padding:8px;gap:7px}
  .afdBot-form button{width:42px;height:42px;flex:0 0 42px}
}
@media(max-height:520px) and (max-width:900px){
  #afdBot{bottom:6px;height:calc(100dvh - 12px);max-height:calc(100dvh - 12px)}
  #afdBot-btn{bottom:12px}
}
</style>

<button id="afdBot-btn" type="button" aria-label="Abrir chat con Dicho con Amor" aria-expanded="false">
  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"/><circle cx="8.5" cy="12" r=".6" fill="currentColor"/><circle cx="12.5" cy="12" r=".6" fill="currentColor"/><circle cx="16.5" cy="12" r=".6" fill="currentColor"/></svg>
  <span class="afdBot-dot" aria-hidden="true"></span>
</button>

<section id="afdBot" role="dialog" aria-label="Chat de Dicho con Amor" aria-hidden="true">
  <header class="afdBot-head">
    <div class="afdBot-avatar">
      <svg viewBox="0 0 100 100" aria-hidden="true">
        <g fill="#e8566c"><?php for ($i = 0; $i < 8; $i++) echo '<ellipse cx="50" cy="27" rx="11" ry="21" transform="rotate(' . ($i * 45) . ' 50 50)"/>'; ?></g>
        <g fill="#c8102e"><?php for ($i = 0; $i < 8; $i++) echo '<ellipse cx="50" cy="35" rx="7" ry="13" transform="rotate(' . ($i * 45 + 22.5) . ' 50 50)"/>'; ?></g>
        <circle cx="50" cy="50" r="9" fill="#d4a93c"/>
      </svg>
    </div>
    <div>
      <div class="afdBot-title">Dicho con Amor</div>
      <div class="afdBot-sub">Asistente virtual de la tienda</div>
    </div>
    <button class="afdBot-reset" type="button" aria-label="Nueva conversación" title="Nueva conversación">&#8635;</button>
    <button class="afdBot-close" type="button" aria-label="Cerrar chat">&times;</button>
  </header>
  <div class="afdBot-msgs" id="afdBot-msgs" aria-live="polite"></div>
  <form class="afdBot-form" id="afdBot-form" autocomplete="off">
    <input id="afdBot-input" type="text" maxlength="300" placeholder="Escribe tu mensaje…" aria-label="Escribe tu mensaje">
    <button type="submit" aria-label="Enviar">&#10148;</button>
  </form>
</section>

<script>
(function () {
  'use strict';
  var API = <?php echo json_encode(BASE_URL . 'api/chatbot.php', JSON_UNESCAPED_SLASHES) ?>;
  var CARRITO = <?php echo json_encode(BASE_URL . 'carrito.php', JSON_UNESCAPED_SLASHES) ?>;
  var SIN_IMG = <?php echo json_encode(BASE_URL . 'public/img/sin-imagen.png', JSON_UNESCAPED_SLASHES) ?>;
  var CSRF = <?php echo json_encode(csrfToken()) ?>;
  // Página actual: el asistente adapta la bienvenida y sabe qué producto está viendo el cliente.
  var PAGINA = <?php echo json_encode(preg_replace('/[^a-z_]/', '', strtolower(basename($_SERVER['SCRIPT_NAME'] ?? '', '.php')))) ?>;
  var PRODUCTO_ID = <?php echo (basename($_SERVER['SCRIPT_NAME'] ?? '') === 'producto.php') ? (int)($_GET['id'] ?? 0) : 0 ?>;
  var KEY = 'afd_bot_historial';
  var btn = document.getElementById('afdBot-btn');
  var panel = document.getElementById('afdBot');
  var msgs = document.getElementById('afdBot-msgs');
  var form = document.getElementById('afdBot-form');
  var input = document.getElementById('afdBot-input');
  if (!btn || !panel || !msgs || !form || !input) return;
  var enviarBtn = form.querySelector('button[type="submit"]');

  var historial = [];
  var enviando = false;
  try {
    var guardado = JSON.parse(sessionStorage.getItem(KEY) || '[]');
    if (Array.isArray(guardado)) historial = guardado.slice(-40);
  } catch (e) { historial = []; }

  function guardar() {
    try { sessionStorage.setItem(KEY, JSON.stringify(historial.slice(-40))); } catch (e) {}
  }
  function el(tag, cls, txt) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    if (txt !== undefined && txt !== null) n.textContent = String(txt);
    return n;
  }
  /** Solo enlaces http(s) del propio sitio, WhatsApp o Google Maps. */
  function seguro(url) {
    try {
      var u = new URL(String(url || ''), window.location.href);
      if (u.protocol !== 'https:' && u.protocol !== 'http:') return '#';
      var externoOk = u.hostname === 'wa.me' || /(^|\.)google\.[a-z.]+$/.test(u.hostname) || u.hostname === 'maps.app.goo.gl';
      if (u.origin !== window.location.origin && !externoOk) return '#';
      return u.href;
    } catch (e) { return '#'; }
  }
  function esExterno(href) {
    try { return new URL(href).origin !== window.location.origin; } catch (e) { return false; }
  }
  function hora() {
    var d = new Date();
    return ('0' + d.getHours()).slice(-2) + ':' + ('0' + d.getMinutes()).slice(-2);
  }
  function bajar() { msgs.scrollTop = msgs.scrollHeight; }

  /** Texto del mensaje con URLs convertidas en enlaces (sin usar innerHTML). */
  function textoConEnlaces(cls, texto) {
    var div = el('div', cls);
    var partes = String(texto).split(/(https?:\/\/[^\s<>"]+)/g);
    partes.forEach(function (p, i) {
      if (i % 2 === 1) {
        var href = seguro(p);
        if (href !== '#') {
          var a = el('a', null, p);
          a.href = href;
          if (esExterno(href)) { a.target = '_blank'; a.rel = 'noopener noreferrer'; }
          div.appendChild(a);
          return;
        }
      }
      div.appendChild(document.createTextNode(p));
    });
    return div;
  }

  function actualizarBadges(n) {
    ['cartBadge', 'badge-carrito'].forEach(function (id) {
      var b = document.getElementById(id);
      if (b && n !== undefined) b.textContent = n;
    });
  }

  function agregarAlCarrito(id, boton) {
    boton.disabled = true;
    boton.textContent = 'Agregando…';
    var body = new URLSearchParams({ accion: 'agregar', producto_id: String(id), cantidad: '1', csrf_token: CSRF });
    fetch(CARRITO, { method: 'POST', credentials: 'same-origin', body: body })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (!d.ok) throw new Error(d.error || 'No se pudo agregar');
        actualizarBadges(d.total_items !== undefined ? d.total_items : d.count);
        boton.textContent = '✓ Agregado';
        window.setTimeout(function () { boton.textContent = '+ Agregar'; boton.disabled = false; }, 2000);
      })
      .catch(function (err) {
        boton.textContent = 'No disponible';
        if (err && err.message && err.message !== 'No se pudo agregar') boton.title = err.message;
        window.setTimeout(function () { boton.textContent = '+ Agregar'; boton.disabled = false; }, 2500);
      });
  }

  function tarjeta(p) {
    var card = el('div', 'afdBot-card');
    var a = el('a', 'afdBot-prod');
    a.href = seguro(p.url);
    var img = el('img');
    img.src = seguro(p.img);
    img.alt = p.nombre || 'Producto';
    img.loading = 'lazy';
    img.onerror = function () { this.onerror = null; this.src = SIN_IMG; };
    var info = el('div', null, p.nombre || 'Producto');
    var precio = el('b', null, p.oferta || p.precio || 'Consultar');
    if (p.oferta && p.precio) precio.appendChild(el('s', null, p.precio));
    info.appendChild(precio);
    var agotado = Number(p.stock) <= 0;
    if (agotado) info.appendChild(el('span', 'agotado', 'Agotado'));
    a.appendChild(img);
    a.appendChild(info);
    card.appendChild(a);
    if (p.id && !agotado) {
      var add = el('button', 'afdBot-add', '+ Agregar');
      add.type = 'button';
      add.setAttribute('aria-label', 'Agregar ' + (p.nombre || 'producto') + ' al carrito');
      add.addEventListener('click', function () { agregarAlCarrito(p.id, add); });
      card.appendChild(add);
    }
    return card;
  }

  function pintar(m, ultimo) {
    if (m && typeof m.yo === 'string') {
      msgs.appendChild(el('div', 'afdBot-msg yo', m.yo));
      if (m.h) msgs.appendChild(el('div', 'afdBot-hora yo', m.h));
      return;
    }
    var r = m && m.bot;
    if (!r || typeof r !== 'object') return;
    if (r.texto) msgs.appendChild(textoConEnlaces('afdBot-msg bot', r.texto));
    if (m.h || r.id) msgs.appendChild(pie(m, r));

    if (Array.isArray(r.productos) && r.productos.length) {
      var fila = el('div', 'afdBot-prods');
      r.productos.forEach(function (p) { if (p && p.url) fila.appendChild(tarjeta(p)); });
      if (fila.childNodes.length) msgs.appendChild(fila);
    }

    if (r.enlace && r.enlace.url) {
      var href = seguro(r.enlace.url);
      if (href !== '#') {
        var wa = href.indexOf('wa.me') !== -1;
        var link = el('a', 'afdBot-link' + (wa ? '' : ' otro'), r.enlace.texto || 'Abrir enlace');
        link.href = href;
        if (esExterno(href)) { link.target = '_blank'; link.rel = 'noopener noreferrer'; }
        msgs.appendChild(link);
      }
    }
    if (ultimo && Array.isArray(r.botones) && r.botones.length) {
      var chips = el('div', 'afdBot-chips');
      r.botones.forEach(function (etiqueta) {
        var c = el('button', null, etiqueta);
        c.type = 'button';
        c.addEventListener('click', function () { enviar(etiqueta); });
        chips.appendChild(c);
      });
      msgs.appendChild(chips);
    }
  }

  /** Hora + botones de valoración (👍/👎) bajo cada respuesta del asistente. */
  function pie(m, r) {
    var fila = el('div', 'afdBot-hora bot');
    if (m.h) fila.appendChild(document.createTextNode(m.h));
    if (!r.id || r.recargar) return fila;
    var cont = el('span', 'afdBot-voto');
    if (m.voto !== undefined) {
      cont.appendChild(el('span', 'afdBot-gracias', m.voto ? '👍 ¡Gracias!' : '👎 Gracias, lo revisaremos'));
    } else {
      [['👍', true, 'Respuesta útil'], ['👎', false, 'Respuesta no útil']].forEach(function (op) {
        var b = el('button', null, op[0]);
        b.type = 'button';
        b.title = op[2];
        b.setAttribute('aria-label', op[2]);
        b.addEventListener('click', function () { valorar(m, op[1]); });
        cont.appendChild(b);
      });
    }
    fila.appendChild(cont);
    return fila;
  }

  function valorar(m, util) {
    m.voto = util;
    guardar();
    repintar();
    llamar({ valorar: m.bot.id, util: util }).catch(function () {});
  }

  function repintar() {
    msgs.textContent = '';
    historial.forEach(function (m, i) { pintar(m, i === historial.length - 1); });
    bajar();
  }

  function bloquear(si) {
    enviando = si;
    if (enviarBtn) enviarBtn.disabled = si;
  }

  function llamar(datos) {
    return fetch(API, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-Token': CSRF },
      credentials: 'same-origin',
      body: JSON.stringify(datos)
    }).then(function (res) {
      return res.json().then(function (data) {
        if (!res.ok && !data.texto) throw new Error('Respuesta no válida');
        return data;
      });
    });
  }

  function enviar(texto) {
    texto = String(texto || '').trim();
    if (enviando) return;
    var saludoInicial = texto === '' && historial.length === 0;
    if (!texto && !saludoInicial) return;
    if (texto) {
      historial.push({ yo: texto, h: hora() });
      guardar();
    }
    repintar();
    var typing = el('div', 'afdBot-typing');
    typing.setAttribute('aria-label', 'El asistente está escribiendo');
    for (var i = 0; i < 3; i++) typing.appendChild(el('span'));
    msgs.appendChild(typing);
    bajar();
    bloquear(true);

    llamar({ mensaje: texto, pagina: PAGINA, producto_id: PRODUCTO_ID })
      .catch(function () {
        return { texto: 'No pude conectarme con la tienda en este momento 😕. Revisa tu conexión o escríbenos por WhatsApp.',
          botones: ['📋 Menú principal', '👩‍💼 Hablar con una persona'] };
      })
      .then(function (r) {
        if (typing.parentNode) typing.parentNode.removeChild(typing);
        if (r.recargar) r.botones = [];
        historial.push({ bot: r, h: hora() });
        historial = historial.slice(-40);
        guardar();
        repintar();
      })
      .finally(function () {
        bloquear(false);
        if (panel.classList.contains('abierto')) input.focus();
      });
  }

  function reiniciar() {
    if (enviando) return;
    bloquear(true);
    llamar({ reiniciar: true }).catch(function () {}).finally(function () {
      historial = [];
      guardar();
      bloquear(false);
      enviar('');
    });
  }

  function abrir(si) {
    panel.classList.toggle('abierto', !!si);
    panel.setAttribute('aria-hidden', si ? 'false' : 'true');
    btn.setAttribute('aria-expanded', si ? 'true' : 'false');
    var punto = btn.querySelector('.afdBot-dot');
    if (punto) punto.style.display = 'none';
    if (si) {
      if (!historial.length) enviar('');
      else repintar();
      window.setTimeout(function () { input.focus(); }, 200);
    }
  }

  btn.addEventListener('click', function () { abrir(!panel.classList.contains('abierto')); });
  panel.querySelector('.afdBot-close').addEventListener('click', function () { abrir(false); });
  panel.querySelector('.afdBot-reset').addEventListener('click', reiniciar);
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && panel.classList.contains('abierto')) abrir(false);
  });
  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var t = input.value;
    if (!t.trim()) return;
    input.value = '';
    enviar(t);
  });
  if (historial.length) {
    var punto = btn.querySelector('.afdBot-dot');
    if (punto) punto.style.display = 'none';
  }
})();
</script>
