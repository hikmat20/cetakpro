/* CetakPro — skrip halaman. Tanpa dependensi; tiap bagian aktif hanya jika elemennya ada. */
(function () {
  'use strict';

  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var rupiah = function (n) { return 'Rp ' + String(Math.round(n)).replace(/\B(?=(\d{3})+(?!\d))/g, '.'); };

  /* ----- Toast ----- */
  var toastTimer;
  function toast(html) {
    var t = $('#toast');
    if (!t) return;
    t.innerHTML = html;
    t.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { t.classList.remove('show'); }, 3800);
  }
  if ($('#toast.show')) toastTimer = setTimeout(function () { $('#toast').classList.remove('show'); }, 3800);

  /* ----- Menu mobile ----- */
  var mbtn = $('#mbtn'), nav = $('#nav');
  if (mbtn && nav) {
    mbtn.addEventListener('click', function () {
      var open = nav.classList.toggle('open');
      mbtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  /* ----- Slider harga dua ujung (daftar produk). Paling kiri = tanpa minimum, paling kanan = tanpa batas. ----- */
  $$('[data-price-range]').forEach(function (box) {
    var lo = $('[data-lo]', box), hi = $('[data-hi]', box), out = $('output', box), form = box.closest('form');
    if (!lo || !hi || !form) return;
    var cap = +hi.max;
    function label() {
      var a = +lo.value, b = +hi.value;
      out.textContent = (a === 0 && b >= cap) ? 'Semua harga' : rupiah(a) + ' – ' + (b >= cap ? 'tanpa batas' : rupiah(b));
    }
    function clamp(which) {
      if (+lo.value > +hi.value) { if (which === 'lo') lo.value = hi.value; else hi.value = lo.value; }
      label();
    }
    function send() {
      form.elements.min.value = +lo.value > 0 ? lo.value : '';
      form.elements.max.value = +hi.value < cap ? hi.value : '';
      // Kolom kosong tidak ikut dikirim, supaya alamat tetap bersih.
      Array.prototype.forEach.call(form.elements, function (el) { if (el.name && el.value === '') el.disabled = true; });
      form.submit();
    }
    lo.addEventListener('input', function () { clamp('lo'); });
    hi.addEventListener('input', function () { clamp('hi'); });
    lo.addEventListener('change', send);
    hi.addEventListener('change', send);
    if (form.elements.urut) form.elements.urut.addEventListener('change', send);
    label();
  });

  /* ----- Tampilkan / sembunyikan kata sandi ----- */
  var EYE = '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>';
  var EYE_OFF = '<path d="M3 3l18 18"/><path d="M10.6 5.1A10 10 0 0 1 12 5c6.5 0 10 7 10 7a17 17 0 0 1-3.2 4M6.6 6.6A17 17 0 0 0 2 12s3.5 7 10 7a10 10 0 0 0 4-.8"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/>';
  $$('[data-pw-toggle]').forEach(function (b) {
    b.addEventListener('click', function () {
      var i = document.getElementById(b.getAttribute('data-pw-toggle'));
      if (!i) return;
      var show = i.type === 'password';
      i.type = show ? 'text' : 'password';
      b.setAttribute('aria-pressed', show);
      b.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
      $('svg', b).innerHTML = show ? EYE_OFF : EYE;
      i.focus();
    });
  });

  /* ----- Infinite load: <div class="sent" data-infinite="#grid" data-next="url" data-done="teks"> ----- */
  $$('[data-infinite]').forEach(function (sent) {
    var grid = $(sent.getAttribute('data-infinite'));
    var next = sent.getAttribute('data-next') || '';
    var busy = false, io = null;
    if (!grid) return;

    function status() {
      sent.innerHTML = next
        ? '<span class="spin" aria-hidden="true"></span>Memuat produk lainnya…'
        : (sent.getAttribute('data-done') || '');
    }

    function load() {
      if (!next || busy) return;
      busy = true;
      var url = new URL(next, location.href);
      url.searchParams.set('partial', '1');
      fetch(url.toString(), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
        .then(function (d) {
          grid.insertAdjacentHTML('beforeend', d.html);
          next = d.next || '';
          busy = false;
          status();
          if (io && next) { io.unobserve(sent); io.observe(sent); }
        })
        .catch(function () {
          busy = false;
          sent.innerHTML = 'Gagal memuat produk. <a href="" onclick="location.reload();return false">Muat ulang</a>';
        });
    }

    status();
    if (!next) return;
    if ('IntersectionObserver' in window) {
      io = new IntersectionObserver(function (entries) {
        if (entries[0].isIntersecting) setTimeout(load, 250);
      }, { rootMargin: '300px 0px' });
      io.observe(sent);
    } else {
      load();
    }
  });

  /* ----- Beranda: slider flash deal dan hitung mundur sampai tengah malam ----- */
  var sl = $('#fdsl'), pb = $('#fdp'), nb = $('#fdn');
  if (sl && pb && nb) {
    var nv = function () {
      var overflow = sl.scrollWidth > sl.clientWidth + 2;
      pb.hidden = !overflow || sl.scrollLeft < 2;
      nb.hidden = !overflow || sl.scrollLeft + sl.clientWidth >= sl.scrollWidth - 2;
    };
    pb.addEventListener('click', function () { sl.scrollBy({ left: -sl.clientWidth * 0.8, behavior: 'smooth' }); });
    nb.addEventListener('click', function () { sl.scrollBy({ left: sl.clientWidth * 0.8, behavior: 'smooth' }); });
    sl.addEventListener('scroll', nv);
    window.addEventListener('resize', nv);
    nv();
  }
  var fd = $('#fd');
  if (fd) {
    var pad = function (n) { return String(n).padStart(2, '0'); };
    var tick = function () {
      var now = new Date(), end = new Date(now.getFullYear(), now.getMonth(), now.getDate() + 1);
      var t = Math.max(0, Math.floor((end - now) / 1000));
      fd.textContent = pad(Math.floor(t / 3600)) + ' : ' + pad(Math.floor(t % 3600 / 60)) + ' : ' + pad(t % 60);
    };
    tick();
    setInterval(tick, 1000);
  }

  /* ----- Keranjang: simpan centang otomatis ----- */
  var cart = $('#cartform');
  if (cart) {
    var all = $('#all');
    var boxes = $$('input[name="selected[]"]', cart);
    var sync = function () {
      var n = boxes.filter(function (b) { return b.checked; }).length;
      if (all) { all.checked = n === boxes.length; all.indeterminate = n > 0 && n < boxes.length; }
    };
    sync();
    boxes.forEach(function (b) { b.addEventListener('change', function () { cart.submit(); }); });
    if (all) {
      all.addEventListener('change', function () {
        boxes.forEach(function (b) { b.checked = all.checked; });
        cart.submit();
      });
    }
  }

  /* ----- Detail produk: pilihan, harga langsung, galeri ----- */
  var dataEl = $('#product-data'), form = $('#buyform');
  if (dataEl && form) {
    var d = JSON.parse(dataEl.textContent);
    var s = { material: 0, finish: 0, quantity: 0, view: 0 };

    var price = function () {
      var b = d.base;
      var add = b * (d.materialSurcharge[s.material] || 0) + b * (d.finishSurcharge[s.finish] || 0);
      var m = d.quantities[s.quantity].multiplier;
      return Math.max(500, Math.round((b + add) * m / 500) * 500);
    };

    var refresh = function () {
      var t = price();
      $('#ptotal').textContent = rupiah(t);
      $('#punit').textContent = '≈ ' + rupiah(t / d.quantities[s.quantity].amount) + ' per unit · belum termasuk ongkir';
      $('#sp-mat').textContent = d.materials[s.material];
      $('#sp-fin').textContent = d.finishes[s.finish];
      ['material', 'finish', 'quantity'].forEach(function (g) {
        $('#f-' + g).value = s[g];
        $$('.pills[data-g="' + g + '"] .pill').forEach(function (b, i) {
          var on = i === s[g];
          b.classList.toggle('on', on);
          b.setAttribute('aria-pressed', on ? 'true' : 'false');
        });
      });
      var v = d.views[s.view], im = $('#gimg');
      im.style.transform = 'scale(' + v.z + ')';
      im.style.transformOrigin = v.o;
      $$('#thumbs button').forEach(function (b, i) { b.classList.toggle('on', i === s.view); });
    };

    $$('.pills').forEach(function (g) {
      g.addEventListener('click', function (e) {
        var b = e.target.closest('.pill');
        if (!b) return;
        s[g.getAttribute('data-g')] = parseInt(b.getAttribute('data-i'), 10);
        refresh();
      });
    });
    $('#thumbs').addEventListener('click', function (e) {
      var b = e.target.closest('button');
      if (!b) return;
      s.view = parseInt(b.getAttribute('data-v'), 10);
      refresh();
    });

    var file = $('#file');
    if (file) {
      file.addEventListener('change', function () {
        var f = file.files[0];
        $('#fname').textContent = f ? f.name : 'Tarik file ke sini atau pilih file';
        $('#fhint').textContent = f ? 'File siap diunggah · klik untuk mengganti' : 'PDF, AI, PSD, atau JPG · maks. 50 MB';
        $('#drop').classList.toggle('has', !!f);
      });
    }

    var cp = $('#sh-cp');
    if (cp) {
      cp.addEventListener('click', function () {
        var u = cp.getAttribute('data-url');
        var ok = function () { toast('Tautan produk disalin'); };
        var no = function () { toast('Salin manual: ' + u); };
        try { navigator.clipboard.writeText(u).then(ok, no); } catch (e) { no(); }
      });
    }

    refresh();
  }
})();

/* Menu akun (pengguna masuk): buka dengan klik, tutup dengan klik di luar atau Esc */
(function () {
  var acct = document.getElementById('acct'), menu = document.getElementById('umenu');
  if (!acct || !menu) return;
  var close = function () { menu.hidden = true; acct.setAttribute('aria-expanded', 'false'); };
  acct.addEventListener('click', function (e) {
    e.preventDefault();
    menu.hidden = !menu.hidden;
    acct.setAttribute('aria-expanded', menu.hidden ? 'false' : 'true');
  });
  document.addEventListener('click', function (e) { if (!e.target.closest('.um')) close(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
})();

/* Tombol salin (nomor resi) */
document.addEventListener('click', function (e) {
  var b = e.target.closest('[data-copy]');
  if (!b) return;
  var v = b.getAttribute('data-copy'), t = document.getElementById('toast');
  var say = function (m) { if (!t) return; t.textContent = m; t.classList.add('show'); setTimeout(function () { t.classList.remove('show'); }, 2600); };
  try { navigator.clipboard.writeText(v).then(function () { say('Nomor resi disalin'); }, function () { say('Salin manual: ' + v); }); } catch (err) { say('Salin manual: ' + v); }
});

/* Modal sederhana: [data-open-modal="id"], tombol [data-close-modal], Esc, klik latar */
(function () {
  function open(m) {
    m.hidden = false;
    var spec = m.querySelector('[data-rfq-spec]'), label = m.querySelector('[data-rfq-label]');
    if (spec) {
      var parts = ['#sp-mat', '#sp-fin'].map(function (s) { var el = document.querySelector(s); return el ? el.textContent.trim() : ''; });
      var qty = document.querySelector('[data-qty].on, .qty .on, #qty .on');
      if (qty) parts.push(qty.textContent.trim());
      spec.value = parts.filter(Boolean).join(' · ');
      if (label && spec.value) label.textContent = label.textContent.split('.')[0] + ' · ' + spec.value + '. Tim kami membalas dalam 1 hari kerja.';
    }
    var f = m.querySelector('input:not([type=hidden]):not([tabindex="-1"]),textarea'); if (f) f.focus();
  }
  function close(m) { m.hidden = true; }
  document.addEventListener('click', function (e) {
    var o = e.target.closest('[data-open-modal]');
    if (o) { var m = document.getElementById(o.getAttribute('data-open-modal')); if (m) open(m); return; }
    var c = e.target.closest('[data-close-modal]');
    if (c) { close(c.closest('.mdl')); return; }
    if (e.target.classList && e.target.classList.contains('mdl')) close(e.target);
  });
  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') return;
    Array.prototype.forEach.call(document.querySelectorAll('.mdl:not([hidden])'), close);
  });
  var auto = document.querySelector('.mdl:not([hidden]) .err');
  if (auto) { var fld = auto.parentNode.querySelector('input,textarea'); if (fld) fld.focus(); }
})();
