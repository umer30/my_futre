// Phone par popups bottom sheet (IP-6.4): neeche ki taraf kheencho to band.
// Har popup pehle se backdrop click par band hota hai (e.target === backdrop), is liye swipe ke
// aakhir mein wahi click chalaya jata hai — page ka apna close() (focus wapas, scroll lock, timers)
// waisa hi chalta hai. Document par ek listener, is liye bina refresh aaye pages par bhi kaam karta hai.
(function () {
  'use strict';
  var CARDS = '.modal-backdrop > .modal-card, .pairing-backdrop > .pairing-modal, .pairing-dl-backdrop > .pairing-dl-modal, .paper-opts > *, .sc-backdrop > .sc-panel';
  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var HANDLE_ZONE = 56; // card ke upar itne px se kheencho to andar scroll ho tab bhi sheet chale
  var st = null;

  // Ungli ke neeche koi element upar scroll ho chuka hai? Tab neeche kheenchna = content scroll.
  function scrolledInside(el, card) {
    for (; el && el !== card.parentElement; el = el.parentElement) {
      if (el.scrollTop > 0) return true;
    }
    return false;
  }
  function reset(card, back) {
    card.style.transition = '';
    card.style.transform = '';
    card.style.animation = '';
    back.style.backgroundColor = '';
  }
  // Popup band ho (kisi bhi tareeqe se) to inline styles saaf, agli dafa phir slide-up animation.
  function resetWhenHidden(card, back) {
    if (back.hidden) { reset(card, back); return; }
    var mo = new MutationObserver(function () {
      if (back.hidden) { mo.disconnect(); reset(card, back); }
    });
    mo.observe(back, { attributes: true, attributeFilter: ['hidden'] });
  }

  document.addEventListener('touchstart', function (e) {
    st = null;
    if (e.touches.length !== 1) return;
    var card = e.target.closest && e.target.closest(CARDS);
    if (!card || card.parentElement.hidden) return;
    var rect = card.getBoundingClientRect();
    if (Math.abs(rect.bottom - window.innerHeight) > 2) return; // sirf jab neeche chipki sheet ho (phone), center popup nahi
    var t = e.touches[0];
    var inHandle = t.clientY - rect.top < HANDLE_ZONE;
    if (!inHandle && scrolledInside(e.target, card)) return;
    st = { card: card, back: card.parentElement, y0: t.clientY, x0: t.clientX, dy: 0, drag: false, bg: '', pts: [[t.clientY, Date.now()]] };
  }, { passive: true });

  document.addEventListener('touchmove', function (e) {
    if (!st) return;
    var t = e.touches[0], dy = t.clientY - st.y0, dx = t.clientX - st.x0, now = Date.now();
    st.pts.push([t.clientY, now]);
    while (st.pts.length > 2 && now - st.pts[0][1] > 120) st.pts.shift(); // sirf aakhri ~120ms
    if (!st.drag) {
      if (Math.abs(dy) < 8 && Math.abs(dx) < 8) return;
      if (dy <= 0 || Math.abs(dx) > Math.abs(dy)) { st = null; return; } // upar ya side: normal scroll
      st.drag = true;
      pressOff(false); // sheet kheench rahe hain: andar ka button daba hua na dikhe (IP-6.8)
      st.bg = getComputedStyle(st.back).backgroundColor;
      st.card.style.animation = 'none';
      st.card.style.transition = 'none';
      resetWhenHidden(st.card, st.back);
    }
    if (e.cancelable) e.preventDefault(); // page scroll / pull-to-refresh nahi
    st.dy = Math.max(0, dy);
    st.card.style.transform = 'translateY(' + st.dy + 'px)';
    var k = 1 - Math.min(1, st.dy / (st.card.offsetHeight || 1)) * 0.7;
    var m = st.bg.match(/rgba?\(([^)]+)\)/);
    if (m) {
      var p = m[1].split(',');
      var a = p.length > 3 ? parseFloat(p[3]) : 1;
      st.back.style.backgroundColor = 'rgba(' + p[0] + ',' + p[1] + ',' + p[2] + ',' + (a * k).toFixed(3) + ')';
    }
  }, { passive: false });

  function end() {
    if (!st) return;
    var s = st; st = null;
    if (!s.drag) return;
    var h = s.card.offsetHeight || 1;
    // Raftaar aakhri ~120ms ki harkat se (tez flick = band, chahe faasla kam ho)
    var a = s.pts[0], b = s.pts[s.pts.length - 1];
    var speed = (b[0] - a[0]) / Math.max(16, b[1] - a[1]); // px/ms
    var close = s.dy > Math.min(140, h * 0.3) || (speed > 0.55 && s.dy > 40);
    if (close) {
      var finish = function () {
        s.back.click(); // page ka apna "backdrop click = band" chalta hai
        // Agar page ne band nahi kiya (koi rok) to sheet wapas
        setTimeout(function () {
          if (!s.back.hidden && !s.back.classList.contains('is-closing')) {
            s.card.style.transition = reduceMotion ? 'none' : 'transform .25s cubic-bezier(.16,1,.3,1)';
            s.card.style.transform = '';
            s.back.style.backgroundColor = '';
          }
        }, 260);
      };
      if (reduceMotion) { finish(); return; }
      s.card.style.transition = 'transform .2s cubic-bezier(.4,0,1,1)';
      s.card.style.transform = 'translateY(' + (h + 24) + 'px)';
      s.back.style.transition = 'background-color .2s';
      s.back.style.backgroundColor = 'rgba(0,0,0,0)';
      setTimeout(function () { s.back.style.transition = ''; finish(); }, 200);
    } else {
      s.card.style.transition = reduceMotion ? 'none' : 'transform .28s cubic-bezier(.16,1,.3,1)';
      s.card.style.transform = '';
      s.back.style.backgroundColor = '';
    }
  }
  document.addEventListener('touchend', end, { passive: true });
  document.addEventListener('touchcancel', end, { passive: true });

  // ---- Back button (IP-6.5): popup / phone menu khula ho to Back pehle use band kare ----
  // Popup khulte hi usi URL ki ek history entry ({tsSheet:1}). Back = pehle pichla step (jahan
  // "wapas" button ho), warna band. X / swipe / Escape se band ho to woh entry chupke se hatao.
  // nav.js apne popstate se pehle TSSheet.onPop() poochta hai.
  var LAYERS = '.modal-backdrop, .pairing-backdrop, .pairing-dl-backdrop, .paper-opts, .sc-backdrop'; // .sc-backdrop = support chat panel
  var STEP_BACK = '#pp-back, #pairing-back, .modal-back-link[data-back]';
  var layer = null, skipPop = 0;
  var reuse = !!(history.state && history.state.tsSheet); // reload ke baad pichli sheet entry dobara istemal
  function isLayer(el) { return el.id === 'site-nav' || (el.matches && el.matches(LAYERS)); }
  function isOpen(el) {
    if (!el || !el.isConnected) return false;
    if (el.id === 'site-nav') return el.classList.contains('open');
    return !el.hidden && !el.classList.contains('is-closing');
  }
  function sheetEntry() { return !!(history.state && history.state.tsSheet); }
  function arm(el) {
    layer = el;
    if (reuse && sheetEntry()) { reuse = false; return; }
    reuse = false;
    history.pushState({ tsSheet: 1, y: window.scrollY }, '');
  }
  function closeLayer(el) {
    if (el.id === 'site-nav') {
      var t = document.querySelector('.nav-toggle');
      if (t) t.click(); else el.classList.remove('open');
    } else {
      el.click(); // page ka apna backdrop-click close
    }
  }
  new MutationObserver(function (muts) {
    muts.forEach(function (m) {
      var el = m.target;
      if (!isLayer(el)) return;
      if (isOpen(el)) { if (!layer) arm(el); }
      else if (layer === el) {
        layer = null;
        if (sheetEntry()) { skipPop++; history.back(); }
      }
    });
  }).observe(document.body, { subtree: true, attributes: true, attributeFilter: ['hidden', 'class'] });
  // Jo popup is script se pehle khul chuka (plans ?go=pro)
  Array.prototype.forEach.call(document.querySelectorAll(LAYERS), function (el) { if (!layer && isOpen(el)) arm(el); });

  function handlePop(e) {
    if (skipPop > 0) { skipPop--; return true; } // hamara apna history.back()
    if (layer && isOpen(layer)) {
      var el = layer;
      layer = null;
      var step = el.id === 'site-nav' ? null : Array.prototype.filter.call(el.querySelectorAll(STEP_BACK), function (b) { return b.offsetParent !== null; })[0];
      if (step) {
        step.click();
        if (isOpen(el)) { layer = el; history.pushState({ tsSheet: 1, y: window.scrollY }, ''); } // abhi khula: agla Back phir
      } else {
        closeLayer(el);
      }
      return true;
    }
    layer = null;
    // Forward se kisi band popup ki purani entry par aa gaye: chupke se wapas
    if (e.state && e.state.tsSheet) { skipPop++; history.back(); return true; }
    return false;
  }
  function onPop(e) {
    if (!('__tsSheet' in e)) e.__tsSheet = handlePop(e);
    return e.__tsSheet;
  }
  window.TSSheet = { onPop: onPop };
  window.addEventListener('popstate', function (e) { onPop(e); }); // nav.js na ho tab bhi

  // Bina refresh naya page: purana popup DOM se nikal gaya
  document.addEventListener('ts:page', function () { layer = null; });

  // Popup/menu ke andar ka link jo poora reload karega: sheet entry ko replace karo, taake
  // naye page se Back seedha pichle page par aaye (do dafa Back nahi). nav.js wale links woh khud karta hai.
  document.addEventListener('click', function (e) {
    if (!layer || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    var a = e.target.closest && e.target.closest('a[href]');
    if (!a || !layer.contains(a) || (a.target && a.target !== '_self') || a.hasAttribute('download') || !sheetEntry()) return;
    var url = new URL(a.href, location.href);
    if (url.origin !== location.origin) return;
    e.preventDefault();
    location.replace(url.href);
  });
  // ---- Paper bar (IP-6.7): phone par neeche PDF · Word · Options ----
  // PDF/Word = page ka asal button ([data-pb-pdf] / [data-pb-word]) dabao. Options = #paper-opts sheet.
  function pbSync() {
    var bar = document.getElementById('paperbar');
    if (!bar) return;
    ['pdf', 'word', 'save'].forEach(function (k) {
      var b = bar.querySelector('[data-pb="' + k + '"]');
      if (b) b.hidden = !document.querySelector('[data-pb-' + k + ']');
    });
  }
  pbSync();
  document.addEventListener('ts:page', pbSync);
  var optsFrom = null;
  function optsOpen(btn) {
    var o = document.getElementById('paper-opts');
    if (!o) return;
    optsFrom = btn;
    o.hidden = false;
    document.body.style.overflow = 'hidden';
    btn.setAttribute('aria-expanded', 'true');
    var d = o.querySelector('[data-pb-close]');
    if (d) d.focus({ preventScroll: true });
  }
  function optsClose() {
    var o = document.getElementById('paper-opts');
    if (!o || o.hidden) return;
    o.hidden = true;
    document.body.style.overflow = '';
    if (optsFrom && optsFrom.isConnected) { optsFrom.setAttribute('aria-expanded', 'false'); optsFrom.focus({ preventScroll: true }); }
    optsFrom = null;
  }
  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('#paperbar [data-pb]');
    if (b) {
      var k = b.getAttribute('data-pb');
      if (k === 'options') { optsOpen(b); return; }
      var t = document.querySelector('[data-pb-' + k + ']');
      if (t) t.click();
      return;
    }
    var o = document.getElementById('paper-opts');
    if (o && !o.hidden && (e.target === o || (e.target.closest && e.target.closest('[data-pb-close]')))) optsClose();
  });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') optsClose(); });
  // ---- Press effect (IP-6.8): har tap par foran dabne ka asar ----
  // pointerdown par element par data-pressed (text / sm / lg). Touch par ~35ms ruk kar (scroll shuru ho
  // to pointercancel aata hai aur kuch nahi dabta); tap pehle khatam ho to foran, kam az kam 90ms dikhe.
  // Intezar requestAnimationFrame se, setTimeout se nahi: touchstart ke baad Chrome ~100ms tak timers
  // rok deta hai (scroll ko tarjeeh), frames chalte rehte hain.
  var PRESS = 'a[href], button, [role="button"], label, summary, .pp-board-card';
  var TYPING = 'input:not([type=checkbox]):not([type=radio]):not([type=hidden]):not([type=file]), textarea, select';
  var pressed = null, pending = null, pressAt = 0;
  function pressKind(el) {
    if (getComputedStyle(el).display === 'inline') return 'text';
    return el.offsetWidth > 320 ? 'lg' : 'sm';
  }
  function pressOn(el) {
    pending = null;
    if (!el.isConnected) return;
    pressed = el;
    pressAt = Date.now();
    el.setAttribute('data-pressed', pressKind(el));
  }
  function pressOff(hold) {
    if (pending && hold) pressOn(pending); // tez tap: timer se pehle chhoda, phir bhi asar dikhao
    pending = null;
    if (!pressed) return;
    var el = pressed;
    pressed = null;
    var wait = hold ? Math.max(0, 90 - (Date.now() - pressAt)) : 0;
    if (wait) setTimeout(function () { el.removeAttribute('data-pressed'); }, wait);
    else el.removeAttribute('data-pressed');
  }
  document.addEventListener('pointerdown', function (e) {
    if (e.pointerType === 'mouse' && e.button !== 0) return;
    pressOff(false);
    var el = e.target.closest && e.target.closest(PRESS);
    if (!el || el.disabled || el.getAttribute('aria-disabled') === 'true') return;
    if (el.matches('label') && el.querySelector(TYPING)) return; // form field ka label: dabna nahi
    if (e.pointerType === 'touch') {
      pending = el;
      var t0 = performance.now();
      (function wait() {
        if (pending !== el) return; // chhod diya / scroll / naya tap
        if (performance.now() - t0 >= 35) pressOn(el); else requestAnimationFrame(wait);
      })();
    }
    else pressOn(el);
  }, { passive: true });
  document.addEventListener('pointerup', function () { pressOff(true); }, { passive: true });
  document.addEventListener('pointercancel', function () { pressOff(false); }, { passive: true }); // scroll shuru
  document.addEventListener('contextmenu', function () { pressOff(false); });
  window.addEventListener('blur', function () { pressOff(false); });
})();
