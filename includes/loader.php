<?php
/**
 * Pantalla de entrada de Dicho con Amor.
 * El aro se dibuja por segmentos y luego aparecen el logo y la marca.
 * Se incluye justo después de <body> desde includes/header.php.
 */
?>
<style>
#dcaLoader{
  position:fixed;inset:0;z-index:99999;display:flex;flex-direction:column;
  align-items:center;justify-content:center;gap:24px;background:#fff9f4;
  opacity:1;visibility:visible;transition:opacity .65s ease,visibility .65s ease;
}
#dcaLoader.dca-done{opacity:0;visibility:hidden;pointer-events:none}
.dca-stage{position:relative;width:154px;height:154px;opacity:0;transform:scale(.94);animation:dcaStageIn .8s cubic-bezier(.2,.75,.25,1) .12s forwards}
.dca-ring{position:absolute;inset:0;width:100%;height:100%;transform:rotate(-90deg);overflow:visible}
.dca-ring circle{fill:none;stroke-width:3.2}
.dca-ring-bg{stroke:#eadbc8;opacity:.8}
/* Ocho trazos separados: el círculo se dibuja segmento por segmento. */
.dca-ring-fill{stroke:#c8102e;stroke-linecap:round;stroke-dasharray:39 8;stroke-dashoffset:376;filter:drop-shadow(0 1px 2px rgba(200,16,46,.18));animation:dcaDrawRing 2.35s cubic-bezier(.45,.05,.2,1) .35s forwards}
.dca-ring-gold{stroke:#b08a36;stroke-linecap:round;stroke-dasharray:2 45;stroke-dashoffset:376;opacity:0;animation:dcaGoldSweep 2.1s ease 1.1s forwards}
.dca-logo{position:absolute;inset:17px;width:120px;height:120px;border-radius:50%;object-fit:contain;box-shadow:0 0 0 2px rgba(255,249,244,.9);}
.dca-logo-ghost{opacity:.16;filter:grayscale(1)}
.dca-logo-real{clip-path:circle(0% at 50% 50%);transform:scale(.88);animation:dcaLogoReveal 1.65s cubic-bezier(.2,.7,.2,1) .72s forwards}
.dca-brand{display:flex!important;flex-direction:column!important;align-items:center;text-align:center;opacity:0;transform:translateY(12px);animation:dcaBrandIn .8s cubic-bezier(.2,.7,.2,1) 2.05s forwards}
.dca-brand-name{display:block!important;font-family:'Playfair Display',Georgia,serif;font-style:italic;font-size:clamp(1.55rem,4vw,2rem);font-weight:700;letter-spacing:.035em;color:#2a1a0a;line-height:1.05}
.dca-brand-sub{display:block!important;font-family:'Lato',sans-serif;font-size:.66rem;font-weight:700;letter-spacing:.3em;color:#8B6914;margin-top:10px;opacity:0;animation:dcaSubIn .8s ease 2.55s forwards}
@keyframes dcaStageIn{to{opacity:1;transform:scale(1)}}
@keyframes dcaDrawRing{0%{stroke-dashoffset:376}100%{stroke-dashoffset:0}}
@keyframes dcaGoldSweep{0%{opacity:0;stroke-dashoffset:376}25%{opacity:.9}100%{opacity:.9;stroke-dashoffset:0}}
@keyframes dcaLogoReveal{0%{clip-path:circle(0% at 50% 50%);transform:scale(.88)}75%{clip-path:circle(52% at 50% 50%);transform:scale(1.035)}100%{clip-path:circle(52% at 50% 50%);transform:scale(1)}}
@keyframes dcaBrandIn{to{opacity:1;transform:translateY(0)}}
@keyframes dcaSubIn{to{opacity:1}}
@media(max-width:480px){.dca-stage{width:138px;height:138px}.dca-logo{inset:15px;width:108px;height:108px}.dca-brand-sub{font-size:.58rem;letter-spacing:.23em}}
@media(prefers-reduced-motion:reduce){
  #dcaLoader{transition:none}.dca-stage,.dca-ring-fill,.dca-ring-gold,.dca-logo-real,.dca-brand,.dca-brand-sub{animation:none!important;opacity:1;transform:none}
  .dca-ring-fill{stroke-dashoffset:0}.dca-ring-gold{stroke-dashoffset:0;opacity:.8}.dca-logo-real{clip-path:circle(52% at 50% 50%)}
}
</style>

<div id="dcaLoader" role="status" aria-label="Cargando Dicho con Amor">
  <div class="dca-stage">
    <svg class="dca-ring" viewBox="0 0 154 154" aria-hidden="true">
      <circle class="dca-ring-bg" cx="77" cy="77" r="70"></circle>
      <circle class="dca-ring-fill" cx="77" cy="77" r="70"></circle>
      <circle class="dca-ring-gold" cx="77" cy="77" r="70"></circle>
    </svg>
    <img class="dca-logo dca-logo-ghost" src="<?php echo BASE_URL ?>public/img/logo-dca.png" alt="" aria-hidden="true">
    <img class="dca-logo dca-logo-real" src="<?php echo BASE_URL ?>public/img/logo-dca.png" alt="Dicho con Amor">
  </div>
  <div class="dca-brand">
    <div class="dca-brand-name">Dicho con Amor</div>
    <div class="dca-brand-sub">FLORERÍA · CHOCOLATERÍA · REGALOS</div>
  </div>
</div>

<script>
(function(){
  var loader=document.getElementById('dcaLoader');
  if(!loader)return;
  if(document.hidden){loader.remove();return;}
  var started=Date.now(),pageLoaded=false,finished=false;
  var MIN_VISIBLE=3400,MAX_VISIBLE=5200;
  function finish(){
    if(finished)return;
    finished=true;
    var elapsed=Date.now()-started;
    var wait=Math.max(0,MIN_VISIBLE-elapsed);
    setTimeout(function(){
      loader.classList.add('dca-done');
      setTimeout(function(){if(loader.parentNode)loader.remove();},700);
    },wait);
  }
  window.addEventListener('load',function(){pageLoaded=true;finish();},{once:true});
  setTimeout(finish,MAX_VISIBLE);
  document.addEventListener('visibilitychange',function(){
    if(document.hidden){loader.remove();finished=true;}
  });
})();
</script>
