(function () {
  var csrf = document.body.dataset.csrf;
  var side = document.querySelector('.side');
  var mt = document.querySelector('.menu-t');
  if (mt) mt.addEventListener('click', function () { side.classList.toggle('open'); });
  var scrim = document.querySelector('.scrim');
  if (scrim) scrim.addEventListener('click', function () { side.classList.remove('open'); });

  // Raccourcis vers les blocs de la page
  var jump = document.querySelector('.jump');
  if (jump) {
    document.querySelectorAll('.root > fieldset.obj, .root > .rep').forEach(function (blk, i) {
      var t = blk.querySelector(':scope > legend, :scope > .rephead .lab');
      if (!t) return;
      blk.id = 'bloc-' + i;
      var a = document.createElement('a');
      a.href = '#bloc-' + i;
      a.textContent = t.textContent;
      jump.appendChild(a);
    });
    if (jump.children.length < 2) jump.innerHTML = '';
  }

  // Filtre de la bibliothèque d'images
  var mf = document.getElementById('mfilter');
  if (mf) mf.addEventListener('input', function () {
    var q = mf.value.toLowerCase();
    document.querySelectorAll('.mgrid .m').forEach(function (m) { m.classList.toggle('hide', m.dataset.name.toLowerCase().indexOf(q) === -1); });
  });

  var kids = function (el) {
    var box = el.querySelector(':scope > .kids') || el;
    return Array.prototype.filter.call(box.children, function (c) { return c.dataset && c.dataset.k !== undefined; });
  };

  // Transforme le formulaire en objet JSON en suivant data-t / data-k
  var read = function (el) {
    switch (el.dataset.t) {
      case 'obj': {
        var o = {};
        kids(el).forEach(function (c) { o[c.dataset.k] = read(c); });
        return o;
      }
      case 'list':
        return Array.prototype.map.call(el.querySelectorAll(':scope > .items > .item'), read);
      case 'strs':
        return Array.prototype.map.call(el.querySelectorAll(':scope > .items > .si > input'), function (i) { return i.value; });
      case 'imgs':
        return Array.prototype.map.call(el.querySelectorAll(':scope > .tiles > .tile'), function (t) { return t.dataset.v; });
      case 'img':
        return el.querySelector('input[type=hidden]').value;
      case 'bool':
        return el.querySelector('input').checked;
      case 'num':
        return parseInt(el.querySelector('input').value, 10) || 0;
      default:
        return el.querySelector('input,textarea,select').value;
    }
  };

  var form = document.getElementById('editor');
  if (form) {
    var dirty = false;
    var mark = function () {
      if (!dirty) { dirty = true; form.classList.add('is-dirty'); }
    };
    form.addEventListener('input', mark);
    form.addEventListener('change', mark);
    window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
    form.addEventListener('submit', function () {
      var item = form.querySelector('.root');
      // l'élément racine de la section n'a pas de data-k : on lit ses enfants
      var o = {};
      kids(item).forEach(function (c) { o[c.dataset.k] = read(c); });
      form.querySelector('input[name=data]').value = JSON.stringify(o);
      dirty = false;
    });

    var count = function (rep) {
      var n = rep.querySelector(':scope > .rephead .count');
      if (n) n.textContent = rep.querySelectorAll(':scope > .items > .item').length;
    };

    form.addEventListener('click', function (e) {
      var b = e.target.closest('button');
      if (!b || b.type === 'submit') return;
      var item = b.closest('.item, .si, .tile');
      if (b.classList.contains('add-obj')) {
        var rep = b.closest('.rep');
        var node = rep.querySelector(':scope > template').content.firstElementChild.cloneNode(true);
        rep.querySelector(':scope > .items').appendChild(node);
        node.open = true;
        node.scrollIntoView({ behavior: 'smooth', block: 'center' });
        var first = node.querySelector('input[type=text],textarea');
        if (first) first.focus({ preventScroll: true });
        count(rep); mark();
      } else if (b.classList.contains('add-str')) {
        var sl = b.closest('.strlist');
        var n2 = sl.querySelector(':scope > template').content.firstElementChild.cloneNode(true);
        sl.querySelector(':scope > .items').appendChild(n2);
        n2.querySelector('input').focus();
        mark();
      } else if (b.classList.contains('add-imgs')) {
        var list = b.closest('.imglist');
        picker.open(true, function (files) {
          files.forEach(function (f) { list.querySelector('.tiles').appendChild(tile(f)); });
          mark();
        });
      } else if (b.classList.contains('choose')) {
        var f = b.closest('.f.img');
        picker.open(false, function (files) { setImg(f, files[0]); mark(); });
      } else if (b.classList.contains('clear')) {
        setImg(b.closest('.f.img'), '');
        mark();
      } else if (item && b.classList.contains('del')) {
        e.preventDefault();
        if (item.classList.contains('item') && !confirm('Supprimer cet élément ?')) return;
        var r = item.closest('.rep');
        item.remove();
        if (r) count(r);
        mark();
      } else if (item && (b.classList.contains('up') || b.classList.contains('left'))) {
        e.preventDefault();
        if (item.previousElementSibling) item.parentNode.insertBefore(item, item.previousElementSibling);
        mark();
      } else if (item && b.classList.contains('down')) {
        e.preventDefault();
        if (item.nextElementSibling) item.parentNode.insertBefore(item.nextElementSibling, item);
        mark();
      } else if (item && b.classList.contains('dup')) {
        e.preventDefault();
        var copy = item.cloneNode(true);
        // cloneNode ne copie pas l'état des champs modifiés
        var src = item.querySelectorAll('input,textarea,select'), dst = copy.querySelectorAll('input,textarea,select');
        src.forEach(function (s, i) { if (s.type === 'checkbox') dst[i].checked = s.checked; else dst[i].value = s.value; });
        item.after(copy);
        var rr = item.closest('.rep');
        if (rr) count(rr);
        mark();
      }
    });

    // Le titre d'un élément suit le premier champ texte
    form.addEventListener('input', function (e) {
      var it = e.target.closest('.item');
      if (!it) return;
      var f = e.target.closest('.f');
      if (!f || f.parentNode.parentNode !== it) return;
      if (['titre', 'question', 'onglet', 'nom', 'libelle', 'ligne1', 'etiquette'].indexOf(f.dataset.k) === -1) return;
      it.querySelector(':scope > summary .it-title').textContent = e.target.value || 'Élément';
    });
  }

  var setImg = function (f, name) {
    f.querySelector('input[type=hidden]').value = name || '';
    f.querySelector('.th').innerHTML = name ? '<img src="../img/p/' + encodeURIComponent(name) + '" alt="">' : '<span class="noimg">Aucune image</span>';
  };

  var tile = function (name) {
    var d = document.createElement('div');
    d.className = 'tile';
    d.dataset.v = name;
    d.innerHTML = '<img src="../img/p/' + encodeURIComponent(name) + '" alt="">' + document.getElementById('tile-tools').innerHTML;
    return d;
  };

  var upload = function (files) {
    var fd = new FormData();
    fd.append('csrf', csrf);
    fd.append('act', 'upload');
    fd.append('ajax', '1');
    Array.prototype.forEach.call(files, function (f) { fd.append('files[]', f); });
    return fetch('./', { method: 'POST', body: fd, headers: { 'X-CSRF': csrf } })
      .then(function (r) { return r.json(); })
      .then(function (d) { if (d.error) throw new Error(d.error); return d.files; });
  };

  // Fenêtre de choix d'image
  var picker = (function () {
    var m = document.getElementById('media');
    if (!m) return { open: function () {} };
    var list = m.querySelector('.mlist'), ok = m.querySelector('.ok'), sel = m.querySelector('.msel'), search = m.querySelector('.msearch');
    var multi = false, chosen = [], cb = null, all = [];
    var paint = function () {
      var q = search.value.toLowerCase();
      list.innerHTML = '';
      all.filter(function (f) { return f.toLowerCase().indexOf(q) !== -1; }).forEach(function (f) {
        var b = document.createElement('button');
        b.type = 'button';
        b.title = f;
        b.className = chosen.indexOf(f) !== -1 ? 'sel' : '';
        b.innerHTML = '<img src="../img/p/' + encodeURIComponent(f) + '" alt="" loading="lazy">';
        b.addEventListener('click', function () {
          var i = chosen.indexOf(f);
          if (multi) { if (i === -1) chosen.push(f); else chosen.splice(i, 1); }
          else chosen = i === -1 ? [f] : [];
          paint();
        });
        b.addEventListener('dblclick', function () { if (!multi) { chosen = [f]; done(); } });
        list.appendChild(b);
      });
      ok.disabled = !chosen.length;
      sel.textContent = chosen.length ? (multi ? chosen.length + ' image(s) choisie(s)' : chosen[0]) : (multi ? 'Cliquez sur une ou plusieurs images' : 'Cliquez sur une image');
    };
    var load = function () {
      return fetch('./?p=media&json=1').then(function (r) { return r.json(); }).then(function (d) { all = d.files; paint(); });
    };
    var close = function () { m.hidden = true; };
    var done = function () { if (cb && chosen.length) cb(chosen.slice()); close(); };
    ok.addEventListener('click', done);
    m.querySelector('.close').addEventListener('click', close);
    m.addEventListener('click', function (e) { if (e.target === m) close(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !m.hidden) close(); });
    search.addEventListener('input', paint);
    m.querySelector('.up input').addEventListener('change', function (e) {
      var inp = e.target;
      sel.textContent = 'Envoi en cours…';
      upload(inp.files).then(function (names) {
        chosen = multi ? chosen.concat(names) : [names[0]];
        inp.value = '';
        return load();
      }).catch(function (err) { alert(err.message); inp.value = ''; paint(); });
    });
    return {
      open: function (isMulti, fn) {
        multi = isMulti; cb = fn; chosen = []; search.value = '';
        m.hidden = false;
        list.innerHTML = '<p class="muted">Chargement…</p>';
        load();
      }
    };
  })();

  // Médiathèque : glisser-déposer
  var drop = document.querySelector('.drop');
  if (drop) {
    var input = drop.querySelector('input');
    ['dragenter', 'dragover'].forEach(function (t) { drop.addEventListener(t, function (e) { e.preventDefault(); drop.classList.add('over'); }); });
    ['dragleave', 'drop'].forEach(function (t) { drop.addEventListener(t, function (e) { e.preventDefault(); drop.classList.remove('over'); }); });
    drop.addEventListener('drop', function (e) { input.files = e.dataTransfer.files; drop.querySelector('b').textContent = input.files.length + ' image(s) prête(s) à envoyer'; });
    input.addEventListener('change', function () { drop.querySelector('b').textContent = input.files.length + ' image(s) prête(s) à envoyer'; });
  }
})();
