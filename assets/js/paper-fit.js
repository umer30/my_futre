// Board paper ko A4 width (210mm) par rakh kar screen ki chaurai mein scale karta hai,
// taake mobile par bhi paper bilkul print jaisa dikhe. Print par zoom CSS se 1 ho jata hai.
(function () {
  // shortcut: CSS zoom nahi (Firefox < 126) to purana fluid/reflow paper hi rehta hai.
  if (!('zoom' in document.documentElement.style)) return;
  function init() {
  // nav.js page badalne par dobara chalata hai; jo paper pehle se fit ho chuka, usay chhor do.
  document.querySelectorAll('.board-paper:not(.bp-fit)').forEach(function (paper) {
    var bar = document.createElement('div');
    bar.className = 'paper-fit-bar no-print';
    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'btn small ghost';
    bar.appendChild(btn);
    var wrap = document.createElement('div');
    wrap.className = 'paper-fit';
    paper.parentNode.insertBefore(bar, paper);
    paper.parentNode.insertBefore(wrap, paper);
    wrap.appendChild(paper);
    paper.classList.add('bp-fit');
    var full = false;
    function fit() {
      paper.style.zoom = '';
      var z = Math.min(1, wrap.clientWidth / paper.offsetWidth);
      if (z > 0.85) full = false; // desktop par fark na hone ke barabar, button ki zaroorat nahi
      bar.hidden = z > 0.85;
      paper.style.zoom = full ? '' : String(z);
      btn.textContent = full ? 'Screen par fit karo' : 'Poora size (100%)';
      btn.setAttribute('aria-pressed', full ? 'true' : 'false');
    }
    btn.addEventListener('click', function () { full = !full; fit(); });
    window.addEventListener('resize', function () { if (paper.isConnected) fit(); });
    fit();
  });
  }
  init();
  document.addEventListener('ts:page', init);
})();
