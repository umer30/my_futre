// Dashboard: "Mera account" tabs + branding ka live paper-header preview.
// JS na ho to saare panels ek ke neeche ek dikhte hain (har panel ka apna heading).
(function () {
  var box = document.querySelector('.dash-account');
  var list = box && box.querySelector('[role=tablist]');
  if (box && list) {
    var tabs = Array.prototype.slice.call(list.querySelectorAll('[role=tab]'));
    var panelOf = function (t) { return document.getElementById(t.getAttribute('aria-controls')); };
    var select = function (tab, focus) {
      tabs.forEach(function (t) {
        var on = t === tab;
        t.setAttribute('aria-selected', on ? 'true' : 'false');
        t.tabIndex = on ? 0 : -1;
        panelOf(t).hidden = !on;
      });
      if (focus) tab.focus();
    };
    var byName = function (name) {
      for (var i = 0; i < tabs.length; i++) if (tabs[i].getAttribute('aria-controls') === 'acc-' + name) return tabs[i];
      return null;
    };
    box.classList.add('is-tabbed');
    list.hidden = false;
    var start = byName((location.hash || '').replace('#acc-', '')) || byName(box.getAttribute('data-default-tab')) || tabs[0];
    select(start, false);

    tabs.forEach(function (t, i) {
      t.addEventListener('click', function () {
        select(t, false);
        if (history.replaceState) history.replaceState(null, '', '#' + t.getAttribute('aria-controls'));
      });
      t.addEventListener('keydown', function (e) {
        var n = { ArrowRight: i + 1, ArrowLeft: i - 1, Home: 0, End: tabs.length - 1 }[e.key];
        if (n === undefined) return;
        e.preventDefault();
        select(tabs[(n + tabs.length) % tabs.length], true);
      });
    });

    // Page ke andar "Branding set karo" / "Sab dekho" jaise links: sahi tab khol kar wahan le jao
    document.querySelectorAll('[data-acc-tab]').forEach(function (a) {
      a.addEventListener('click', function (e) {
        var t = byName(a.getAttribute('data-acc-tab'));
        if (!t) return;
        e.preventDefault();
        select(t, false);
        if (history.replaceState) history.replaceState(null, '', '#' + t.getAttribute('aria-controls'));
        box.scrollIntoView({ block: 'start' });
        var first = panelOf(t).querySelector('input:not([type=hidden]),button,a');
        if (first && a.getAttribute('data-acc-tab') === 'branding') first.focus({ preventScroll: true });
      });
    });
  }

  // Branding preview: likhte waqt paper header mein naam/shehar/phone/logo
  document.querySelectorAll('[data-preview]').forEach(function (input) {
    var key = input.getAttribute('data-preview');
    if (key === 'logo') {
      input.addEventListener('change', function () {
        var f = input.files && input.files[0];
        var slot = document.querySelector('.dash-brand-logo');
        if (!f || !slot || !/^image\//.test(f.type)) return;
        var img = document.createElement('img');
        img.alt = '';
        img.src = URL.createObjectURL(f);
        slot.textContent = '';
        slot.appendChild(img);
      });
      return;
    }
    var out = document.querySelector('[data-preview-out="' + key + '"]');
    if (!out) return;
    input.addEventListener('input', function () {
      var v = input.value.trim();
      out.textContent = v || out.getAttribute('data-empty') || '';
    });
  });
})();
