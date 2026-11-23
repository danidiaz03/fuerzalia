/* Fuerzalia - Detector de problemas de maquetación (responsive).

   Uso (con la app en marcha y sesión iniciada, en la consola del
   navegador o con una herramienta que ejecute JS en la página):
     const lay = eval(<contenido de este archivo>);
   (tools/ no se sirve por la web: pega el contenido o cópialo un momento
   a public/ y bórralo después).
     lay(document, window)  // o lay(iframe.contentDocument, iframe.contentWindow)
   Lo más útil es cargar cada pantalla en un <iframe> de 320, 375, 414,
   768 y 1280 px y pasarle su documento. Devuelve una lista de textos:
     SOLAPE        dos controles o textos visibles ocupan el mismo sitio
     PEGADOS       botones o campos a menos de 4 px
     TEXTO SE SALE texto más ancho que su caja
     TEXTO CORTADO texto recortado sin «…»
     PÁGINA MÁS ANCHA  la página se desplaza de lado
     ZOOM EN IOS   campo con letra de menos de 16px (iOS amplía al enfocarlo)
     SOBRESALE / SE SALE DE LA PANTALLA  un elemento pasa del borde de su
                   tarjeta (o caja con fondo o borde) o del de la pantalla
   Ignora lo fijo (barra inferior, avisos), lo oculto y el contenido de
   los <details> cerrados. Se usó en la revisión del 22-11-2026.

   Pásalo también en las dos condiciones donde más se rompe la maqueta:
     - con todos los desplegables abiertos:
         doc.querySelectorAll('details:not(.sheet)').forEach(d => d.open = true)
     - con la letra «Muy grande» de Perfil › Apariencia:
         doc.documentElement.setAttribute('data-font-size', 'muy-grande')
   Los textos en línea que parten en varias líneas se comparan línea a
   línea (getClientRects), así un título partido no «engloba» la etiqueta
   que va detrás. */
(function (doc, win) {
  const out = [];
  const W = doc.documentElement.clientWidth;
  const cs = el => win.getComputedStyle(el);
  const fixedRoot = el => { for (let a = el; a && a !== doc.body; a = a.parentElement) { const p = cs(a).position; if (p === 'fixed' || p === 'sticky') return true; } return false; };
  const hiddenRoot = el => {
    if (typeof el.checkVisibility === 'function' && !el.checkVisibility({ checkOpacity: true, checkVisibilityCSS: true, contentVisibilityAuto: true })) return true;
    for (let a = el; a && a !== doc.body; a = a.parentElement) {
      const s = cs(a);
      if (s.display === 'none' || s.visibility === 'hidden' || +s.opacity === 0 || a.classList.contains('sr-only') || a.hidden) return true;
      // Contenido de un <details> cerrado (salvo su summary)
      const d = a.parentElement;
      if (d && d.tagName === 'DETAILS' && !d.open && a.tagName !== 'SUMMARY') return true;
    }
    return false;
  };
  const clipper = el => { for (let a = el.parentElement; a && a !== doc.body; a = a.parentElement) { const s = cs(a); if (s.overflowX !== 'visible' || s.overflowY !== 'visible') return a; } return null; };
  const name = el => { const c = (el.className && typeof el.className === 'string') ? '.' + el.className.trim().split(/\s+/).slice(0, 2).join('.') : ''; const t = (el.innerText || el.value || el.getAttribute('aria-label') || '').trim().replace(/\s+/g, ' ').slice(0, 24); return el.tagName.toLowerCase() + c + (t ? ' «' + t + '»' : ''); };
  const main = doc.querySelector('main') || doc.body;

  const SEL = 'a.btn, button, input:not([type=hidden]), select, textarea, summary, .tag, .chip, label.switch, .btn-link, .stepper__btn, .tool__summary';
  const atoms = [...main.querySelectorAll(SEL)].filter(el => !hiddenRoot(el) && !fixedRoot(el)).map(el => {
    const r = el.getBoundingClientRect();
    return { el, r, rs: [...el.getClientRects()], clip: clipper(el) };
  }).filter(a => a.r.width > 1 && a.r.height > 1);

  // Visible dentro de su contenedor con scroll (si lo hay)
  const visibleIn = a => { if (!a.clip) return true; const c = a.clip.getBoundingClientRect(); return a.r.right > c.left + 1 && a.r.left < c.right - 1 && a.r.bottom > c.top + 1 && a.r.top < c.bottom - 1; };
  const vis = atoms.filter(visibleIn);

  // Texto: hojas con texto propio
  const texts = [...main.querySelectorAll('*')].filter(el => [...el.childNodes].some(n => n.nodeType === 3 && n.textContent.trim()) && !hiddenRoot(el) && !fixedRoot(el)).map(el => {
    // Caja real del texto: rects de los nodos de texto
    const range = doc.createRange(); let r = null; const rs = [];
    [...el.childNodes].filter(n => n.nodeType === 3 && n.textContent.trim()).forEach(n => { range.selectNodeContents(n); const b = range.getBoundingClientRect(); rs.push(...range.getClientRects()); if (b.width && b.height) { r = r ? { left: Math.min(r.left, b.left), top: Math.min(r.top, b.top), right: Math.max(r.right, b.right), bottom: Math.max(r.bottom, b.bottom) } : { left: b.left, top: b.top, right: b.right, bottom: b.bottom }; } });
    return r ? { el, r, rs, clip: clipper(el) } : null;
  }).filter(Boolean).filter(visibleIn);

  const related = (a, b) => a.contains(b) || b.contains(a);
  const inter = (a, b) => ({ x: Math.min(a.right, b.right) - Math.max(a.left, b.left), y: Math.min(a.bottom, b.bottom) - Math.max(a.top, b.top) });

  // 1. Solapes entre controles y entre texto y controles/texto
  const all = vis.concat(texts);
  const seen = new Set();
  for (let i = 0; i < all.length; i++) {
    for (let j = i + 1; j < all.length; j++) {
      const A = all[i], B = all[j];
      if (A.el === B.el || related(A.el, B.el)) continue;
      // Un control que contiene texto ya se descarta con related; label con su input también
      if (A.el.tagName === 'LABEL' && A.el.control === B.el || B.el.tagName === 'LABEL' && B.el.control === A.el) continue;
      let k = inter(A.r, B.r);
      if (!(k.x > 2 && k.y > 2)) continue;
      // Un texto o control en línea que parte en varias líneas: su caja
      // total «engloba» lo que va detrás aunque no se toquen. Se mira
      // línea a línea (getClientRects) y se queda el mayor solape real.
      let best = { x: 0, y: 0 };
      for (const ra of (A.rs && A.rs.length ? A.rs : [A.r])) {
        for (const rb of (B.rs && B.rs.length ? B.rs : [B.r])) {
          const q = inter(ra, rb);
          if (q.x > 2 && q.y > 2 && q.x * q.y > best.x * best.y) best = q;
        }
      }
      k = best;
      if (k.x > 2 && k.y > 2) {
        const key = name(A.el) + ' ⟷ ' + name(B.el);
        if (!seen.has(key)) { seen.add(key); out.push('SOLAPE ' + Math.round(k.x) + '×' + Math.round(k.y) + ': ' + key); }
      }
    }
  }

  // 2. Controles pegados (menos de 4 px) sin solaparse
  for (let i = 0; i < vis.length; i++) {
    for (let j = i + 1; j < vis.length; j++) {
      const A = vis[i], B = vis[j];
      if (related(A.el, B.el)) continue;
      const k = inter(A.r, B.r);
      if (k.x > 2 && k.y > 2) continue; // ya es solape
      const gapX = Math.max(A.r.left, B.r.left) - Math.min(A.r.right, B.r.right);
      const gapY = Math.max(A.r.top, B.r.top) - Math.min(A.r.bottom, B.r.bottom);
      const sideBySide = k.y > 4 && gapX >= -2 && gapX < 4;
      const stacked = k.x > 4 && gapY >= -2 && gapY < 4;
      if (sideBySide || stacked) {
        // Los grupos pensados como uno (input dentro de stepper, segmented) se toleran
        if (A.el.closest('.segmented, .input-group, .search-box') && A.el.closest('.segmented, .input-group, .search-box') === B.el.closest('.segmented, .input-group, .search-box')) continue;
        const key = name(A.el) + ' | ' + name(B.el);
        if (!seen.has(key)) { seen.add(key); out.push('PEGADOS ' + (sideBySide ? 'en fila ' + Math.round(gapX) : 'en columna ' + Math.round(gapY)) + 'px: ' + key); }
      }
    }
  }

  // 3. Texto que se sale de su caja o queda cortado
  [...main.querySelectorAll('*')].forEach(el => {
    if (hiddenRoot(el) || fixedRoot(el)) return;
    const s = cs(el);
    if (s.display === 'inline' || el.tagName === 'svg' || el.closest('svg')) return;
    if (el.scrollWidth > el.clientWidth + 1 && el.clientWidth > 0) {
      if (s.overflowX === 'visible' && [...el.childNodes].some(n => n.nodeType === 3 && n.textContent.trim())) {
        out.push('TEXTO SE SALE (' + (el.scrollWidth - el.clientWidth) + 'px): ' + name(el));
      } else if (s.overflowX === 'hidden' && s.textOverflow !== 'ellipsis' && [...el.childNodes].some(n => n.nodeType === 3 && n.textContent.trim())) {
        out.push('TEXTO CORTADO: ' + name(el));
      }
    }
  });

  // 4. La página se sale de lado
  if (doc.documentElement.scrollWidth > W + 1) out.push('PÁGINA MÁS ANCHA: ' + doc.documentElement.scrollWidth + ' > ' + W);

  // 5. Campos con letra de menos de 16px: Safari en iOS amplía la página al
  //    enfocarlos. Cuenta también los ocultos (hojas, desplegables cerrados):
  //    cuando se abran tendrán la misma letra.
  doc.querySelectorAll('input, select, textarea').forEach(el => {
    if (el.tagName === 'INPUT' && /^(hidden|checkbox|radio|range|submit|button|reset|file|color|image)$/.test(el.type)) return;
    const fs = parseFloat(cs(el).fontSize);
    if (fs < 16) out.push('ZOOM EN IOS (' + Math.round(fs * 10) / 10 + 'px): ' + name(el));
  });


  // 6. Elementos que sobresalen: de la pantalla, o de su «caja» (el
  //    antepasado más cercano con fondo o borde: tarjeta, aviso, pastilla,
  //    barra). Mira toda la página, también cabecera, barra de abajo y pie.
  //    Lo que está dentro de algo con scroll o recorte se ignora: una fila
  //    de fichas que se desliza de lado sobresale a propósito.
  const transparent = c => !c || c === 'transparent' || /rgba\(.*,\s*0\)$/.test(c);
  const boxOf = el => {
    for (let a = el.parentElement; a && a !== doc.body && a !== doc.documentElement; a = a.parentElement) {
      const s = cs(a);
      if (s.overflowX !== 'visible') return { a, clip: true };
      if (!transparent(s.backgroundColor) || parseFloat(s.borderLeftWidth) > 0 || parseFloat(s.borderRightWidth) > 0) return { a, clip: false };
    }
    return null;
  };
  const scrolls = el => { for (let a = el.parentElement; a && a !== doc.body; a = a.parentElement) if (cs(a).overflowX !== 'visible') return true; return false; };
  const flagged = new Set();
  [...doc.body.querySelectorAll('*')].forEach(el => {
    if ((el.closest('svg') && el.tagName.toLowerCase() !== 'svg') || ['SCRIPT', 'STYLE', 'TEMPLATE', 'OPTION', 'BR'].includes(el.tagName)) return;
    for (let p = el.parentElement; p; p = p.parentElement) if (flagged.has(p)) return;
    if (hiddenRoot(el)) return;
    const r = el.getBoundingClientRect();
    if (r.width < 1 || r.height < 1) return;
    if (r.right <= 0 || r.left >= W) return; // fuera del todo a propósito (enlace «Saltar al contenido»)
    if (r.right > W + 1 || r.left < -1) {
      if (!scrolls(el)) { flagged.add(el); out.push('SE SALE DE LA PANTALLA (' + Math.round(Math.max(r.right - W, -r.left)) + 'px): ' + name(el)); }
      return;
    }
    // Las capas fijas (paneles inferiores, avisos) no pertenecen a su tarjeta.
    if (fixedRoot(el)) return;
    const b = boxOf(el);
    if (!b || b.clip) return;
    const br = b.a.getBoundingClientRect();
    const d = Math.max(r.right - br.right, br.left - r.left);
    if (d > 1.5) { flagged.add(el); out.push('SOBRESALE (' + Math.round(d) + 'px) de ' + name(b.a) + ': ' + name(el)); }
  });
  return out;
})
