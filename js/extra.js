(function () {
  // Hero d'accueil : textes, fonds, pile de cartes et onglets synchronisés
  var hx = document.querySelector('.hx-box');
  if (hx) {
    var T = hx.querySelectorAll('.hx-t'), B = hx.querySelectorAll('.hx-bgi'), C = hx.querySelectorAll('.hx-card'),
        H = hx.querySelectorAll('.hx-chip'), N = hx.querySelectorAll('.hx-tab'), deck = hx.querySelector('.hx-deck');
    var n = T.length, cur = -1, timer, startAt = 0, DUR = 7000, remaining = DUR, touchX = null;
    var still = matchMedia('(prefers-reduced-motion:reduce)').matches;
    var toggle = function (list, i) { list.forEach(function (el, k) { el.classList.toggle('on', k === i); }); };
    var schedule = function () {
      clearTimeout(timer);
      if (still || hx.classList.contains('paused')) return;
      startAt = Date.now();
      timer = setTimeout(function () { show(cur + 1); }, remaining);
    };
    var show = function (i) {
      i = (i + n) % n;
      var prev = cur;
      cur = i;
      toggle(T, i); toggle(B, i); toggle(H, i);
      N.forEach(function (b, k) {
        b.classList.remove('on');
        b.classList.toggle('done', k < i);
      });
      void hx.offsetWidth;
      N[i].classList.add('on');
      C.forEach(function (c, k) {
        var pos = (k - i + n) % n;
        if (k === prev && prev !== i && pos !== 0) {
          c.classList.remove('out');
          void c.offsetWidth;
          c.classList.add('out');
          setTimeout(function () { c.classList.remove('out'); }, 900);
        }
        c.dataset.pos = pos;
      });
      remaining = DUR;
      schedule();
    };
    N.forEach(function (b, k) { b.addEventListener('click', function () { show(k); }); });
    hx.querySelector('.hx-prev').addEventListener('click', function () { show(cur - 1); });
    hx.querySelector('.hx-next').addEventListener('click', function () { show(cur + 1); });
    hx.addEventListener('mouseenter', function () {
      hx.classList.add('paused');
      clearTimeout(timer);
      remaining = Math.max(0, remaining - (Date.now() - startAt));
    });
    hx.addEventListener('mouseleave', function () {
      hx.classList.remove('paused');
      deck.style.removeProperty('--mx');
      deck.style.removeProperty('--my');
      schedule();
    });
    hx.addEventListener('pointermove', function (e) {
      if (e.pointerType !== 'mouse' || still) return;
      var r = deck.getBoundingClientRect();
      deck.style.setProperty('--mx', ((e.clientX - r.left) / r.width - 0.5).toFixed(3));
      deck.style.setProperty('--my', ((e.clientY - r.top) / r.height - 0.5).toFixed(3));
    });
    hx.addEventListener('touchstart', function (e) { touchX = e.touches[0].clientX; }, { passive: true });
    hx.addEventListener('touchend', function (e) {
      if (touchX === null) return;
      var dx = e.changedTouches[0].clientX - touchX;
      if (Math.abs(dx) > 50) show(cur + (dx < 0 ? 1 : -1));
      touchX = null;
    });
    show(0);
  }

  // Barres de progression
  var bars = document.querySelectorAll('.bar');
  if (bars.length && 'IntersectionObserver' in window) {
    var bo = new IntersectionObserver(function (es) {
      es.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('in'); bo.unobserve(e.target); } });
    }, { threshold: 0.4 });
    bars.forEach(function (b) { bo.observe(b); });
  } else {
    bars.forEach(function (b) { b.classList.add('in'); });
  }

  // Onglets (ambassades)
  document.querySelectorAll('[data-tabs]').forEach(function (wrap) {
    var btns = wrap.querySelectorAll('.tabs button'), panes = wrap.querySelectorAll('.tabp');
    btns.forEach(function (b, i) {
      b.addEventListener('click', function () {
        btns.forEach(function (x, k) { x.classList.toggle('on', k === i); });
        panes.forEach(function (x, k) { x.classList.toggle('on', k === i); });
      });
    });
  });

  // Filtres d'événements
  document.querySelectorAll('.filters').forEach(function (f) {
    f.querySelectorAll('button').forEach(function (b) {
      b.addEventListener('click', function () {
        f.querySelectorAll('button').forEach(function (x) { x.classList.toggle('on', x === b); });
        document.querySelectorAll('.ev[data-cat]').forEach(function (c) {
          c.classList.toggle('hide', b.dataset.f !== 'all' && c.dataset.cat !== b.dataset.f);
        });
      });
    });
  });
})();
