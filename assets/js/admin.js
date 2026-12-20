/* Panel admin: interaksi kecil */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

  // menu samping (layar kecil)
  $$('[data-side-toggle]').forEach(function (b) {
    b.addEventListener('click', function () { document.body.classList.toggle('side-open'); });
  });
  $$('[data-side-close]').forEach(function (b) {
    b.addEventListener('click', function () { document.body.classList.remove('side-open'); });
  });

  // konfirmasi sebelum kirim
  $$('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (ev) {
      if (!window.confirm(f.getAttribute('data-confirm'))) { ev.preventDefault(); }
    });
  });

  // impor: konfirmasi mode "ganti semua" dan tampilkan nama file
  $$('form[data-confirm-mode]').forEach(function (f) {
    f.addEventListener('submit', function (ev) {
      var m = f.querySelector('[name="mode"]:checked');
      if (m && m.value === 'ganti' && !window.confirm('Semua data siswa lama akan DIHAPUS lalu diganti isi file. Lanjutkan?')) {
        ev.preventDefault();
      }
    });
  });
  $$('.drop').forEach(function (d) {
    var inp = d.querySelector('input[type=file]');
    var lbl = d.querySelector('[data-file-name]');
    inp.addEventListener('change', function () { if (inp.files[0] && lbl) { lbl.textContent = inp.files[0].name; } });
    ['dragenter', 'dragover'].forEach(function (e) { d.addEventListener(e, function () { d.classList.add('drag'); }); });
    ['dragleave', 'drop'].forEach(function (e) { d.addEventListener(e, function () { d.classList.remove('drag'); }); });
  });

  // filter otomatis
  $$('[data-autosubmit]').forEach(function (s) {
    s.addEventListener('change', function () { s.form.submit(); });
  });

  // pilih semua + hitung yang dipilih
  var bulk = $('form[data-bulk]');
  if (bulk) {
    var all = $('[data-check-all]', bulk);
    var boxes = $$('input[name="ids[]"]', bulk);
    var count = $('[data-selected-count]', bulk);
    var update = function () {
      var n = boxes.filter(function (b) { return b.checked; }).length;
      if (count) { count.textContent = n; }
      if (all) { all.checked = n > 0 && n === boxes.length; all.indeterminate = n > 0 && n < boxes.length; }
    };
    if (all) { all.addEventListener('change', function () { boxes.forEach(function (b) { b.checked = all.checked; }); update(); }); }
    boxes.forEach(function (b) { b.addEventListener('change', update); });
    bulk.addEventListener('submit', function (ev) {
      var aksi = bulk.querySelector('[name="aksi"]');
      var n = boxes.filter(function (b) { return b.checked; }).length;
      if (!n) { ev.preventDefault(); window.alert('Pilih minimal satu siswa.'); return; }
      var txt = aksi.options[aksi.selectedIndex].text;
      if (!window.confirm(txt + ' untuk ' + n + ' siswa?')) { ev.preventDefault(); }
    });
  }

  // pintasan jadwal
  $$('[data-set-now]').forEach(function (b) {
    b.addEventListener('click', function () {
      var inp = document.querySelector('[name="' + b.getAttribute('data-set-now') + '"]');
      var d = new Date();
      var p = function (n) { return (n < 10 ? '0' : '') + n; };
      inp.value = d.getFullYear() + '-' + p(d.getMonth() + 1) + '-' + p(d.getDate()) + 'T' + p(d.getHours()) + ':' + p(d.getMinutes());
    });
  });
  $$('[data-clear]').forEach(function (b) {
    b.addEventListener('click', function () {
      var inp = document.querySelector('[name="' + b.getAttribute('data-clear') + '"]');
      inp.value = '';
    });
  });

  // hitung mundur kecil di dashboard
  var mini = $('[data-countdown-mini]');
  if (mini) {
    var target = Number(mini.getAttribute('data-target'));
    var offset = Number(mini.getAttribute('data-now')) - Date.now();
    var tick = function () {
      var diff = Math.max(0, Math.floor((target - Date.now() - offset) / 1000));
      var d = Math.floor(diff / 86400), h = Math.floor(diff % 86400 / 3600), m = Math.floor(diff % 3600 / 60), s = diff % 60;
      mini.textContent = (d ? d + ' hari ' : '') + h + ' jam ' + m + ' menit ' + s + ' detik';
      if (diff <= 0) { setTimeout(function () { location.reload(); }, 1500); return; }
      setTimeout(tick, 1000);
    };
    if (target) { tick(); } else { mini.textContent = '–'; }
  }

  // nilai slider
  $$('[data-range]').forEach(function (r) {
    var out = r.closest('.fld').querySelector('[data-range-out]');
    r.addEventListener('input', function () { if (out) { out.textContent = r.value + '%'; } });
  });

  // buat password acak di formulir siswa
  $$('[data-gen-password]').forEach(function (b) {
    b.addEventListener('click', function () {
      var chars = 'abcdefghjkmnpqrstuvwxyz23456789', out = '';
      var buf = new Uint32Array(6);
      (window.crypto || window.msCrypto).getRandomValues(buf);
      for (var i = 0; i < 6; i++) { out += chars[buf[i] % chars.length]; }
      var inp = document.querySelector('[name="' + b.getAttribute('data-gen-password') + '"]');
      inp.value = out;
      inp.focus();
    });
  });

  // tutup notifikasi otomatis
  $$('.alert-success[data-dismiss]').forEach(function (a) {
    setTimeout(function () { a.style.transition = 'opacity .4s'; a.style.opacity = '0'; setTimeout(function () { a.remove(); }, 400); }, 5000);
  });
})();
