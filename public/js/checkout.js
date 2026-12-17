/* Checkout: ringkasan biaya langsung, kode promo, kota mengikuti provinsi. */
(function () {
  'use strict';

  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var rupiah = function (n) { return 'Rp ' + String(Math.round(n)).replace(/\B(?=(\d{3})+(?!\d))/g, '.'); };

  var form = $('#cf'), dataEl = $('#checkout-data');
  if (!form || !dataEl) return;
  var d = JSON.parse(dataEl.textContent);
  var percent = 0;

  function currentCourier() {
    var r = $('input[name="kurir"]:checked', form);
    return r ? { price: parseInt(r.getAttribute('data-price'), 10) || 0, label: r.getAttribute('data-label') } : { price: 0, label: '' };
  }

  function sum() {
    var c = currentCourier();
    var disc = Math.round(d.subtotal * percent / 100);
    var html = '<div class="ln"><span>Subtotal produk (' + d.items + ' item)</span><b>' + rupiah(d.subtotal) + '</b></div>';
    if (disc) html += '<div class="ln"><span>Diskon promo</span><b style="color:#1B6B3A">− ' + rupiah(disc) + '</b></div>';
    html += '<div class="ln"><span>Ongkos kirim (' + c.label + ')</span><b>' + rupiah(c.price) + '</b></div>';
    html += '<div class="ln"><span>Biaya layanan</span><b>' + rupiah(d.fee) + '</b></div>';
    $('#lines').innerHTML = html;
    $('#total').textContent = rupiah(d.subtotal - disc + c.price + d.fee);
  }

  /* Kartu pilihan (kurir, pembayaran): delegasi supaya opsi kurir yang dimuat belakangan ikut bekerja */
  form.addEventListener('change', function (e) {
    var r = e.target;
    if (!r || r.type !== 'radio' || (r.name !== 'kurir' && r.name !== 'bayar')) return;
    $$('input[name="' + r.name + '"]', form).forEach(function (x) { x.closest('.opt').classList.toggle('on', x.checked); });
    if (r.name === 'kurir') sum();
  });

  /* Mode tarif tetap: kota mengikuti provinsi */
  var prov = $('#prov'), kota = $('#kota');
  if (!d.live) {
    var fillCities = function () {
      var list = d.regions[prov.value] || [];
      var keep = kota.getAttribute('data-old') || kota.value;
      kota.innerHTML = '<option value="">Pilih kota</option>' + list.map(function (c) {
        return '<option' + (c === keep ? ' selected' : '') + '>' + c + '</option>';
      }).join('');
      kota.setAttribute('data-old', '');
    };
    prov.addEventListener('change', fillCities);
    fillCities();
  }

  /* Mode RajaOngkir: cari lokasi, lalu muat opsi kurir */
  if (d.live) {
    var box = $('#lokasi'), list = $('#lokasi-list'), dest = $('#dest'), kur = $('#kur');
    var timer = null, seq = 0, results = [];
    var esc = function (t) { var x = document.createElement('div'); x.textContent = t; return x.innerHTML; };
    var closeList = function () { list.hidden = true; box.setAttribute('aria-expanded', 'false'); };

    var loadRates = function () {
      if (!dest.value) return;
      kur.innerHTML = '<p style="font-size:12px;color:var(--muted)">Menghitung ongkir…</p>';
      fetch(d.urls.ongkir + '?dest=' + encodeURIComponent(dest.value), { headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
        .then(function (res) {
          if (!res.ok || !res.j.data) { kur.innerHTML = '<p class="err">' + esc(res.j.message || 'Ongkir belum bisa dihitung.') + '</p>'; sum(); return; }
          if (!res.j.data.length) { kur.innerHTML = '<p class="err">Tidak ada layanan kurir untuk lokasi ini.</p>'; sum(); return; }
          var pick = res.j.data.some(function (o) { return o.code === d.oldKurir; }) ? d.oldKurir : res.j.data[0].code;
          kur.innerHTML = res.j.data.map(function (o) {
            return '<label class="opt' + (o.code === pick ? ' on' : '') + '"><input type="radio" name="kurir" value="' + esc(o.code) +
              '" data-price="' + o.price + '" data-label="' + esc(o.label) + '"' + (o.code === pick ? ' checked' : '') +
              '><span><b>' + esc(o.label) + '</b><small>' + esc(o.description) + '</small></span><b>' + rupiah(o.price) + '</b></label>';
          }).join('');
          sum();
        })
        .catch(function () { kur.innerHTML = '<p class="err">Ongkir belum bisa dihitung. Coba lagi.</p>'; sum(); });
    };

    var choose = function (i) {
      var r = results[i]; if (!r) return;
      dest.value = r.id; box.value = r.label;
      $('#prov').value = r.province; $('#kota').value = r.city; $('#kec').value = r.district; $('#pos').value = r.zip;
      closeList(); loadRates();
    };

    var render = function () {
      if (!results.length) { list.innerHTML = '<li class="none">Lokasi tidak ditemukan</li>'; }
      else list.innerHTML = results.map(function (r, i) { return '<li role="option" data-i="' + i + '">' + esc(r.label) + '</li>'; }).join('');
      list.hidden = false; box.setAttribute('aria-expanded', 'true');
    };

    box.addEventListener('input', function () {
      dest.value = '';
      clearTimeout(timer);
      var q = box.value.trim();
      if (q.length < 3) { closeList(); return; }
      timer = setTimeout(function () {
        var mine = ++seq;
        fetch(d.urls.lokasi + '?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' } })
          .then(function (r) { return r.json(); })
          .then(function (j) { if (mine !== seq) return; results = j.data || []; if (j.message) { list.innerHTML = '<li class="none">' + esc(j.message) + '</li>'; list.hidden = false; return; } render(); })
          .catch(function () { if (mine === seq) { list.innerHTML = '<li class="none">Pencarian gagal. Coba lagi.</li>'; list.hidden = false; } });
      }, 300);
    });
    list.addEventListener('mousedown', function (e) { var li = e.target.closest('li[data-i]'); if (li) { e.preventDefault(); choose(parseInt(li.getAttribute('data-i'), 10)); } });
    box.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeList(); });
    document.addEventListener('click', function (e) { if (!e.target.closest('#lokasi, #lokasi-list')) closeList(); });

    if (dest.value) { box.value = [$('#kec').value, $('#kota').value, $('#prov').value, $('#pos').value].filter(Boolean).join(', '); loadRates(); }
  }

  /* Kode promo */
  var msg = $('#pmsg'), btn = $('#usep'), promo = $('#promo');
  function checkPromo() {
    var code = promo.value.trim();
    if (!code) { percent = 0; msg.innerHTML = ''; sum(); return; }
    var token = document.querySelector('meta[name="csrf-token"]');
    fetch(btn.getAttribute('data-url'), {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token ? token.content : '' },
      body: JSON.stringify({ code: code })
    }).then(function (r) { return r.json(); }).then(function (res) {
      percent = res.valid ? res.percent : 0;
      msg.innerHTML = '<span class="' + (res.valid ? 'ok' : 'err') + '">' + res.message + '</span>';
      sum();
    }).catch(function () { msg.innerHTML = '<span class="err">Gagal memeriksa kode. Coba lagi.</span>'; });
  }
  btn.addEventListener('click', checkPromo);
  if (promo.value.trim()) checkPromo();

  /* Salin nama dan WhatsApp pembeli ke data penerima */
  var same = $('#same');
  if (same) {
    same.addEventListener('change', function () {
      if (!same.checked) return;
      $('#penerima').value = $('#nama').value;
      $('#hp').value = $('#wa').value;
    });
  }

  /* Gulir ke kolom pertama yang salah */
  var firstErr = $('.err[role="alert"]', form);
  if (firstErr) {
    var f = firstErr.parentNode.querySelector('input,select,textarea');
    if (f) { f.scrollIntoView({ behavior: 'smooth', block: 'center' }); f.focus({ preventScroll: true }); }
  }

  sum();
})();
