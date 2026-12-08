/*
 * Gota Cero · Liquid Glass
 *  1) Luz especular: el brillo de cada superficie sigue al puntero.
 *  2) Refracción real: en navegadores Chromium, cada superficie dobla la luz en sus
 *     bordes con un filtro SVG (feDisplacementMap) aplicado como backdrop-filter.
 * Todo es mejora progresiva: sin esto, el CSS ya ofrece cristal esmerilado.
 */
(function () {
  'use strict';

  var SUPERFICIES = '.glass-card, .glass-panel';
  var mq = function (q) { return window.matchMedia ? window.matchMedia(q) : { matches: false }; };
  var root = document.documentElement;

  /* ---------- 1) Luz que sigue al puntero ---------- */
  if (!mq('(prefers-reduced-motion: reduce)').matches && mq('(hover: hover)').matches) {
    var raf = 0;
    var evento = null;
    var previo = null;

    document.addEventListener('pointermove', function (ev) {
      evento = ev;
      if (raf) { return; }
      raf = requestAnimationFrame(function () {
        raf = 0;
        var objetivo = evento.target && evento.target.closest ? evento.target.closest(SUPERFICIES) : null;
        if (previo && previo !== objetivo) { previo.style.removeProperty('--glow'); }
        if (!objetivo) { previo = null; return; }
        var r = objetivo.getBoundingClientRect();
        objetivo.style.setProperty('--mx', (evento.clientX - r.left) + 'px');
        objetivo.style.setProperty('--my', (evento.clientY - r.top) + 'px');
        objetivo.style.setProperty('--glow', '1');
        previo = objetivo;
      });
    }, { passive: true });

    root.addEventListener('mouseleave', function () {
      if (previo) { previo.style.removeProperty('--glow'); previo = null; }
    });
  }

  /* ---------- 2) Refracción SVG (solo Chromium, pantallas anchas) ---------- */
  var ua = navigator.userAgent || '';
  var esChromium = /\bChrome\/\d+/.test(ua) && !/\b(Firefox|FxiOS)\//.test(ua);
  var soportaUrl = window.CSS && CSS.supports && CSS.supports('backdrop-filter', 'url(#a) blur(2px)');

  if (!esChromium || !soportaUrl || mq('(prefers-reduced-transparency: reduce)').matches ||
      !window.ResizeObserver || window.innerWidth < 760) {
    return;
  }

  try {
    var NS = 'http://www.w3.org/2000/svg';
    var XLINK = 'http://www.w3.org/1999/xlink';
    var ESCALA = 30;          // intensidad del desplazamiento en píxeles
    var BANDA_MAX = 28;       // ancho de la zona de borde que refracta
    var contador = 0;

    var svg = document.createElementNS(NS, 'svg');
    svg.setAttribute('aria-hidden', 'true');
    svg.setAttribute('width', '0');
    svg.setAttribute('height', '0');
    svg.style.cssText = 'position:absolute;width:0;height:0;pointer-events:none';
    var defs = document.createElementNS(NS, 'defs');
    svg.appendChild(defs);
    document.body.appendChild(svg);

    // Mapa de desplazamiento: gris neutro (128) en el centro; en cada borde, un degradado
    // que empuja el muestreo hacia el interior (R = eje X, G = eje Y).
    function mapa(w, h, b) {
      var s =
        '<svg xmlns="http://www.w3.org/2000/svg" width="' + w + '" height="' + h + '" viewBox="0 0 ' + w + ' ' + h + '">' +
        '<defs>' +
        '<linearGradient id="l" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="rgb(255,128,128)"/><stop offset="1" stop-color="rgb(255,128,128)" stop-opacity="0"/></linearGradient>' +
        '<linearGradient id="r" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="rgb(0,128,128)" stop-opacity="0"/><stop offset="1" stop-color="rgb(0,128,128)"/></linearGradient>' +
        '<linearGradient id="t" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="rgb(128,255,128)"/><stop offset="1" stop-color="rgb(128,255,128)" stop-opacity="0"/></linearGradient>' +
        '<linearGradient id="b" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="rgb(128,0,128)" stop-opacity="0"/><stop offset="1" stop-color="rgb(128,0,128)"/></linearGradient>' +
        '</defs>' +
        '<rect width="' + w + '" height="' + h + '" fill="rgb(128,128,128)"/>' +
        '<rect width="' + b + '" height="' + h + '" fill="url(#l)"/>' +
        '<rect x="' + (w - b) + '" width="' + b + '" height="' + h + '" fill="url(#r)"/>' +
        '<rect width="' + w + '" height="' + b + '" fill="url(#t)"/>' +
        '<rect y="' + (h - b) + '" width="' + w + '" height="' + b + '" fill="url(#b)"/>' +
        '</svg>';
      return 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(s);
    }

    function preparar(el) {
      var id = 'lg-' + (++contador);

      var filtro = document.createElementNS(NS, 'filter');
      filtro.setAttribute('id', id);
      filtro.setAttribute('filterUnits', 'userSpaceOnUse');
      filtro.setAttribute('primitiveUnits', 'userSpaceOnUse');
      filtro.setAttribute('color-interpolation-filters', 'sRGB');

      var img = document.createElementNS(NS, 'feImage');
      img.setAttribute('result', 'mapa');
      img.setAttribute('preserveAspectRatio', 'none');

      var desp = document.createElementNS(NS, 'feDisplacementMap');
      desp.setAttribute('in', 'SourceGraphic');
      desp.setAttribute('in2', 'mapa');
      desp.setAttribute('scale', String(ESCALA));
      desp.setAttribute('xChannelSelector', 'R');
      desp.setAttribute('yChannelSelector', 'G');

      filtro.appendChild(img);
      filtro.appendChild(desp);
      defs.appendChild(filtro);

      var ultimo = '';
      function actualizar() {
        var w = Math.round(el.offsetWidth);
        var h = Math.round(el.offsetHeight);
        if (w < 40 || h < 40) { return; }
        var clave = w + 'x' + h;
        if (clave === ultimo) { return; }
        ultimo = clave;

        var b = Math.max(8, Math.round(Math.min(BANDA_MAX, w / 4, h / 3)));
        var uri = mapa(w, h, b);
        ['x', 'y'].forEach(function (a) { filtro.setAttribute(a, '0'); img.setAttribute(a, '0'); });
        filtro.setAttribute('width', String(w));
        filtro.setAttribute('height', String(h));
        img.setAttribute('width', String(w));
        img.setAttribute('height', String(h));
        img.setAttribute('href', uri);
        img.setAttributeNS(XLINK, 'xlink:href', uri);

        el.style.setProperty('backdrop-filter',
          'url(#' + id + ') blur(12px) saturate(175%) brightness(1.06)');
      }

      var pendiente = 0;
      new ResizeObserver(function () {
        if (pendiente) { return; }
        pendiente = requestAnimationFrame(function () { pendiente = 0; actualizar(); });
      }).observe(el);
      actualizar();
    }

    var lista = document.querySelectorAll(SUPERFICIES);
    for (var i = 0; i < lista.length; i++) {
      if (!lista[i].hasAttribute('data-sin-refraccion')) { preparar(lista[i]); }
    }
    root.classList.add('lg-refract');
  } catch (err) {
    if (window.console) { console.warn('Liquid Glass: refracción desactivada', err); }
  }
})();
