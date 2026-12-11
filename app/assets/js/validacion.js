/*
 * Validación dinámica de formularios (P1 y P4).
 * Se aplica a todo <form data-validar>. Para cada campo [required] vacío:
 *  - muestra el mensaje debajo del campo (data-msg o «Este campo es obligatorio»),
 *  - arma un resumen arriba con enlaces que llevan a cada campo,
 *  - lleva el cursor al primer campo que falta.
 * Mientras el usuario corrige, el aviso se actualiza solo y desaparece al completar.
 * La base de datos sigue validando por su cuenta: esto solo ayuda al usuario.
 */
(function () {
  'use strict';

  function nombreCampo(el) {
    var label = el.closest('label');
    if (!label) return el.name;
    var txt = '';
    for (var n = label.firstChild; n; n = n.nextSibling) {
      if (n.nodeType === 3) { txt = n.textContent; if (txt.trim()) break; }
    }
    return txt.replace('*', '').trim() || el.name;
  }

  function camposRequeridos(form) {
    return Array.prototype.filter.call(form.querySelectorAll('[required]'), function (el) {
      return !el.disabled;
    });
  }

  function estaVacio(el) { return !String(el.value || '').trim(); }

  function marcar(el, vacio) {
    var label = el.closest('label') || el.parentNode;
    var msg = label.querySelector('.msg-campo');
    el.classList.toggle('invalido', vacio);
    el.setAttribute('aria-invalid', vacio ? 'true' : 'false');
    if (vacio) {
      if (!msg) {
        msg = document.createElement('span');
        msg.className = 'msg-campo';
        msg.id = 'msg-' + el.name;
        msg.setAttribute('role', 'alert');
        label.appendChild(msg);
        el.setAttribute('aria-describedby', msg.id);
      }
      msg.textContent = el.getAttribute('data-msg') || 'Este campo es obligatorio.';
    } else {
      el.classList.remove('sacudir');
      if (msg) {
        msg.classList.add('saliendo');
        setTimeout(function () { if (msg.parentNode) msg.parentNode.removeChild(msg); }, 180);
      }
    }
  }

  function resumen(form, faltan) {
    var caja = form.querySelector('.resumen-faltan');
    if (!faltan.length) {
      if (caja) {
        caja.className = 'resumen-faltan listo';
        caja.innerHTML = '<strong>✓ Todo completo.</strong> Ya puedes guardar.';
        clearTimeout(caja._t);
        caja._t = setTimeout(function () { if (caja.parentNode) caja.parentNode.removeChild(caja); }, 2500);
      }
      return;
    }
    if (!caja) {
      caja = document.createElement('div');
      caja.setAttribute('role', 'status');
      caja.setAttribute('aria-live', 'polite');
      form.insertBefore(caja, form.firstChild);
    }
    clearTimeout(caja._t);
    caja.className = 'resumen-faltan';
    var n = faltan.length;
    caja.innerHTML = '<strong>' + (n === 1 ? 'Falta 1 campo obligatorio' : 'Faltan ' + n + ' campos obligatorios') +
      '</strong><span class="faltan-lista"></span>';
    var lista = caja.querySelector('.faltan-lista');
    faltan.forEach(function (el) {
      var a = document.createElement('button');
      a.type = 'button';
      a.className = 'falta';
      a.textContent = nombreCampo(el);
      a.addEventListener('click', function () {
        el.scrollIntoView({ behavior: 'smooth', block: 'center' });
        el.focus({ preventScroll: true });
      });
      lista.appendChild(a);
    });
  }

  function validar(form) {
    var faltan = camposRequeridos(form).filter(function (el) {
      var vacio = estaVacio(el);
      marcar(el, vacio);
      return vacio;
    });
    resumen(form, faltan);
    return faltan;
  }

  document.querySelectorAll('form[data-validar]').forEach(function (form) {
    var intentado = false;

    form.addEventListener('submit', function (ev) {
      intentado = true;
      var faltan = validar(form);
      if (!faltan.length) return;
      ev.preventDefault();
      faltan.forEach(function (el) {
        el.classList.remove('sacudir');
        void el.offsetWidth; // reinicia la animación
        el.classList.add('sacudir');
      });
      faltan[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
      faltan[0].focus({ preventScroll: true });
    });

    // Mientras se escribe: el aviso se actualiza en vivo (solo tras el primer intento).
    ['input', 'change'].forEach(function (tipo) {
      form.addEventListener(tipo, function (ev) {
        var el = ev.target;
        if (!el.hasAttribute('required')) return;
        if (intentado) validar(form);
        else if (el.classList.contains('invalido') && !estaVacio(el)) marcar(el, false);
      });
    });

    // Al salir de un campo obligatorio vacío, avisa en ese campo sin esperar al envío.
    form.addEventListener('focusout', function (ev) {
      var el = ev.target;
      if (!el.hasAttribute || !el.hasAttribute('required') || el.disabled) return;
      if (estaVacio(el)) marcar(el, true);
    });
  });
})();
