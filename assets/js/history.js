// Paper Save + History popup (waqax #18). Saved tests sirf isi browser mein (localStorage), aakhri 5.
// Save button: includes/paper.php paper_save_button() — data-save-paper = {k,u,t,s,c,cl,m,md}.
// Popup: includes/footer.php #hist-pop; kholne wala link: [data-history-open] (account menu / More).
(function () {
  var pop = document.getElementById('hist-pop');
  if (!pop) return;
  var KEY = 'ps_saved_v1_' + (pop.getAttribute('data-uid') || '0'); // har account ki alag list
  var MAX = 5;
  var base = pop.getAttribute('data-base') || '';
  var guest = (pop.getAttribute('data-uid') || '0') === '0';
  var list = document.getElementById('hist-list');
  var foot = document.getElementById('hist-foot');
  var toastEl = document.getElementById('hist-toast');
  var CLS = { 1: ['cc-blue', '9'], 2: ['cc-purple', '10'], 3: ['cc-teal', '11'], 4: ['cc-orange', '12'] };
  var opener = null, toastTimer = 0;

  function load() {
    try {
      var a = JSON.parse(localStorage.getItem(KEY) || '[]');
      return Array.isArray(a) ? a.filter(function (x) { return x && typeof x.k === 'string' && typeof x.u === 'string'; }) : [];
    } catch (e) { return []; }
  }
  function store(a) {
    try { localStorage.setItem(KEY, JSON.stringify(a.slice(0, MAX))); return true; } catch (e) { return false; }
  }
  function info(btn) {
    try { var d = JSON.parse(btn.getAttribute('data-save-paper')); return d && d.k && d.u ? d : null; } catch (e) { return null; }
  }
  // Sirf apni site ke paper links (localStorage mein koi javascript: wagera na chale)
  function safeUrl(u) { return /^(ready-test|paper-edit|past-paper-view)\.php\?[^\s<>"']*$/.test(u) ? base + u : null; }
  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text != null) n.textContent = text;
    return n;
  }
  function when(ts) {
    var d = new Date(ts);
    if (isNaN(d)) return '';
    var m = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'][d.getMonth()];
    return d.getDate() + ' ' + m + ', ' + ('0' + d.getHours()).slice(-2) + ':' + ('0' + d.getMinutes()).slice(-2);
  }
  var MEDIUM = { dual: 'Dual', english: 'English', urdu: 'Urdu' };

  // Page ke Save buttons: saved ho to "Saved" (dobara dabao = history se hatao)
  function sync() {
    var keys = load().map(function (x) { return x.k; });
    var any = false;
    document.querySelectorAll('[data-save-paper]').forEach(function (b) {
      var d = info(b), on = !!d && keys.indexOf(d.k) > -1;
      any = any || on;
      b.classList.toggle('is-saved', on);
      b.setAttribute('aria-pressed', on ? 'true' : 'false');
      var i = b.querySelector('.sp-ico'), t = b.querySelector('.sp-txt');
      if (i) i.textContent = on ? '\u2605' : '\u2606';
      if (t) t.textContent = on ? 'Saved' : 'Save';
    });
    var pb = document.querySelector('#paperbar [data-pb="save"]');
    if (pb) { pb.classList.toggle('is-saved', any); var s = pb.querySelector('span'); if (s) s.textContent = any ? 'Saved' : 'Save'; }
  }

  function toast(msg, withLink) {
    if (!toastEl) return;
    toastEl.textContent = msg;
    if (withLink) {
      var b = el('button', 'hist-toast-link', 'History dekho');
      b.type = 'button';
      b.setAttribute('data-history-open', '');
      toastEl.appendChild(document.createTextNode(' '));
      toastEl.appendChild(b);
    }
    toastEl.hidden = false;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { toastEl.hidden = true; }, 3200);
  }

  function render() {
    var items = load();
    list.textContent = '';
    if (!items.length) {
      var e = el('div', 'hist-empty');
      e.appendChild(el('b', null, 'Abhi koi saved test nahi'));
      e.appendChild(el('p', null, 'Koi bhi paper kholo (ready test, apna test, MCQ bank ya past paper) aur "Save" dabao — yahan mil jayega.'));
      list.appendChild(e);
    } else {
      // Class-wise cards (Class 9 · 3 saved), class ke andar naya pehle
      var groups = {}, order = [];
      items.forEach(function (x) {
        var c = parseInt(x.c, 10) || 0;
        if (!groups[c]) { groups[c] = []; order.push(c); }
        groups[c].push(x);
      });
      order.sort(function (a, b) { return a - b; });
      order.forEach(function (c) {
        var st = CLS[c] || ['cc-blue', '?'];
        var sec = el('section', 'hist-class ' + st[0]);
        var head = el('div', 'hist-class-head');
        head.appendChild(el('span', 'class-tile', st[1]));
        var ht = el('span', 'hist-class-text');
        ht.appendChild(el('b', null, groups[c][0].cl || ('Class ' + st[1])));
        ht.appendChild(el('small', null, groups[c].length + ' saved'));
        head.appendChild(ht);
        sec.appendChild(head);
        var ul = el('ul', 'hist-items');
        groups[c].forEach(function (x) {
          var li = el('li', 'hist-item');
          var href = safeUrl(x.u);
          var a = el(href ? 'a' : 'span', 'hist-open');
          if (href) a.href = href;
          a.appendChild(el('b', null, (x.s ? x.s + ' \u2014 ' : '') + (x.t || 'Test paper')));
          var meta = [];
          if (x.m) meta.push(x.m + ' marks');
          if (MEDIUM[x.md]) meta.push(MEDIUM[x.md]);
          if (x.at) meta.push(when(x.at));
          a.appendChild(el('small', null, meta.join(' \u00b7 ')));
          li.appendChild(a);
          var del = el('button', 'hist-del', '\u00d7');
          del.type = 'button';
          del.setAttribute('data-hist-del', x.k);
          del.setAttribute('aria-label', 'History se hatao: ' + (x.t || 'test'));
          li.appendChild(del);
          ul.appendChild(li);
        });
        sec.appendChild(ul);
        list.appendChild(sec);
      });
    }
    foot.textContent = items.length + ' / ' + MAX + ' saved \u00b7 naya save karne par sab se purana khud hat jata hai.'
      + (guest ? ' Bina login "apna test" / MCQ paper sirf isi session tak khulta hai — login karke save karo.' : '');
  }

  function open(from) {
    opener = from || null;
    var nav = document.getElementById('site-nav');
    if (nav && nav.classList.contains('open')) {
      nav.classList.remove('open');
      var t = document.querySelector('.nav-toggle'); if (t) t.setAttribute('aria-expanded', 'false');
    }
    document.querySelectorAll('.nav-more.open').forEach(function (m) {
      m.classList.remove('open');
      var b = m.querySelector('button'); if (b) b.setAttribute('aria-expanded', 'false');
    });
    render();
    pop.hidden = false;
    document.body.style.overflow = 'hidden';
    setTimeout(function () {
      var f = pop.querySelector('.hist-open[href]') || pop.querySelector('[data-hist-close]');
      if (f) f.focus({ preventScroll: true });
    }, 30);
  }
  function close() {
    if (pop.hidden) return;
    pop.hidden = true;
    document.body.style.overflow = '';
    if (opener && opener.isConnected && opener.offsetParent !== null) opener.focus({ preventScroll: true });
    opener = null;
  }

  document.addEventListener('click', function (e) {
    var t = e.target;
    if (!t.closest) return;
    var o = t.closest('[data-history-open]');
    if (o) { e.preventDefault(); if (toastEl) toastEl.hidden = true; open(o); return; }
    var sb = t.closest('[data-save-paper]');
    if (sb) {
      var d = info(sb);
      if (!d) return;
      var items = load(), at = -1;
      items.forEach(function (x, i) { if (x.k === d.k) at = i; });
      if (at > -1) {
        items.splice(at, 1);
        if (store(items)) toast('History se hata diya');
      } else {
        var dropped = items.length >= MAX;
        d.at = Date.now();
        items.unshift(d);
        if (store(items)) toast(dropped ? 'Save ho gaya (sab se purana hat gaya)' : 'Save ho gaya', true);
        else toast('Save nahi hua: is browser mein storage band hai (private mode?)');
      }
      sync();
      return;
    }
    var del = t.closest('[data-hist-del]');
    if (del && pop.contains(del)) {
      var k = del.getAttribute('data-hist-del');
      store(load().filter(function (x) { return x.k !== k; }));
      render(); sync();
      var f = pop.querySelector('.hist-del') || pop.querySelector('[data-hist-close]');
      if (f) f.focus({ preventScroll: true });
      return;
    }
    if (!pop.hidden && (t === pop || t.closest('[data-hist-close]'))) close();
  });
  document.addEventListener('keydown', function (e) {
    if (pop.hidden) return;
    if (e.key === 'Escape') { e.preventDefault(); close(); return; }
    if (e.key === 'Tab') { // focus popup ke andar
      var f = Array.prototype.filter.call(pop.querySelectorAll('a[href],button'), function (n) { return n.offsetParent !== null; });
      if (!f.length) return;
      var first = f[0], last = f[f.length - 1];
      if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
      else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
    }
  });
  // Saved test khola: nav.js naya page laata hai (popup wali history entry khud replace); page aane par band.
  document.addEventListener('ts:page', function () {
    if (!pop.hidden) { pop.hidden = true; document.body.style.overflow = ''; opener = null; }
    sync();
  });
  // Doosre tab mein save/hatao kiya ho
  window.addEventListener('storage', function (e) { if (e.key === KEY) { sync(); if (!pop.hidden) render(); } });
  window.addEventListener('pageshow', function (e) { if (e.persisted) sync(); });
  sync();
})();
