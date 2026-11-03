(function () {
  var nav = document.querySelector('.nav');
  var burger = document.querySelector('.burger');
  if (burger) {
    burger.addEventListener('click', function () {
      var open = nav.classList.toggle('open');
      burger.setAttribute('aria-expanded', open);
    });
    nav.querySelectorAll('.menu a').forEach(function (a) {
      a.addEventListener('click', function () { nav.classList.remove('open'); });
    });
  }

  var items = document.querySelectorAll('.rv');
  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (es) {
      es.forEach(function (e) {
        if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); }
      });
    }, { threshold: 0.12 });
    items.forEach(function (el) { io.observe(el); });
  } else {
    items.forEach(function (el) { el.classList.add('in'); });
  }

  // Formulaires : ouvre le client mail avec le message pré-rempli
  document.querySelectorAll('form[data-mailto]').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      var d = new FormData(f);
      var body = [];
      d.forEach(function (v, k) { if (k !== 'sujet' && v) body.push(k + ' : ' + v); });
      location.href = 'mailto:' + f.dataset.mailto +
        '?subject=' + encodeURIComponent(d.get('sujet') || 'Message depuis le site ICN') +
        '&body=' + encodeURIComponent(body.join('\n'));
    });
  });

  // Miniatures YouTube de secours si l'image n'est pas disponible
  document.querySelectorAll('img[data-fb]').forEach(function (img) {
    img.addEventListener('error', function () {
      if (img.src !== img.dataset.fb) img.src = img.dataset.fb;
    }, { once: true });
  });
})();
