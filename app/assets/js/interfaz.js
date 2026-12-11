/*
 * PREVERIX · interacción de la interfaz (sin librerías).
 * Solo mejora la presentación: si este archivo no carga, todas las pantallas siguen funcionando igual.
 *  1. Menú móvil (botón de tres líneas).
 *  2. Barra compacta al bajar la página.
 *  3. Aparición suave de tarjetas, tablas y mensajes al entrar en pantalla.
 *  4. Contadores animados en los indicadores (P5).
 *  5. Botón «volver arriba».
 *  6. Estado «procesando…» en el botón de un formulario enviado.
 *  7. Avisos que se pueden cerrar.
 */
(function () {
  'use strict';
  var quieto = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  document.documentElement.classList.add('js');

  // 1. Menú móvil
  var barra = document.getElementById('barra');
  var boton = barra && barra.querySelector('.menu-btn');
  if (boton) {
    boton.addEventListener('click', function () {
      var abierto = barra.classList.toggle('abierta');
      boton.setAttribute('aria-expanded', abierto ? 'true' : 'false');
      boton.setAttribute('aria-label', abierto ? 'Cerrar el menú' : 'Abrir el menú');
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && barra.classList.contains('abierta')) { boton.click(); boton.focus(); }
    });
  }

  // 2. Barra compacta y 5. volver arriba
  var arriba = document.createElement('button');
  arriba.type = 'button';
  arriba.className = 'arriba no-print';
  arriba.setAttribute('aria-label', 'Volver arriba');
  arriba.innerHTML = '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5M5 12l7-7 7 7"/></svg>';
  arriba.addEventListener('click', function () { window.scrollTo({ top: 0, behavior: quieto ? 'auto' : 'smooth' }); });
  document.body.appendChild(arriba);
  var pendiente = false;
  function alBajar() {
    pendiente = false;
    var y = window.scrollY || document.documentElement.scrollTop;
    if (barra) barra.classList.toggle('compacta', y > 24);
    arriba.classList.toggle('visible', y > 500);
  }
  window.addEventListener('scroll', function () {
    if (!pendiente) { pendiente = true; window.requestAnimationFrame(alBajar); }
  }, { passive: true });
  alBajar();

  // 3. Aparición suave
  var selector = '.encabezado, .tarjeta-base, form.ficha, .filtros, .org, .sujeto, .resultado, .cierre, ' +
                 'main > table, .msg, article.tarjeta, .kpis > div, .leyenda, .vacio';
  var piezas = document.querySelectorAll(selector);
  if (!quieto && 'IntersectionObserver' in window) {
    var obs = new IntersectionObserver(function (entradas) {
      entradas.forEach(function (en) {
        if (en.isIntersecting) { en.target.classList.add('visible'); obs.unobserve(en.target); }
      });
    }, { rootMargin: '0px 0px -40px 0px' });
    Array.prototype.forEach.call(piezas, function (el, i) {
      el.classList.add('revelar');
      el.style.transitionDelay = Math.min(i, 6) * 45 + 'ms';
      obs.observe(el);
    });
  }

  // 4. Contadores
  Array.prototype.forEach.call(document.querySelectorAll('.kpis span'), function (el) {
    var fin = parseInt(el.textContent, 10);
    if (quieto || isNaN(fin) || fin <= 0) return;
    var t0 = null, dur = 700;
    el.textContent = '0';
    function paso(t) {
      if (!t0) t0 = t;
      var p = Math.min((t - t0) / dur, 1);
      el.textContent = String(Math.round(fin * (1 - Math.pow(1 - p, 3))));
      if (p < 1) window.requestAnimationFrame(paso);
    }
    window.requestAnimationFrame(paso);
  });

  // 6. Procesando… (después de la validación: si validacion.js frenó el envío, no se marca)
  document.addEventListener('submit', function (e) {
    var form = e.target;
    setTimeout(function () {
      if (e.defaultPrevented || form.method.toLowerCase() !== 'post') return;
      var b = form.querySelector('button:not([type="button"])');
      if (b) { b.classList.add('cargando'); b.setAttribute('aria-busy', 'true'); }
    }, 0);
  });
  window.addEventListener('pageshow', function () {
    Array.prototype.forEach.call(document.querySelectorAll('.cargando'), function (b) {
      b.classList.remove('cargando'); b.removeAttribute('aria-busy'); b.disabled = false;
    });
  });

  // 7. Avisos que se pueden cerrar
  Array.prototype.forEach.call(document.querySelectorAll('main > .aviso'), function (av) {
    var x = document.createElement('button');
    x.type = 'button';
    x.className = 'cerrar-aviso';
    x.setAttribute('aria-label', 'Cerrar aviso');
    x.textContent = '×';
    x.addEventListener('click', function () {
      av.classList.add('saliendo');
      setTimeout(function () { av.remove(); }, quieto ? 0 : 200);
    });
    av.appendChild(x);
  });
})();
