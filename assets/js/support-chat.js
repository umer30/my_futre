// Support chat panel (waqax #14 jaisa): gol button se page ke upar khulta hai, alag page nahi.
// Server: support-chat.php (open / send), naye jawab support-poll.php se (har 5 sec, sirf jab panel khula ho).
// Panel <main> ke bahar hai, is liye bina refresh page badalne par bhi khula rehta hai.
// Back / neeche kheenchna (phone) sheet.js sambhalta hai: backdrop click = band.
(function () {
  'use strict';
  var fab = document.querySelector('.floating-support[aria-controls="sc-backdrop"]');
  var back = document.getElementById('sc-backdrop');
  if (!fab || !back || !window.fetch || !window.FormData) return;
  var guest = back.getAttribute('data-guest') === '1';
  var $ = function (id) { return document.getElementById(id); };
  var list = $('sc-list'), msgs = $('sc-msgs'), form = $('sc-form'), input = $('sc-input'), send = $('sc-send');
  var errEl = $('sc-err'), note = $('sc-note'), loading = $('sc-loading');
  var chip = $('sc-chip'), chipName = $('sc-chip-name');
  var threadId = 0, lastId = 0, loaded = false, loadingNow = false, busy = false, timer = null, pending = null;
  var MAX = 2097152; // 2 MB, server wali had
  var phone = window.matchMedia('(max-width:640px)');
  var finePointer = window.matchMedia('(pointer:fine)');

  function isOpen() { return !back.hidden; }
  function down() { list.scrollTop = list.scrollHeight; }
  function setBadge(n) {
    var b = fab.querySelector('.fs-badge');
    if (n > 0) {
      if (!b) { b = document.createElement('span'); b.className = 'fs-badge'; fab.appendChild(b); }
      b.textContent = n;
    } else if (b) b.remove();
  }
  function showErr(t) { if (errEl) errEl.textContent = t || ''; }
  function addRows(rows) {
    var added = false;
    (rows || []).forEach(function (m) {
      if (m.id <= lastId || msgs.querySelector('[data-msg-id="' + m.id + '"]')) return;
      var tmp = document.createElement('div');
      tmp.innerHTML = m.html;
      if (tmp.firstChild) msgs.appendChild(tmp.firstChild);
      lastId = Math.max(lastId, m.id);
      added = true;
    });
    if (added) down();
  }
  function setNote(t, href) {
    if (!note) return;
    if (!t) { note.hidden = true; note.textContent = ''; return; }
    note.textContent = t + ' ';
    if (href) { var a = document.createElement('a'); a.href = href; a.textContent = 'Dekhein'; note.appendChild(a); }
    note.hidden = false;
  }

  function load() {
    if (guest || loadingNow) return;
    loadingNow = true;
    fetch('support-chat.php?action=open', { credentials: 'same-origin', cache: 'no-store' })
      .then(function (r) { return r.json().catch(function () { return null; }); })
      .then(function (d) {
        loadingNow = false;
        if (loading) loading.hidden = true;
        if (!d || d.error) { showErr(d && d.error ? d.error : 'Chat load nahi hui. Internet check karke dobara kholein.'); return; }
        loaded = true;
        threadId = d.thread ? d.thread.id : 0;
        msgs.textContent = ''; lastId = 0;
        addRows(d.messages);
        setBadge(d.unread || 0);
        setNote(d.unread > 0 ? 'Purani baaton mein ' + d.unread + ' naya jawab.' : '', d.unread > 0 ? 'support.php' : null);
        down();
      })
      .catch(function () { loadingNow = false; if (loading) loading.hidden = true; showErr('Chat load nahi hui. Internet check karke dobara kholein.'); });
  }

  function poll() {
    if (!isOpen() || !threadId || document.hidden || busy) return;
    fetch('support-poll.php?thread=' + threadId + '&after=' + lastId, { credentials: 'same-origin', cache: 'no-store' })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (d) {
        if (!d) return;
        addRows(d.messages);
        if (d.status === 'closed') {
          setNote('Ye baat-cheet support ne band kar di. Naya message nayi baat-cheet shuru karega.');
          threadId = 0;
        }
      })
      .catch(function () {});
  }

  function open() {
    if (isOpen()) return;
    back.hidden = false;
    fab.setAttribute('aria-expanded', 'true');
    if (phone.matches) document.body.style.overflow = 'hidden';
    if (!guest) {
      if (!loaded) load(); else { down(); poll(); }
      clearInterval(timer);
      timer = setInterval(poll, 5000);
    }
    var f = guest ? back.querySelector('.sc-guest .btn') : (finePointer.matches ? input : back.querySelector('.sc-close'));
    if (f) setTimeout(function () { f.focus({ preventScroll: true }); }, 30);
  }
  function close() {
    if (!isOpen()) return;
    back.hidden = true;
    fab.setAttribute('aria-expanded', 'false');
    document.body.style.overflow = '';
    clearInterval(timer); timer = null;
    fab.focus({ preventScroll: true }); // focus wapas kholne wale button par
  }

  fab.addEventListener('click', function (e) {
    if (e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return; // naya tab: asal support page
    e.preventDefault();
    open();
  });
  back.addEventListener('click', function (e) {
    if (e.target === back || (e.target.closest && e.target.closest('[data-sc-close]'))) close();
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && isOpen()) { e.preventDefault(); close(); return; }
    if (e.key === 'Tab' && isOpen()) { // focus panel ke andar hi ghoome
      var f = Array.prototype.filter.call(back.querySelectorAll('a[href], button:not([disabled]), textarea, input:not([type=hidden]):not([hidden])'), function (el) { return el.offsetParent !== null; });
      if (!f.length) return;
      var first = f[0], last = f[f.length - 1];
      if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
      else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
    }
  });
  document.addEventListener('visibilitychange', function () { if (!document.hidden) poll(); });

  if (guest || !form) return;

  // Textarea khud lambi ho (max ~5 lines, phir andar scroll)
  function grow() { input.style.height = 'auto'; input.style.height = Math.min(input.scrollHeight + 2, 120) + 'px'; }
  input.addEventListener('input', function () { grow(); showErr(''); });
  input.addEventListener('keydown', function (e) {
    // Computer par Enter = bhejo, Shift+Enter = nayi line. Phone par Enter nayi line hi rahe.
    if (e.key === 'Enter' && !e.shiftKey && !e.isComposing && finePointer.matches) { e.preventDefault(); form.requestSubmit ? form.requestSubmit() : form.dispatchEvent(new Event('submit', { cancelable: true })); }
  });

  function pick(file) {
    if (!file) return;
    if (!/^image\/(jpeg|png|webp|gif)$/.test(file.type) && !/\.(jpe?g|png|webp|gif)$/i.test(file.name || '')) { showErr('Sirf JPG, PNG, WebP ya GIF image bhej sakte hain.'); return; }
    if (file.size > MAX) { showErr('Image bohat bari hai (max 2 MB).'); return; }
    pending = file;
    chipName.textContent = (file.name || 'camera.jpg') + ' (' + Math.max(1, Math.round(file.size / 1024)) + ' KB)';
    chip.hidden = false;
    showErr('');
  }
  function clearPick() { pending = null; chip.hidden = true; chipName.textContent = ''; $('sc-file').value = ''; $('sc-cam').value = ''; }
  $('sc-attach').addEventListener('click', function () { $('sc-file').click(); });
  $('sc-camera').addEventListener('click', function () { $('sc-cam').click(); });
  $('sc-file').addEventListener('change', function () { pick(this.files && this.files[0]); });
  $('sc-cam').addEventListener('change', function () { pick(this.files && this.files[0]); });
  $('sc-chip-x').addEventListener('click', function () { clearPick(); input.focus(); });

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (busy) return;
    var body = input.value.trim();
    if (!body && !pending) { showErr('Message likhein ya screenshot lagayein.'); input.focus(); return; }
    var fd = new FormData();
    fd.append('csrf', form.querySelector('input[name=csrf]').value);
    fd.append('action', 'send');
    fd.append('thread', threadId);
    fd.append('after', lastId);
    fd.append('body', body);
    if (pending) fd.append('image', pending, pending.name || 'camera.jpg');
    busy = true; send.disabled = true; showErr('');
    fetch('support-chat.php', { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { return r.json().catch(function () { return { error: 'Message nahi gaya. Dobara koshish karein.' }; }); })
      .then(function (d) {
        busy = false; send.disabled = false;
        if (!d || !d.ok) { showErr(d && d.error ? d.error : 'Message nahi gaya. Dobara koshish karein.'); return; }
        if (d.reset) { msgs.textContent = ''; lastId = 0; setNote(''); }
        threadId = d.thread.id;
        addRows(d.messages);
        input.value = ''; grow(); clearPick();
        if (finePointer.matches) input.focus();
      })
      .catch(function () { busy = false; send.disabled = false; showErr('Internet nahi mila. Message nahi gaya, dobara bhejein.'); });
  });
})();
