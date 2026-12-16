/* Colour / Black & white choice yaad rakho + "Making the PDF" progress.
 * Asal PDF browser print se banta hai — progress sirf chhoti si tayyari hai,
 * lambi fake generation nahi. Cancel dabao to print nahi khulta. */
(function () {
  var KEY = 'ts-print-mode';

  function lastMode() {
    try {
      var v = localStorage.getItem(KEY);
      return v === 'bw' || v === 'colour' ? v : null;
    } catch (e) { return null; }
  }
  function remember(mode) {
    try { localStorage.setItem(KEY, mode); } catch (e) {}
  }

  /* Modal ke option cards par selected (blue border) + "Last used" badge lagao. */
  function markOptions(container) {
    if (!container) return;
    var last = lastMode();
    container.querySelectorAll('[data-print-mode]').forEach(function (btn) {
      var isLast = btn.getAttribute('data-print-mode') === last;
      btn.classList.toggle('selected', isLast);
      var badge = btn.querySelector('.dl-last-badge');
      if (isLast && !badge) {
        badge = document.createElement('span');
        badge.className = 'dl-last-badge';
        badge.textContent = 'Last used';
        btn.appendChild(badge);
      } else if (!isLast && badge) {
        badge.remove();
      }
    });
  }

  /* "Making the PDF" modal: steps + % animate, phir onDone(). Cancel = ruk jao. */
  function making(onDone) {
    var steps = [
      'Paper tayyar kar rahe hain',
      'Layout set ho raha hai',
      'Print window khul rahi hai'
    ];
    var backdrop = document.createElement('div');
    backdrop.className = 'making-backdrop no-print';
    backdrop.innerHTML =
      '<div class="making-modal" role="dialog" aria-modal="true" aria-label="PDF ban raha hai">' +
        '<div class="making-spinner" aria-hidden="true"></div>' +
        '<h2>Making the PDF</h2>' +
        '<p class="making-step"></p>' +
        '<div class="making-bar"><i></i></div>' +
        '<div class="making-pct">0%</div>' +
        '<button type="button" class="btn ghost making-cancel">Cancel</button>' +
      '</div>';
    document.body.appendChild(backdrop);
    var stepEl = backdrop.querySelector('.making-step');
    var barEl = backdrop.querySelector('.making-bar i');
    var pctEl = backdrop.querySelector('.making-pct');
    var cancelBtn = backdrop.querySelector('.making-cancel');
    cancelBtn.focus();

    var totalMs = 1100, start = Date.now(), timer = null, done = false;
    function cleanup() {
      if (timer) clearInterval(timer);
      backdrop.remove();
    }
    cancelBtn.addEventListener('click', function () {
      if (done) return;
      done = true;
      cleanup(); // Cancel: print nahi khulega.
    });
    timer = setInterval(function () {
      var pct = Math.min(100, Math.round((Date.now() - start) / totalMs * 100));
      barEl.style.width = pct + '%';
      pctEl.textContent = pct + '%';
      stepEl.textContent = steps[Math.min(steps.length - 1, Math.floor(pct / 100 * steps.length))];
      if (pct >= 100 && !done) {
        done = true;
        cleanup();
        onDone();
      }
    }, 40);
  }

  window.TSPrint = { lastMode: lastMode, remember: remember, markOptions: markOptions, making: making };
})();
