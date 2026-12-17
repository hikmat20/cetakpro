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

  /* Kartu pilihan (kurir, pembayaran) */
  ['kurir', 'bayar'].forEach(function (name) {
    $$('input[name="' + name + '"]', form).forEach(function (r) {
      r.addEventListener('change', function () {
        $$('input[name="' + name + '"]', form).forEach(function (x) { x.closest('.opt').classList.toggle('on', x.checked); });
        if (name === 'kurir') sum();
      });
    });
  });

  /* Kota mengikuti provinsi */
  var prov = $('#prov'), kota = $('#kota');
  function fillCities() {
    var list = d.regions[prov.value] || [];
    var keep = kota.getAttribute('data-old') || kota.value;
    kota.innerHTML = '<option value="">Pilih kota</option>' + list.map(function (c) {
      return '<option' + (c === keep ? ' selected' : '') + '>' + c + '</option>';
    }).join('');
    kota.setAttribute('data-old', '');
  }
  prov.addEventListener('change', fillCities);
  fillCities();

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
