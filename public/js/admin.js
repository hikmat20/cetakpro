/* Panel admin: sidebar ponsel, tampilan terang/gelap/otomatis, toast, konfirmasi. */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var root = document.documentElement;

  var side = $('#side'), sbg = $('#sbg'), burger = $('#burger');
  if (burger) burger.addEventListener('click', function () { side.classList.add('open'); sbg.classList.add('open'); });
  if (sbg) sbg.addEventListener('click', function () { side.classList.remove('open'); sbg.classList.remove('open'); });

  var toast = $('#toast');
  function show(m) { toast.textContent = m; toast.classList.add('show'); clearTimeout(show.t); show.t = setTimeout(function () { toast.classList.remove('show'); }, 2800); }
  if (toast && toast.textContent.trim()) { toast.classList.add('show'); setTimeout(function () { toast.classList.remove('show'); }, 3200); }

  /* Tampilan: disimpan di akun (server) dan di browser agar tidak berkedip saat halaman dimuat. */
  var THEMES = [['light', 'Terang', 'M12 4V2M12 22v-2M4 12H2M22 12h-2M5.6 5.6 4.2 4.2M19.8 19.8l-1.4-1.4M5.6 18.4l-1.4 1.4M19.8 4.2l-1.4 1.4M12 17a5 5 0 1 0 0-10 5 5 0 0 0 0 10z'], ['dark', 'Gelap', 'M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z'], ['auto', 'Otomatis', 'M3 5h18v11H3zM8 21h8M12 16v5']];
  var btn = $('#theme');
  function now() { return root.getAttribute('data-theme') || 'auto'; }
  function paint() {
    if (!btn) return;
    var t = THEMES.filter(function (x) { return x[0] === now(); })[0];
    btn.innerHTML = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' + t[2] + '"/></svg><span class="tl-lbl">' + t[1] + '</span>';
    btn.title = 'Tampilan: ' + t[1] + '. Klik untuk mengganti.';
  }
  if (btn) btn.addEventListener('click', function () {
    var i = THEMES.map(function (x) { return x[0]; }).indexOf(now()), n = THEMES[(i + 1) % 3];
    if (n[0] === 'auto') root.removeAttribute('data-theme'); else root.setAttribute('data-theme', n[0]);
    try { localStorage.setItem('cp-admin-theme', n[0]); } catch (e) {}
    paint(); show('Tampilan: ' + n[1]);
    var token = $('meta[name="csrf-token"]');
    fetch(btn.getAttribute('data-url'), { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token ? token.content : '' }, body: JSON.stringify({ theme: n[0] }) }).catch(function () {});
  });
  paint();

  /* Konfirmasi di dalam halaman untuk tombol berisiko (confirm() tidak dipakai). */
  document.addEventListener('submit', function (e) {
    var f = e.target, msg = f.getAttribute('data-confirm');
    if (!msg || f.dataset.ok) return;
    e.preventDefault();
    var m = document.createElement('div');
    m.className = 'mbg';
    m.innerHTML = '<div class="modal" role="dialog" aria-modal="true"><p style="margin:0 0 14px;color:var(--ink)"></p><div class="row2" style="justify-content:flex-end"><button type="button" class="btn" data-no>Batal</button><button type="button" class="btn r" data-yes>Ya, lanjutkan</button></div></div>';
    m.querySelector('p').textContent = msg;
    document.body.appendChild(m);
    m.querySelector('[data-yes]').focus();
    m.addEventListener('click', function (ev) {
      if (ev.target.hasAttribute('data-yes')) { f.dataset.ok = '1'; m.remove(); f.submit(); }
      else if (ev.target.hasAttribute('data-no') || ev.target === m) m.remove();
    });
  });

  /* Baris tabel yang bisa diklik */
  document.addEventListener('click', function (e) {
    var tr = e.target.closest('tr[data-href]');
    if (tr && !e.target.closest('a,button,input,label,select')) location.href = tr.getAttribute('data-href');
  });
  document.addEventListener('keydown', function (e) {
    if ((e.key === 'Enter') && e.target.matches && e.target.matches('tr[data-href]')) location.href = e.target.getAttribute('data-href');
  });
})();
