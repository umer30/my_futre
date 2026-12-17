// Board paper ko A4 width (210mm) par rakh kar screen ki chaurai mein scale karta hai,
// taake mobile par bhi paper bilkul print jaisa dikhe. Print par zoom CSS se 1 ho jata hai.
(function () {
  var papers = document.querySelectorAll('.board-paper');
  // shortcut: CSS zoom nahi (Firefox < 126) to purana fluid/reflow paper hi rehta hai.
  if (!papers.length || !('zoom' in document.documentElement.style)) return;
  papers.forEach(function (paper) {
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
    window.addEventListener('resize', fit);
    fit();
  });
})();
