(function () {
  var still = matchMedia('(prefers-reduced-motion:reduce)').matches;
  var root = document.documentElement;
  root.classList.add('anim');

  // Décalage en cascade pour les enfants des grilles
  document.querySelectorAll('.grid, .events, .gal, .vids, .faq, .bars, .info').forEach(function (g) {
    Array.prototype.forEach.call(g.children, function (el, i) {
      el.classList.add('rv');
      el.style.setProperty('--d', Math.min(i % 8, 6) * 0.08 + 's');
    });
  });
  document.querySelectorAll('.gal > div, .events > *').forEach(function (el) { el.classList.add('zoom'); });

  // Images en rideau
  document.querySelectorAll('main .media').forEach(function (m) {
    if (m.closest('.hx')) return;
    m.classList.add('wipe');
  });

  // Titres découpés en mots
  document.querySelectorAll('main h2, .subbox h1').forEach(function (h) {
    if (h.closest('.hx, .tabp') || h.children.length) return;
    var words = h.textContent.trim().split(/\s+/);
    h.innerHTML = words.map(function (w, i) {
      return '<span class="w" style="--i:' + i + '"><span>' + w + '</span></span>';
    }).join(' ');
    h.classList.add('words');
    if (h.closest('.subbox')) h.style.setProperty('--d', '.15s');
  });

  document.querySelectorAll('main .badge').forEach(function (b) {
    if (!b.closest('.subbox')) b.classList.add('pop');
  });

  // Observateur unique
  var targets = document.querySelectorAll('.rv, .wipe, .words, .badge.pop');
  var reveal = function (el) {
    el.classList.add('in');
    if (el.classList.contains('wipe')) setTimeout(function () { el.classList.add('settled'); }, 1700);
  };
  if ('IntersectionObserver' in window && !still) {
    var io = new IntersectionObserver(function (es) {
      es.forEach(function (e) { if (e.isIntersecting) { reveal(e.target); io.unobserve(e.target); } });
    }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
    targets.forEach(function (el) { io.observe(el); });
  } else {
    targets.forEach(reveal);
  }

  // Compteur pour les grands chiffres
  document.querySelectorAll('.big').forEach(function (b) {
    var node = b.firstChild, end = parseInt(node && node.textContent, 10);
    if (!end || still) return;
    node.textContent = '0';
    var co = new IntersectionObserver(function (es) {
      if (!es[0].isIntersecting) return;
      co.disconnect();
      var t0 = performance.now();
      (function step(t) {
        var k = Math.min(1, (t - t0) / 1400);
        node.textContent = Math.round(end * (1 - Math.pow(1 - k, 3)));
        if (k < 1) requestAnimationFrame(step);
      })(t0);
    }, { threshold: 0.5 });
    co.observe(b);
  });

  // Barre de lecture, nav au défilement, parallaxe douce des images
  var bar = document.createElement('div');
  bar.className = 'progress';
  document.body.appendChild(bar);
  var nav = document.querySelector('.nav');
  var lastY = window.scrollY, ticking = false;
  var para = still ? [] : Array.prototype.slice.call(document.querySelectorAll('.wipe'));
  var onScroll = function () {
    var y = window.scrollY, max = root.scrollHeight - innerHeight;
    bar.style.setProperty('--p', max > 0 ? (y / max).toFixed(4) : 0);
    nav.classList.toggle('scrolled', y > 30);
    var down = y > lastY + 4, up = y < lastY - 4;
    if (down && y > 500 && !nav.classList.contains('open')) nav.classList.add('hide');
    else if (up || y < 500) nav.classList.remove('hide');
    lastY = y;
    para.forEach(function (m) {
      var r = m.getBoundingClientRect();
      if (r.bottom < 0 || r.top > innerHeight) return;
      var c = (r.top + r.height / 2 - innerHeight / 2) / innerHeight;
      m.style.setProperty('--py', (c * -24).toFixed(1) + 'px');
    });
    ticking = false;
  };
  window.addEventListener('scroll', function () {
    if (!ticking) { requestAnimationFrame(onScroll); ticking = true; }
  }, { passive: true });
  onScroll();
})();
