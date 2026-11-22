/* Fuerzalia - Comprobador de contraste (WCAG 2.1 AA).

   Uso, igual que tools/revisar-maquetacion.js:
     const contraste = eval(<contenido de este archivo>);
     contraste(document, window)   // o con el documento de un <iframe>
   Devuelve una lista «CONTRASTE 3.21 (necesita 4.5): <elemento>».

   Para cada elemento visible con texto propio calcula el color del texto
   y el del fondo real: recorre los antecesores mezclando los fondos
   semitransparentes (rgba, color-mix) hasta llegar a uno opaco, como hace
   el navegador al pintar. Texto grande (≥ 24 px, o ≥ 18,66 px en negrita)
   necesita 3:1; el resto, 4,5:1. Ignora lo oculto, el texto con opacidad
   baja a propósito (marcadores de posición) y las imágenes de fondo.
   Pásalo en claro y en oscuro (data-theme="dark" en <html>), con los
   desplegables abiertos: en oscuro, el gris apagado sobre fondos tintados
   de naranja fue lo que más falló (22-11-2026). */
(function (doc, win) {
  const out = [];
  const cs = el => win.getComputedStyle(el);

  const parse = c => {
    const m = String(c).match(/rgba?\(([^)]+)\)/);
    if (!m) return null;
    const p = m[1].split(/[\s,\/]+/).filter(Boolean).map(Number);
    return [p[0], p[1], p[2], p.length > 3 ? p[3] : 1];
  };
  const over = (top, bottom) => {
    const a = top[3];
    return [0, 1, 2].map(i => top[i] * a + bottom[i] * (1 - a)).concat(1);
  };
  const lum = c => {
    const f = v => { v /= 255; return v <= .03928 ? v / 12.92 : Math.pow((v + .055) / 1.055, 2.4); };
    return .2126 * f(c[0]) + .7152 * f(c[1]) + .0722 * f(c[2]);
  };
  const ratio = (a, b) => { const x = lum(a), y = lum(b); return (Math.max(x, y) + .05) / (Math.min(x, y) + .05); };

  // Fondo efectivo: pila de fondos desde el elemento hacia arriba.
  const backgroundOf = el => {
    const layers = [];
    for (let a = el; a; a = a.parentElement) {
      const s = cs(a);
      if (s.backgroundImage && s.backgroundImage !== 'none' && !s.backgroundImage.startsWith('linear-gradient')) return null; // imagen: no se puede juzgar
      const c = parse(s.backgroundColor);
      if (c && c[3] > 0) { layers.push(c); if (c[3] >= 1) break; }
    }
    let bg = parse(cs(doc.documentElement).backgroundColor) || [255, 255, 255, 1];
    if (bg[3] < 1) bg = [255, 255, 255, 1];
    for (let i = layers.length - 1; i >= 0; i--) bg = over(layers[i], bg);
    return bg;
  };

  const hidden = el => {
    if (typeof el.checkVisibility === 'function' && !el.checkVisibility({ checkOpacity: true, checkVisibilityCSS: true })) return true;
    for (let a = el; a; a = a.parentElement) {
      if (a.classList && a.classList.contains('sr-only')) return true;
      if (+cs(a).opacity < .6) return true;
    }
    return false;
  };
  const name = el => el.tagName.toLowerCase() + (typeof el.className === 'string' && el.className ? '.' + el.className.trim().split(/\s+/).slice(0, 2).join('.') : '') + ' «' + (el.textContent || '').trim().replace(/\s+/g, ' ').slice(0, 28) + '»';

  const seen = new Set();
  doc.querySelectorAll('body *').forEach(el => {
    if (!['SCRIPT', 'STYLE', 'svg', 'path'].includes(el.tagName) && [...el.childNodes].some(n => n.nodeType === 3 && n.textContent.trim()) && !hidden(el)) {
      const s = cs(el);
      let fg = parse(s.color);
      if (!fg) return;
      const bg = backgroundOf(el);
      if (!bg) return;
      if (fg[3] < 1) fg = over(fg, bg);
      const size = parseFloat(s.fontSize);
      const bold = parseInt(s.fontWeight, 10) >= 700;
      const need = (size >= 24 || (bold && size >= 18.66)) ? 3 : 4.5;
      const r = ratio(fg, bg);
      if (r < need - 0.01) {
        const key = name(el).replace(/«.*»/, '') + s.color + '|' + bg.join(',');
        if (!seen.has(key)) { seen.add(key); out.push('CONTRASTE ' + r.toFixed(2) + ' (necesita ' + need + '): ' + name(el) + ' color ' + s.color + ' sobre rgb(' + bg.slice(0, 3).map(Math.round).join(',') + ')'); }
      }
    }
  });
  return out;
})
