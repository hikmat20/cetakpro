/* Checklist SEO langsung di form admin. Aturan sama dengan App\Support\Seo. */
(function () {
  'use strict';
  var panel = document.getElementById('seo-panel'), form = document.getElementById('seo-form');
  if (!panel || !form) return;
  var d = panel.dataset, num = function (k) { return parseInt(d[k], 10) || 0; };
  var f = function (id) { var el = form.querySelector('#' + id); return el ? el.value : null; };
  var slugify = function (t) { return (t || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, ''); };
  var words = function (t) { return (t || '').trim().split(/\s+/).filter(Boolean).length; };
  var LBL = { ok: 'Lolos', warn: 'Perlu dicek', bad: 'Belum' };
  var list = document.getElementById('seo-list');
  var server = {}; // pemeriksaan yang hanya bisa dilakukan server (keunikan, gambar)
  Array.prototype.forEach.call(list.children, function (li) {
    if (['unique_title', 'unique_description', 'image', 'content'].indexOf(li.dataset.key) >= 0) server[li.dataset.key] = li.outerHTML;
  });

  function evaluate() {
    var product = d.mode === 'product';
    var name = f('name') || '', content = f('description');
    var slug = product ? (f('slug') ? slugify(f('slug')) : slugify(name)) : d.slug;
    var mt = (f('meta_title') || '').trim(), md = (f('meta_description') || '').trim(), kw = (f('focus_keyword') || '').trim().toLowerCase();
    var title = mt || (product ? (name ? name + d.suffix : '') : d.fallbackTitle);
    var desc = md || (product ? ((content || '').replace(/\s+/g, ' ').trim().slice(0, 155) || d.fallbackDesc) : d.fallbackDesc);
    var c = [], add = function (key, label, st, hint) { c.push({ key: key, label: label, st: st, hint: hint || '' }); };

    var tl = title.length, st = tl >= num('titleMin') && tl <= num('titleMax') ? 'ok' : (tl > 0 && tl <= 70 ? 'warn' : 'bad');
    if (!mt && st === 'ok') st = 'warn';
    add('title', 'Judul SEO ' + d.titleMin + '–' + d.titleMax + ' karakter', st, tl + ' karakter' + (!mt ? ', masih judul otomatis' : ''));
    var dl = desc.length; st = dl >= num('descMin') && dl <= num('descMax') ? 'ok' : (dl >= 70 && dl <= 180 ? 'warn' : 'bad');
    if (!md && st === 'ok') st = 'warn';
    add('description', 'Meta deskripsi ' + d.descMin + '–' + d.descMax + ' karakter', st, (dl ? dl + ' karakter' : 'kosong') + (!md && dl ? ', masih otomatis' : ''));

    if (!kw) add('keyword', 'Kata kunci utama diisi', 'bad', 'Kata yang dicari calon pembeli, misalnya "cetak kartu nama"');
    else {
      add('keyword', 'Kata kunci utama diisi', 'ok', '"' + kw + '"');
      add('keyword_title', 'Kata kunci ada di judul', title.toLowerCase().indexOf(kw) >= 0 ? 'ok' : 'bad');
      add('keyword_description', 'Kata kunci ada di deskripsi', desc.toLowerCase().indexOf(kw) >= 0 ? 'ok' : 'warn');
      if (slug) {
        var ws = slugify(kw).split('-').filter(function (w) { return w.length > 2; });
        add('keyword_slug', 'Kata kunci ada di URL', ws.length && ws.every(function (w) { return slug.indexOf(w) >= 0; }) ? 'ok' : 'warn', '/' + slug);
      }
    }
    if (slug) {
      var clean = /^[a-z0-9]+(-[a-z0-9]+)*$/.test(slug) && slug.length <= 60;
      add('slug', 'URL pendek dan rapi', clean ? 'ok' : 'warn', clean ? '' : 'Huruf kecil, angka, tanda hubung, maksimal 60 karakter');
    }
    var html = c.map(function (x) {
      return '<li class="' + x.st + '" data-key="' + x.key + '"><i aria-hidden="true"></i><div><b>' + x.label + '</b>' + (x.hint ? '<small></small>' : '') + '</div><span class="sr">' + LBL[x.st] + '</span></li>';
    }).join('');
    ['unique_title', 'unique_description'].forEach(function (k) { if (server[k]) html += server[k]; });
    if (content !== null && num('contentMin')) {
      var w = words(content), min = num('contentMin');
      html += '<li class="' + (w >= min ? 'ok' : w >= min / 2 ? 'warn' : 'bad') + '" data-key="content"><i aria-hidden="true"></i><div><b>Isi deskripsi minimal ' + min + ' kata</b><small>' + w + ' kata</small></div></li>';
      var wc = document.getElementById('desc-words'); if (wc) wc.textContent = w + ' kata';
    } else if (server.content) html += server.content;
    if (server.image) html += server.image;
    list.innerHTML = html;
    // isi hint lewat textContent agar teks pengguna tidak dibaca sebagai HTML
    c.forEach(function (x, i) { var sm = list.children[i].querySelector('small'); if (sm) sm.textContent = x.hint; });

    var items = list.querySelectorAll('li'), pts = 0;
    Array.prototype.forEach.call(items, function (li) { pts += li.classList.contains('ok') ? 1 : li.classList.contains('warn') ? 0.5 : 0; });
    var score = Math.round(pts / Math.max(1, items.length) * 100), badge = document.getElementById('seo-score');
    badge.textContent = score; badge.className = 'seo-score ' + (score >= 80 ? 'ok' : score >= 50 ? 'warn' : 'bad');

    document.getElementById('serp-title').textContent = title.length > 60 ? title.slice(0, 59) + '…' : title || 'Judul halaman';
    document.getElementById('serp-desc').textContent = desc.length > 160 ? desc.slice(0, 159) + '…' : desc || 'Meta deskripsi akan tampil di sini.';
    if (product) document.getElementById('serp-url').textContent = d.baseUrl + (slug || '…');
    Array.prototype.forEach.call(form.querySelectorAll('.cnt'), function (el) {
      var v = (f(el.dataset.for) || '').length, max = el.dataset.for === 'meta_title' ? num('titleMax') : num('descMax');
      el.textContent = v + '/' + max; el.style.color = v > max ? 'var(--bad)' : '';
    });
  }
  form.addEventListener('input', evaluate);
  evaluate();
})();
