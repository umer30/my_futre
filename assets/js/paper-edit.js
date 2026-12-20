// Paper edit mode (paper-edit.php): kisi sawal par tap → popup (phone par bottom sheet, sheet.js) →
// doosra sawal chuno / random badlo / text edit / hatao. Har action server (paper-edit.php POST) par
// check hota hai; jawab mein naya paper HTML aata hai jo purane paper ki jagah lagta hai.
(function () {
  'use strict';
  var root = document.getElementById('pe-root');
  if (!root) return;
  var sheet = document.getElementById('pe-sheet');
  var msg = document.getElementById('pe-msg');
  var toast = document.getElementById('pe-toast');
  var chapters = [];
  try { chapters = JSON.parse(document.getElementById('pe-chapters').textContent) || []; } catch (e) {}
  var cur = null; // { qid, row, no, info }
  var busy = false;
  var lastFocus = null;
  var toastTimer = 0;

  function csrf() { var i = document.querySelector('#pe-csrf input[name="csrf"]'); return i ? i.value : ''; }

  function post(data) {
    var fd = new FormData();
    fd.append('csrf', csrf());
    fd.append('code', root.getAttribute('data-code'));
    fd.append('medium', root.getAttribute('data-medium'));
    if (root.getAttribute('data-answer-key') === '1') fd.append('answer_key', '1');
    Object.keys(data).forEach(function (k) { fd.append(k, data[k]); });
    return fetch('paper-edit.php', { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
      .then(function (r) {
        return r.json().catch(function () { return { ok: false, error: 'Server ka jawab samajh nahi aaya. Page refresh karo.' }; });
      })
      .catch(function () { return { ok: false, error: 'Internet nahi mila. Connection check karke dobara try karo.' }; });
  }

  function say(t, isErr, proUrl) {
    msg.textContent = t || '';
    msg.classList.toggle('err', !!isErr);
    // Free had poori: saath Go Pro link (server pro_url bhejta hai)
    if (proUrl) {
      var a = document.createElement('a');
      a.className = 'btn small'; a.href = proUrl; a.textContent = 'Go Pro';
      msg.appendChild(document.createTextNode(' ')); msg.appendChild(a);
    }
  }
  function setUsed(r) {
    var u = document.getElementById('pe-used');
    if (u && r && typeof r.used === 'number') u.textContent = r.used;
  }
  function showToast(t) {
    toast.textContent = t; toast.hidden = false;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { toast.hidden = true; }, 2600);
  }

  // Sawal rows: screen par focus + Enter/Space se bhi khulein (print par koi asar nahi).
  function prepRows() {
    root.querySelectorAll('.board-paper [data-qid]').forEach(function (row) {
      if (row.hasAttribute('tabindex')) return;
      row.setAttribute('tabindex', '0');
      row.setAttribute('role', 'button');
      row.setAttribute('aria-label', 'Sawal ' + qNumber(row) + ' edit karo');
    });
  }
  function qNumber(row) {
    var all = Array.prototype.slice.call(root.querySelectorAll('.board-paper [data-qid]'));
    return all.indexOf(row) + 1;
  }
  function rowText(row) {
    var en = row.querySelector('.bp-en, .bp-subj-en');
    var ur = row.querySelector('.urdu');
    var t = (en && en.textContent.trim()) || (ur && ur.textContent.trim()) || '';
    return t.replace(/^\(\d+(\.\d+)?\)\s*/, '');
  }

  function view(name) {
    sheet.querySelectorAll('.pe-view').forEach(function (v) { v.hidden = v.getAttribute('data-view') !== name; });
    say('');
    var first = sheet.querySelector('.pe-view[data-view="' + name + '"] select, .pe-view[data-view="' + name + '"] textarea, .pe-view[data-view="' + name + '"] .pe-act');
    if (first) first.focus();
  }

  function open(row) {
    if (busy) return;
    lastFocus = row;
    root.querySelectorAll('.pe-selected').forEach(function (r) { r.classList.remove('pe-selected'); });
    row.classList.add('pe-selected');
    cur = { qid: row.getAttribute('data-qid'), row: row, no: qNumber(row), info: null };
    document.getElementById('pe-title').textContent = 'Sawal ' + cur.no;
    document.getElementById('pe-preview').textContent = rowText(row);
    sheet.hidden = false;
    document.body.style.overflow = 'hidden';
    view('menu');
    sheet.querySelectorAll('.pe-act').forEach(function (b) { b.disabled = true; });
    post({ action: 'get', qid: cur.qid }).then(function (r) {
      if (!cur) return;
      sheet.querySelectorAll('.pe-act').forEach(function (b) { b.disabled = false; });
      if (!r.ok) { say(r.error, true); return; }
      cur.info = r;
      var del = sheet.querySelector('[data-pe-do="delete"]');
      del.disabled = !r.can_delete;
      var typeName = { mcq: 'MCQ', short: 'Short', long: 'Long' }[r.type] || 'Sawal';
      document.getElementById('pe-title').textContent = 'Sawal ' + cur.no + ' · ' + typeName + (r.edited ? ' · text badla hua' : '');
    });
  }

  function close() {
    if (sheet.hidden) return;
    sheet.hidden = true;
    document.body.style.overflow = '';
    root.querySelectorAll('.pe-selected').forEach(function (r) { r.classList.remove('pe-selected'); });
    cur = null;
    if (lastFocus && lastFocus.isConnected) lastFocus.focus();
  }

  function fillChapters() {
    var sel = document.getElementById('pe-chapter');
    sel.innerHTML = '';
    chapters.forEach(function (c) {
      var o = document.createElement('option');
      o.value = c.id;
      o.textContent = 'Chapter ' + c.n + ': ' + c.t + (c.open ? '' : ' (Pro — locked)');
      o.disabled = !c.open;
      if (cur && cur.info && c.id === cur.info.chapter_id) o.selected = true;
      sel.appendChild(o);
    });
    if (sel.selectedOptions.length && sel.selectedOptions[0].disabled) {
      var firstOpen = chapters.filter(function (c) { return c.open; })[0];
      if (firstOpen) sel.value = firstOpen.id;
    }
  }

  function loadList() {
    var list = document.getElementById('pe-list');
    var chId = document.getElementById('pe-chapter').value;
    list.innerHTML = '<p class="pe-loading">Sawal aa rahe hain…</p>';
    post({ action: 'list', qid: cur.qid, chapter_id: chId }).then(function (r) {
      list.innerHTML = '';
      if (!r.ok) { say(r.error, true); return; }
      if (!r.items.length) {
        var p = document.createElement('p'); p.className = 'pe-loading';
        p.textContent = 'Is chapter mein is qisam ka koi aur sawal nahi. Doosra chapter chuno.';
        list.appendChild(p); return;
      }
      r.items.forEach(function (it) {
        var b = document.createElement('button');
        b.type = 'button'; b.className = 'pe-item'; b.setAttribute('role', 'listitem');
        b.setAttribute('data-new-id', it.id);
        if (it.en) { var en = document.createElement('span'); en.textContent = it.en; b.appendChild(en); }
        if (it.ur) { var ur = document.createElement('span'); ur.className = 'urdu'; ur.dir = 'rtl'; ur.textContent = it.ur; b.appendChild(ur); }
        var m = document.createElement('small'); m.textContent = it.marks + (it.marks === 1 ? ' mark' : ' marks'); b.appendChild(m);
        list.appendChild(b);
      });
    });
  }

  function apply(r) {
    var old = root.querySelector('.board-paper');
    var holder = document.createElement('div');
    holder.innerHTML = r.html;
    var fresh = holder.querySelector('.board-paper');
    if (!old || !fresh) { location.reload(); return; }
    // paper-fit.js ne purane paper ko .paper-fit mein lapeta hai: wrapper + bar hata kar naya lagao.
    var wrap = old.closest('.paper-fit');
    var anchor = wrap || old;
    var bar = wrap && wrap.previousElementSibling && wrap.previousElementSibling.classList.contains('paper-fit-bar') ? wrap.previousElementSibling : null;
    anchor.parentNode.insertBefore(fresh, anchor);
    anchor.remove();
    if (bar) bar.remove();
    document.dispatchEvent(new CustomEvent('ts:paper'));
    document.getElementById('pe-count').textContent = r.count;
    document.getElementById('pe-marks').textContent = r.marks;
    document.getElementById('pe-reset').hidden = !r.edited;
    setUsed(r);
    prepRows();
  }

  function act(action, extra) {
    if (busy || !cur && action !== 'reset') return;
    busy = true;
    var data = extra || {};
    data.action = action;
    if (cur) data.qid = cur.qid;
    var no = cur ? cur.no : 0;
    say('Ho raha hai…');
    sheet.classList.add('pe-busy');
    post(data).then(function (r) {
      busy = false;
      sheet.classList.remove('pe-busy');
      if (!r.ok) { if (sheet.hidden) showToast(r.error); else say(r.error, true, r.pro_url); return; }
      close();
      apply(r);
      showToast(r.msg);
      // Badla hua sawal nazar mein rahe (delete par agla).
      var rows = root.querySelectorAll('.board-paper [data-qid]');
      var target = rows[Math.min(Math.max(no - 1, 0), rows.length - 1)];
      if (target && action !== 'reset') {
        target.classList.add('pe-flash');
        setTimeout(function () { target.classList.remove('pe-flash'); }, 1600);
        lastFocus = target;
        target.focus({ preventScroll: true });
      }
    });
  }

  prepRows();

  root.addEventListener('click', function (e) {
    var row = e.target.closest && e.target.closest('.board-paper [data-qid]');
    if (row && root.contains(row)) open(row);
  });
  root.addEventListener('keydown', function (e) {
    if (e.key !== 'Enter' && e.key !== ' ') return;
    var row = e.target.closest && e.target.closest('.board-paper [data-qid]');
    if (row && e.target === row) { e.preventDefault(); open(row); }
  });

  sheet.addEventListener('click', function (e) {
    if (e.target === sheet) { close(); return; } // backdrop (sheet.js Back/swipe bhi yahi chalata hai)
    var t = e.target.closest('button');
    if (!t || t.disabled) return;
    if (t.hasAttribute('data-pe-close')) { close(); return; }
    var go = t.getAttribute('data-pe-go');
    if (go) {
      view(go);
      if (go === 'pick') { fillChapters(); loadList(); }
      if (go === 'text' && cur && cur.info) {
        document.getElementById('pe-en').value = cur.info.en;
        document.getElementById('pe-ur').value = cur.info.ur;
      }
      return;
    }
    var d = t.getAttribute('data-pe-do');
    if (d === 'random') act('random', { chapter_id: cur && cur.info ? cur.info.chapter_id : '' });
    else if (d === 'delete') { if (window.confirm('Ye sawal paper se hata dein?')) act('delete'); }
    else if (d === 'text') act('text', { en: document.getElementById('pe-en').value, ur: document.getElementById('pe-ur').value });
    if (t.classList.contains('pe-item')) act('replace', { new_id: t.getAttribute('data-new-id') });
  });
  document.getElementById('pe-chapter').addEventListener('change', loadList);
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !sheet.hidden) close(); });

  var reset = document.getElementById('pe-reset');
  if (reset) reset.addEventListener('click', function () {
    if (window.confirm('Saare edits hata kar asal paper wapas laayein?')) { cur = null; act('reset'); }
  });
})();
