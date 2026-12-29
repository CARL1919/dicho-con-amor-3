<?php
/**
 * Header principal — Dicho con Amor · Tienda Mype v3.3
 * CSS completamente inline para garantizar el layout sin importar el servidor
 */
if (!isset($_base))       $_base       = '/';
if (!isset($_page_title)) $_page_title = 'Dicho con Amor — Florería · Chocolatería · Regalos · Puno';
if (!isset($_config_ws))  $_config_ws  = '';

$_ws_num    = function_exists('numeroWhatsApp') ? numeroWhatsApp() : preg_replace('/\D/', '', $_config_ws);
$_ws_url    = function_exists('urlWhatsApp') ? urlWhatsApp('Hola, quiero hacer un pedido 🌹') : '#';
$_cart_count = 0;
if (isset($_SESSION['carrito']) && is_array($_SESSION['carrito'])) {
    foreach ($_SESSION['carrito'] as $item) {
        $_cart_count += (int)($item['qty'] ?? $item['cantidad'] ?? 1);
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">  <meta name="theme-color" content="#c8102e">
  <title><?php echo htmlspecialchars($_page_title); ?></title>

  <?php
  /* ---- SEO & Open Graph dinámicos ---- */
  $_seo_desc    = isset($_page_desc)  ? htmlspecialchars($_page_desc)  : 'Dicho con Amor — Florería, chocolatería y regalos artesanales en Puno. Ramos, chocofresas, peluches y más. Delivery a domicilio.';
  $_seo_img     = isset($_page_img)   ? htmlspecialchars($_page_img)   : (BASE_URL . 'public/img/logo-dca.png');
  $_seo_url     = isset($_page_url)   ? htmlspecialchars($_page_url)   : BASE_URL;
  $_seo_type    = isset($_page_type)  ? htmlspecialchars($_page_type)  : 'website';
  ?>
  <!-- SEO básico -->
  <meta name="description" content="<?php echo $_seo_desc ?>">
  <meta name="robots" content="<?php echo !empty($_noindex) ? 'noindex, follow' : 'index, follow' ?>">
  <link rel="canonical" href="<?php echo $_seo_url ?>">
  <!-- Open Graph / Facebook -->
  <meta property="og:type"        content="<?php echo $_seo_type ?>">
  <meta property="og:url"         content="<?php echo $_seo_url ?>">
  <meta property="og:title"       content="<?php echo htmlspecialchars($_page_title) ?>">
  <meta property="og:description" content="<?php echo $_seo_desc ?>">
  <meta property="og:image"       content="<?php echo $_seo_img ?>">
  <meta property="og:site_name"   content="Dicho con Amor — Puno">
  <meta property="og:locale"      content="es_PE">
  <!-- Twitter Card -->
  <meta name="twitter:card"        content="summary_large_image">
  <meta name="twitter:title"       content="<?php echo htmlspecialchars($_page_title) ?>">
  <meta name="twitter:description" content="<?php echo $_seo_desc ?>">
  <meta name="twitter:image"       content="<?php echo $_seo_img ?>">
  <!-- Favicon -->
  <link rel="icon" type="image/x-icon" href="<?php echo htmlspecialchars($_base) ?>favicon.ico">
  <link rel="apple-touch-icon"     href="<?php echo htmlspecialchars($_base) ?>public/img/logo-dca.png">
  <!-- JSON-LD: Local Business -->
  <script type="application/ld+json">
  {
    "@context": "https://schema.org",
    "@type": "LocalBusiness",
    "name": "Dicho con Amor",
    "description": "Florería, chocolatería y regalos artesanales en Puno, Perú",
    "url": "<?php echo BASE_URL ?>",
    "image": "<?php echo BASE_URL ?>public/img/logo-dca.png",
    "address": {
      "@type": "PostalAddress",
      "addressLocality": "Puno",
      "addressCountry": "PE"
    },
    "contactPoint": {
      "@type": "ContactPoint",
      "contactType": "customer service",
      "contactOption": "TollFree",
      "availableLanguage": "Spanish"
    }
  }
  </script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;0,700;1,400;1,500;1,600&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <!-- Bootstrap 5 CSS -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
  <!-- Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <!-- CSS del sitio -->
  <link rel="stylesheet" href="<?php echo $_base; ?>css/afrodita.css">
  <style>
/* ================================================================
   DICHO CON AMOR — CSS INLINE COMPLETO v3.3
   Cargado directamente en el HTML para garantizar el layout
   sin dependencia de archivos externos del servidor.
================================================================ */

/* Anular cualquier CSS previo del servidor */
html, body { margin:0; padding:0; }
*, *::before, *::after { box-sizing:border-box; }
body {
  font-family:'Lato',sans-serif;
  background:#FDF6EE;
  color:#2a1a0a;
}

/* ---- Navbar ------------------------------------------------- */
#afd-nav {
  background:#FDF6EE !important;
  border-bottom:2px solid #8B6914 !important;
  padding:8px 24px !important;
  display:flex !important;
  flex-direction:row !important;
  align-items:center !important;
  justify-content:space-between !important;
  flex-wrap:nowrap !important;
  gap:12px !important;
  position:sticky !important;
  top:0 !important;
  z-index:300 !important;
  box-shadow:0 2px 10px rgba(139,105,20,.13) !important;
  min-height:0 !important;
  height:auto !important;
}

/* Reiniciar cualquier clase Bootstrap/Tailwind que pueda existir */
#afd-nav *, #afd-nav *::before, #afd-nav *::after {
  box-sizing:border-box;
}

.nb-brand {
  display:flex !important;
  align-items:center !important;
  gap:10px !important;
  text-decoration:none !important;
  flex-shrink:0 !important;
  line-height:1 !important;
}

/* LOGO: tamaño fijo directo */
.nb-logo-wrap {
  width:48px !important;
  height:48px !important;
  min-width:48px !important;
  max-width:48px !important;
  min-height:48px !important;
  max-height:48px !important;
  border-radius:50% !important;
  overflow:hidden !important;
  border:2px solid #8B6914 !important;
  flex-shrink:0 !important;
  display:block !important;
}

.nb-logo-wrap img {
  width:48px !important;
  height:48px !important;
  min-width:48px !important;
  max-width:48px !important;
  object-fit:cover !important;
  display:block !important;
  border-radius:0 !important;
}

.nb-brand-txt { line-height:1.2; }
.nb-brand-txt h1 {
  font-family:'Playfair Display',serif !important;
  font-style:italic !important;
  font-size:1.1rem !important;
  color:#2a1a0a !important;
  margin:0 !important;
  padding:0 !important;
  line-height:1.15 !important;
  white-space:nowrap !important;
  font-weight:600 !important;
}
.nb-brand-txt small {
  font-size:0.6rem !important;
  color:#6b4030 !important;
  letter-spacing:1.3px !important;
  text-transform:uppercase !important;
  display:block !important;
  white-space:nowrap !important;
  font-family:'Lato',sans-serif !important;
  margin:0 !important;
  padding:0 !important;
}

.nb-search {
  flex:1 !important;
  max-width:340px !important;
  min-width:0 !important;
  position:relative !important;
}
.nb-search input {
  width:100% !important;
  padding:8px 12px 8px 34px !important;
  border:1.5px solid #f0d8c8 !important;
  border-radius:24px !important;
  background:#fff !important;
  font-size:13px !important;
  color:#2a1a0a !important;
  outline:none !important;
  font-family:'Lato',sans-serif !important;
  display:block !important;
}
.nb-search::before {
  content:'🔍';
  position:absolute !important;
  left:11px !important;
  top:50% !important;
  transform:translateY(-50%) !important;
  font-size:13px !important;
  pointer-events:none !important;
  z-index:1 !important;
}

.nb-actions {
  display:flex !important;
  align-items:center !important;
  gap:8px !important;
  flex-shrink:0 !important;
}

.nb-btn-login {
  border:1.5px solid #8B6914 !important;
  color:#8B6914 !important;
  padding:7px 14px !important;
  border-radius:24px !important;
  font-size:12px !important;
  font-weight:700 !important;
  text-decoration:none !important;
  white-space:nowrap !important;
  background:transparent !important;
  font-family:'Lato',sans-serif !important;
  display:inline-flex !important;
  align-items:center !important;
  gap:4px !important;
}

.nb-btn-cart {
  position:relative !important;
  background:#2a1a0a !important;
  color:#FDF6EE !important;
  width:38px !important;
  height:38px !important;
  min-width:38px !important;
  border-radius:50% !important;
  display:flex !important;
  align-items:center !important;
  justify-content:center !important;
  font-size:16px !important;
  text-decoration:none !important;
  flex-shrink:0 !important;
  line-height:1 !important;
}

.nb-cart-badge {
  position:absolute !important;
  top:-4px !important;
  right:-4px !important;
  background:#c8102e !important;
  color:#fff !important;
  border-radius:50% !important;
  width:17px !important;
  height:17px !important;
  font-size:9px !important;
  font-weight:700 !important;
  display:flex !important;
  align-items:center !important;
  justify-content:center !important;
  font-family:'Lato',sans-serif !important;
}

.nb-btn-ws {
  background:#c8102e !important;
  color:#fff !important;
  padding:8px 16px !important;
  border-radius:24px !important;
  font-size:12px !important;
  font-weight:700 !important;
  text-decoration:none !important;
  white-space:nowrap !important;
  font-family:'Lato',sans-serif !important;
  display:inline-flex !important;
  align-items:center !important;
  gap:4px !important;
}

@media(max-width:680px){
  .nb-search { display:none !important; }
  .nb-btn-ws { display:none !important; }
}

/* ---- Utilidades de marca ------------------------------------ */
.text-marino  { color:#2a1a0a !important; }
.text-dorado  { color:#8B6914 !important; }
.btn-marino   { background:#2a1a0a !important; color:#FDF6EE !important; border:none !important; }
.btn-marino:hover { background:#8B6914 !important; color:#fff !important; }
.bg-marino-soft { background:rgba(42,26,10,.10) !important; }

/* ---- Tarjetas de producto (catálogo + relacionados) --------- */
.product-card {
  background:#fff !important;
  border:1px solid #f0d8c8 !important;
  border-radius:12px !important;
  overflow:hidden !important;
  display:flex !important;
  flex-direction:column !important;
  position:relative !important;
  transition:box-shadow .2s,transform .2s;
}
.product-card:hover {
  box-shadow:0 6px 24px rgba(139,105,20,.15) !important;
  transform:translateY(-2px) !important;
}
/* IMAGEN FIJA: todas las fotos al mismo tamaño sin excepción */
.product-img {
  display:block !important;
  width:100% !important;
  height:220px !important;
  min-height:220px !important;
  max-height:220px !important;
  object-fit:cover !important;
  object-position:center top !important;
  background:#f5ece3 !important;
  flex-shrink:0 !important;
}
.product-body {
  padding:12px 14px 14px !important;
  display:flex !important;
  flex-direction:column !important;
  flex:1 !important;
}
.product-title {
  font-family:'Lato',sans-serif !important;
  font-size:.95rem !important;
  font-weight:700 !important;
  color:#2a1a0a !important;
  line-height:1.3 !important;
  display:-webkit-box !important;
  -webkit-line-clamp:2 !important;
  -webkit-box-orient:vertical !important;
  overflow:hidden !important;
}
.product-title:hover { color:#8B6914 !important; }
.product-badge {
  position:absolute !important;
  top:10px !important;
  left:10px !important;
  background:#c8102e !important;
  color:#fff !important;
  font-size:.68rem !important;
  font-weight:700 !important;
  padding:3px 8px !important;
  border-radius:20px !important;
  letter-spacing:.5px !important;
  z-index:2 !important;
}
.product-price { margin-top:auto !important; }
.btn-agregar {
  background:#2a1a0a !important;
  color:#FDF6EE !important;
  border:none !important;
  border-radius:8px !important;
  padding:8px !important;
  font-size:.85rem !important;
  font-weight:600 !important;
  cursor:pointer !important;
  width:100% !important;
  margin-top:8px !important;
}
.btn-agregar:hover { background:#8B6914 !important; color:#fff !important; }

/* Carrito lateral */
.carrito-item { display:flex !important; align-items:center !important; gap:14px !important; padding:14px 0 !important; border-bottom:1px solid #f0d8c8 !important; }
.carrito-item img { width:72px !important; height:72px !important; object-fit:cover !important; border-radius:10px !important; }

/* ---- Botón flotante WhatsApp -------------------------------- */
.afd-wa-float {
  position:fixed !important;
  bottom:24px !important;
  right:24px !important;
  z-index:9000 !important;
  display:flex !important;
  align-items:center !important;
  gap:0 !important;
  text-decoration:none !important;
}
.afd-wa-float-btn {
  width:56px !important;
  height:56px !important;
  background:#25D366 !important;
  border-radius:50% !important;
  display:flex !important;
  align-items:center !important;
  justify-content:center !important;
  font-size:28px !important;
  box-shadow:0 4px 16px rgba(37,211,102,.45) !important;
  color:#fff !important;
  transition:transform .2s,box-shadow .2s;
  line-height:1 !important;
}
.afd-wa-float-btn:hover {
  transform:scale(1.1) !important;
  box-shadow:0 6px 24px rgba(37,211,102,.6) !important;
}
.afd-wa-float-label {
  background:#fff !important;
  color:#128C7E !important;
  font-size:12px !important;
  font-weight:700 !important;
  padding:6px 12px !important;
  border-radius:24px 0 0 24px !important;
  margin-right:-2px !important;
  box-shadow:0 2px 8px rgba(0,0,0,.12) !important;
  font-family:'Lato',sans-serif !important;
  white-space:nowrap !important;
  opacity:0 !important;
  transform:translateX(10px) !important;
  transition:opacity .2s,transform .2s;
  pointer-events:none !important;
}
.afd-wa-float:hover .afd-wa-float-label {
  opacity:1 !important;
  transform:translateX(0) !important;
}
@media(max-width:480px){
  .afd-wa-float-label { display:none !important; }
  .afd-wa-float-btn { width:50px !important; height:50px !important; font-size:24px !important; }
}
  
</style>
<style id="dca-premium-design">
/* DICHO CON AMOR · refinamiento boutique */
:root{
  --afd-crema:#fbf6ef; --afd-rojo:#a92b45; --afd-dorado:#a8874b;
  --afd-cafe:#30231d; --afd-cafe2:#75645a; --afd-borde:#e9ddd0;
  --dca-ink:#30231d; --dca-muted:#76675e; --dca-wine:#a92b45;
  --dca-gold:#a8874b; --dca-paper:#fffdf9; --dca-soft:#f5ede4;
}
html{scroll-behavior:smooth}
body{
  font-family:'DM Sans',sans-serif!important;
  font-size:15px; line-height:1.65; letter-spacing:.005em;
  color:var(--dca-ink)!important; background:#fbf6ef!important;
  -webkit-font-smoothing:antialiased; text-rendering:optimizeLegibility;
}
h1,h2,h3,h4,h5,h6,
.afd-hero-text h2,.afd-section-title h2,.afd-banner-inner h2,
.afd-cta h2,.carrito-titulo,.carrito-vacio h3{
  font-family:'Cormorant Garamond',Georgia,serif!important;
  font-weight:600!important; letter-spacing:-.025em; line-height:1.12;
  color:var(--dca-ink);
}
h1{font-size:clamp(2.15rem,4vw,3.35rem)}
h2{font-size:clamp(1.8rem,3vw,2.6rem)}
h3{font-size:clamp(1.35rem,2vw,1.8rem)}
p,small,label,button,input,select,textarea,.btn,.form-control{
  font-family:'DM Sans',sans-serif!important;
}
a{color:var(--dca-wine);text-decoration-thickness:1px;text-underline-offset:3px}
a:hover{color:#7f1f34}
#afd-nav{padding:10px clamp(14px,3vw,42px)!important;min-height:76px!important}
.nb-brand-txt h1{font-family:'Cormorant Garamond',Georgia,serif!important;font-size:1.65rem!important;font-weight:600!important;font-style:italic!important;letter-spacing:-.025em}
.nb-brand-txt small{font-family:'DM Sans',sans-serif!important;font-size:.61rem!important;letter-spacing:.14em!important}
.nb-search input,.nb-btn-login,.nb-btn-ws{font-family:'DM Sans',sans-serif!important}
.nb-btn-login{font-size:.78rem!important;font-weight:600!important;border-color:#b79a68!important;color:#806536!important;transition:all .2s ease}
.nb-btn-login:hover{background:#a8874b!important;color:#fff!important}
.nb-btn-ws{background:#a92b45!important}
.container{width:min(100% - 32px,1280px);max-width:1280px!important}
.breadcrumb{display:flex;flex-wrap:wrap;gap:.18rem .4rem;align-items:center;margin:0 0 1.5rem!important;padding:.15rem 0!important;background:transparent!important;font-size:.88rem;color:#81746b}
.breadcrumb-item,.breadcrumb-item a{color:#8c6e55!important}
.breadcrumb-item a{font-weight:500;text-decoration:none!important;border-bottom:1px solid transparent}
.breadcrumb-item a:hover{color:var(--dca-wine)!important;border-color:var(--dca-wine)}
.breadcrumb-item.active{color:#76675e!important}
.breadcrumb-item+.breadcrumb-item::before{color:#b7a38f!important}
.card,.product-card,.carrito-tabla,.carrito-resumen{
  border:1px solid #eee3d8!important;border-radius:18px!important;
  box-shadow:0 8px 28px rgba(58,38,25,.055)!important;
}
.card-body{padding:1.35rem!important}
.form-control,.form-select{
  min-height:44px;border:1px solid #e4d7ca!important;border-radius:10px!important;
  color:#392b24!important;background:#fffdfa!important;box-shadow:none!important;
}
.form-control:focus,.form-select:focus{border-color:#b99b70!important;box-shadow:0 0 0 .2rem rgba(168,135,75,.13)!important}
.form-label{color:#49382f;font-weight:600!important;font-size:.9rem;letter-spacing:.01em}
.btn,.btn-marino,.btn-agregar{font-weight:600!important;letter-spacing:.01em;transition:transform .18s ease,background .18s ease,box-shadow .18s ease}
.btn-marino,.btn-agregar{background:#39271d!important;border-radius:999px!important;color:#fffaf4!important}
.btn-marino:hover,.btn-agregar:hover{background:#a92b45!important;transform:translateY(-1px)}
.product-card{border-radius:16px!important}
.product-card:hover{box-shadow:0 14px 34px rgba(58,38,25,.12)!important;transform:translateY(-4px)!important}
.product-img{height:clamp(190px,22vw,270px)!important;min-height:190px!important;max-height:270px!important;object-position:center!important}
.product-body{padding:16px 17px 18px!important}
.product-title{font-family:'DM Sans',sans-serif!important;font-size:.96rem!important;line-height:1.45!important;font-weight:600!important;color:#392b24!important}
.product-price{font-size:1.13rem;font-weight:700;color:#a92b45}
.product-badge{background:#a92b45!important;letter-spacing:.08em!important;font-size:.64rem!important}
.list-unstyled li{margin:.45rem 0!important}
.list-unstyled a{color:#6c5143!important;font-size:.94rem;text-decoration:none!important;display:inline-flex;align-items:center;gap:.35rem;transition:color .18s}
.list-unstyled a:hover,.list-unstyled a.fw-bold{color:#a92b45!important}
.list-unstyled .badge{margin-left:.25rem;background:#f4ece3!important;color:#7a6556!important;font-weight:600}
#form-agregar .dca-quantity-control{gap:10px!important}
#form-agregar .dca-quantity-control .qty-minus,#form-agregar .dca-quantity-control .qty-plus{border-color:#c9a7a0!important;color:#9f2942!important;border-radius:12px!important}
#form-agregar .dca-qty-input{font-family:'DM Sans',sans-serif!important;border-radius:12px!important}
#form-agregar .btn-lg{min-height:52px;border-radius:999px!important}
.producto-galeria img#img-principal{height:clamp(340px,42vw,610px)!important;max-height:610px;object-fit:cover}
.producto-galeria{min-width:0}
body:has(#form-agregar) main .row.g-5{--bs-gutter-x:clamp(1.5rem,4vw,4rem)}
body:has(#form-agregar) .container{max-width:1240px!important}
body:has(#form-agregar) .row.g-5>.col-lg-6{min-width:0}
body:has(#form-agregar) h1.h2{font-family:'Cormorant Garamond',Georgia,serif!important;font-size:clamp(2.2rem,3.5vw,3.3rem)!important;line-height:1.08!important;font-weight:600!important}
body:has(#form-agregar) .display-6{font-family:'DM Sans',sans-serif!important;font-size:clamp(2rem,3vw,2.7rem)!important;font-weight:700!important;letter-spacing:-.045em}
.carrito-titulo{font-size:2.6rem!important}
.carrito-item-info strong{font-family:'DM Sans',sans-serif;font-weight:600}
.carrito-resumen{border-radius:18px!important}
.btn-whatsapp-grande{border-radius:999px!important}
.afd-footer{background:#241711!important}
@media(max-width:991.98px){
  body:has(#form-agregar) .container>.row.g-5{row-gap:1.8rem!important}
  body:has(#form-agregar) .producto-galeria img#img-principal{height:min(78vw,520px)!important}
}
@media(max-width:680px){
  #afd-nav{min-height:66px!important;padding:8px 12px!important;gap:8px!important}
  .nb-logo-wrap,.nb-logo-wrap img{width:42px!important;height:42px!important;min-width:42px!important;max-width:42px!important}
  .nb-brand-txt h1{font-size:1.35rem!important}
  .nb-brand-txt small{font-size:.5rem!important;letter-spacing:.09em!important}
  .nb-actions{gap:6px!important}
  .nb-btn-login{padding:7px 10px!important;font-size:.7rem!important}
  .container{width:min(100% - 22px,1280px)}
  .breadcrumb{font-size:.78rem;margin-bottom:1rem!important}
  .card-body{padding:1.05rem!important}
  .product-img{height:clamp(150px,48vw,220px)!important;min-height:150px!important}
  .product-body{padding:12px!important}
  body:has(#form-agregar) h1.h2{font-size:2.2rem!important}
  body:has(#form-agregar) .producto-galeria img#img-principal{height:78vw!important;max-height:480px}
}
@media(max-width:420px){
  .nb-brand-txt small{max-width:180px;overflow:hidden;text-overflow:ellipsis}
  .nb-btn-login{padding:6px 8px!important}
}

/* DCA RESPONSIVE FINAL: navegación y contenido en pantallas pequeñas */
img,video,iframe{max-width:100%}
.container,.container-fluid{min-width:0}
.row>[class*="col-"]{min-width:0}
.table-responsive{-webkit-overflow-scrolling:touch}
@media(max-width:680px){
  #afd-nav{flex-wrap:wrap!important;justify-content:space-between!important;row-gap:7px!important}
  .nb-brand{min-width:0;max-width:calc(100% - 4px)}
  .nb-brand-txt{min-width:0}
  .nb-brand-txt h1{white-space:nowrap!important}
  .nb-actions{width:100%;justify-content:flex-end;flex-wrap:nowrap;min-width:0}
  .nb-btn-login{white-space:nowrap!important}
  .nb-btn-cart{flex:0 0 38px}
  main{min-width:0;overflow-x:clip}
  .carrito-titulo{font-size:clamp(1.8rem,8vw,2.4rem)!important}
  .carrito-resumen{position:static!important}
  .afd-wa-float{right:12px!important;bottom:14px!important}
}
@media(max-width:380px){
  #afd-nav{padding-left:9px!important;padding-right:9px!important}
  .nb-logo-wrap,.nb-logo-wrap img{width:36px!important;height:36px!important;min-width:36px!important;max-width:36px!important}
  .nb-brand-txt h1{font-size:1.18rem!important}
  .nb-brand-txt small{font-size:.44rem!important;letter-spacing:.06em!important;max-width:155px}
  .nb-actions{gap:5px!important}
  .nb-btn-login{font-size:.66rem!important;padding:6px 7px!important}
  .nb-btn-cart{width:34px!important;height:34px!important;flex-basis:34px}
}
@media(hover:none){.product-card:hover{transform:none!important}}
</style>
<?php
$_ga4 = '';
try { $_ga4 = (string)(DB::config('ga4_id') ?? ''); } catch (Throwable $e) { $_ga4 = ''; }
if (preg_match('/^G-[A-Z0-9]{4,15}$/', $_ga4)): ?>
<script>
/* Google Analytics 4: solo se carga si el visitante aceptó el aviso de cookies */
(function(){
  try { if (localStorage.getItem('afd_cookies') !== 'ok') return; } catch(e){ return; }
  var s=document.createElement('script'); s.async=true;
  s.src='https://www.googletagmanager.com/gtag/js?id=<?php echo $_ga4 ?>';
  document.head.appendChild(s);
  window.dataLayer=window.dataLayer||[]; function gtag(){dataLayer.push(arguments);}
  gtag('js',new Date()); gtag('config','<?php echo $_ga4 ?>',{anonymize_ip:true});
})();
</script>
<?php endif; ?>
<script>window.DCA_BASE_URL = <?php echo json_encode(BASE_URL, JSON_UNESCAPED_SLASHES); ?>;</script></head>
<body>
<?php include __DIR__ . '/loader.php'; ?>

<!-- Video Overlay global -->
<div id="afdVideoOverlay" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.85);z-index:9999;align-items:center;justify-content:center;">
  <div style="background:#2a1a0a;border-radius:14px;overflow:hidden;width:92%;max-width:760px;box-shadow:0 20px 60px rgba(0,0,0,.5);">
    <div style="display:flex;justify-content:space-between;align-items:center;padding:14px 18px;border-bottom:1px solid rgba(255,255,255,.12);">
      <h4 id="afdVideoTitle" style="color:#FDF6EE;font-family:'Playfair Display',serif;font-style:italic;margin:0;font-size:1rem;">🌹 Dicho con Amor</h4>
      <button id="afdVideoClose" style="background:none;border:none;color:#fff;font-size:22px;cursor:pointer;padding:4px 8px;line-height:1;">✕</button>
    </div>
    <div style="position:relative;padding-bottom:56.25%;height:0;">
      <iframe id="afdVideoIframe" src="" allowfullscreen allow="autoplay;encrypted-media" style="position:absolute;inset:0;width:100%;height:100%;border:none;"></iframe>
    </div>
  </div>
</div>

<!-- ===== BOTÓN FLOTANTE WHATSAPP ===== -->
<?php if ($_ws_num): ?>
<a class="afd-wa-float"
   href="<?php echo htmlspecialchars($_ws_url, ENT_QUOTES, 'UTF-8') ?>" 
   target="_blank" rel="noopener noreferrer"
   title="Escríbenos por WhatsApp" aria-label="Contactar por WhatsApp">
  <span class="afd-wa-float-label">¡Escríbenos!</span>
  <span class="afd-wa-float-btn">
    <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 32 32" fill="white" aria-hidden="true">
      <path d="M16 3C9.37 3 4 8.37 4 15c0 2.63.86 5.06 2.32 7.03L4 29l7.21-2.3A11.94 11.94 0 0016 27c6.63 0 12-5.37 12-12S22.63 3 16 3zm0 22c-2.02 0-3.9-.54-5.52-1.48l-.4-.23-4.27 1.37 1.4-4.16-.25-.42A9.95 9.95 0 016 15c0-5.52 4.48-10 10-10s10 4.48 10 10-4.48 10-10 10zm5.4-7.4c-.29-.15-1.72-.85-1.99-.95-.27-.1-.46-.15-.65.15-.2.29-.75.95-.92 1.14-.17.19-.34.21-.63.07-.29-.15-1.23-.45-2.34-1.44-.87-.77-1.45-1.72-1.62-2.01-.17-.29-.02-.45.13-.6.13-.13.29-.34.44-.51.15-.17.19-.29.29-.48.1-.19.05-.36-.02-.51-.07-.15-.65-1.56-.89-2.14-.23-.56-.47-.48-.65-.49h-.55c-.19 0-.5.07-.76.36-.27.29-1.01 1-.01 2.44 1 1.44 2.03 2.68 4.5 3.65 2.47.97 2.47.65 2.92.6.44-.05 1.42-.58 1.62-1.14.19-.56.19-1.04.13-1.14-.06-.1-.25-.16-.54-.3z"/>
    </svg>
  </span>
</a>
<?php endif; ?>

<!-- ===== NAVBAR ===== -->
<nav id="afd-nav">

  <!-- Logo + nombre -->
  <a class="nb-brand" href="<?php echo htmlspecialchars($_base); ?>">
    <span class="nb-logo-wrap">
      <img src="<?php echo htmlspecialchars($_base); ?>public/img/logo-dca.png"
           alt="Dicho con Amor"
           width="48" height="48"
           style="width:48px;height:48px;object-fit:cover;display:block;">
    </span>
    <span class="nb-brand-txt">
      <h1>Dicho con Amor</h1>
      <small>Florería · Chocolatería · Regalos · Puno</small>
    </span>
  </a>

  <!-- Búsqueda -->
  <form class="nb-search" method="get" action="<?php echo htmlspecialchars($_base); ?>catalogo.php" role="search">
    <input type="search" name="q" placeholder="Buscar ramos, chocofresas, regalos...">
  </form>

  <!-- Acciones -->
  <div class="nb-actions">
    <a class="nb-btn-login" href="<?php echo htmlspecialchars($_base); ?>catalogo.php"><i class="bi bi-grid" aria-hidden="true"></i> Catálogo</a>
    <a class="nb-btn-login" href="<?php echo htmlspecialchars($_base); ?>contacto.php"><i class="bi bi-envelope" aria-hidden="true"></i> Contacto</a>

    <a class="nb-btn-cart" href="<?php echo htmlspecialchars($_base); ?>carrito.php" title="Ver carrito" aria-label="Ver carrito">
      <i class="bi bi-bag" aria-hidden="true"></i><span class="nb-cart-badge" id="cartBadge"><?php echo $_cart_count; ?></span>
    </a>

    <a class="nb-btn-ws" href="<?php echo htmlspecialchars($_ws_url); ?>" target="_blank" rel="noopener noreferrer">
      <i class="bi bi-whatsapp" aria-hidden="true"></i> WhatsApp
    </a>
  </div>

</nav>
