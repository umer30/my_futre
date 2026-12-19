// Phone par popups bottom sheet (IP-6.4): neeche ki taraf kheencho to band.
// Har popup pehle se backdrop click par band hota hai (e.target === backdrop), is liye swipe ke
// aakhir mein wahi click chalaya jata hai — page ka apna close() (focus wapas, scroll lock, timers)
// waisa hi chalta hai. Document par ek listener, is liye bina refresh aaye pages par bhi kaam karta hai.
(function () {
  'use strict';
  var CARDS = '.modal-backdrop > .modal-card, .pairing-backdrop > .pairing-modal, .pairing-dl-backdrop > .pairing-dl-modal';
  var mq = window.matchMedia ? window.matchMedia('(max-width:640px)') : { matches: false };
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
    if (!mq.matches || e.touches.length !== 1) return;
    var card = e.target.closest && e.target.closest(CARDS);
    if (!card || card.parentElement.hidden) return;
    var t = e.touches[0];
    var inHandle = t.clientY - card.getBoundingClientRect().top < HANDLE_ZONE;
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
})();
