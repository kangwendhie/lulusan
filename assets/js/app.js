/* Pengumuman Kelulusan: hitung mundur, jam server, confetti */
(function () {
  'use strict';

  var pad = function (n) { return (n < 10 ? '0' : '') + n; };

  /* ---------- jam server di pojok kanan atas ---------- */
  var clock = document.querySelector('[data-clock]');
  if (clock) {
    var cText = clock.querySelector('[data-clock-text]');
    var hms = cText.textContent.split(':').map(Number);
    var shownSec = hms[0] * 3600 + hms[1] * 60 + hms[2];
    var loadedAt = Date.now();
    // mulai dari jam server saat halaman dimuat, lalu tambah waktu yang berjalan
    setInterval(function () {
      var s = (shownSec + Math.floor((Date.now() - loadedAt) / 1000)) % 86400;
      cText.textContent = pad(Math.floor(s / 3600)) + ':' + pad(Math.floor(s / 60) % 60) + ':' + pad(s % 60);
    }, 1000);
  }

  /* ---------- hitung mundur ---------- */
  var cd = document.querySelector('[data-countdown]');
  if (cd) {
    var target = Number(cd.getAttribute('data-target'));
    var offset = Number(cd.getAttribute('data-now')) - Date.now(); // selisih jam server vs perangkat
    var statusUrl = cd.getAttribute('data-status-url');
    var els = {};
    ['d', 'h', 'm', 's'].forEach(function (k) { els[k] = cd.querySelector('[data-unit="' + k + '"]'); });
    var opening = document.querySelector('[data-opening]');
    var done = false;

    var set = function (k, v) {
      var t = pad(v);
      if (els[k] && els[k].textContent !== t) {
        els[k].textContent = t;
        els[k].classList.remove('tick');
        void els[k].offsetWidth;
        els[k].classList.add('tick');
      }
    };

    var poll = function () {
      if (!statusUrl) { location.reload(); return; }
      fetch(statusUrl, { cache: 'no-store', credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (j) {
          if (j && j.state && j.state !== 'belum') {
            location.reload();
          } else {
            if (j && j.open && j.now) {
              target = j.open;
              offset = j.now - Date.now();
            }
            setTimeout(poll, 2000 + Math.random() * 2000);
          }
        })
        .catch(function () { setTimeout(poll, 3000 + Math.random() * 3000); });
    };

    var tick = function () {
      if (!target) { return; }
      var diff = Math.max(0, Math.floor((target - (Date.now() + offset)) / 1000));
      set('d', Math.floor(diff / 86400));
      set('h', Math.floor(diff % 86400 / 3600));
      set('m', Math.floor(diff % 3600 / 60));
      set('s', diff % 60);
      if (diff <= 0 && !done) {
        done = true;
        if (opening) { opening.hidden = false; }
        // sebar sedikit waktu muat ulang agar server tidak diserbu bersamaan
        setTimeout(poll, 400 + Math.random() * 1600);
        return;
      }
      if (!done) { setTimeout(tick, 1000 - ((Date.now() + offset) % 1000) + 10); }
    };
    tick();
  }

  /* ---------- tombol kirim ---------- */
  var form = document.querySelector('[data-check-form]');
  if (form) {
    form.addEventListener('submit', function (ev) {
      var nomor = form.querySelector('[name="nomor"]');
      if (nomor && nomor.value.trim() === '') {
        ev.preventDefault();
        nomor.focus();
        return;
      }
      var btn = form.querySelector('[data-submit]');
      if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner"></span> <span>Memeriksa…</span>';
      }
    });
  }

  /* ---------- tampilkan/sembunyikan password ---------- */
  Array.prototype.forEach.call(document.querySelectorAll('[data-pw-toggle]'), function (btn) {
    var inp = btn.parentNode.querySelector('[data-password]');
    btn.addEventListener('click', function () {
      var show = inp.type === 'password';
      inp.type = show ? 'text' : 'password';
      btn.classList.toggle('on', show);
      btn.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
      inp.focus();
    });
  });

  /* ---------- confetti ---------- */
  var celebrate = document.querySelector('[data-confetti]');
  var canvas = document.querySelector('canvas.confetti');
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (celebrate && canvas && canvas.getContext && !reduce) {
    var ctx = canvas.getContext('2d');
    var dpr = Math.min(window.devicePixelRatio || 1, 2);
    var W, H;
    var resize = function () {
      W = window.innerWidth; H = window.innerHeight;
      canvas.width = W * dpr; canvas.height = H * dpr;
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    };
    resize();
    window.addEventListener('resize', resize);
    var css = getComputedStyle(document.body);
    var colors = [css.getPropertyValue('--c1'), css.getPropertyValue('--c2'), css.getPropertyValue('--c3'), '#34d399', '#fbbf24', '#ffffff', '#f472b6']
      .map(function (c) { return c.trim() || '#ffffff'; });
    var parts = [];
    var burst = function (x, y, n, spread) {
      for (var i = 0; i < n; i++) {
        var a = (-Math.PI / 2) + (Math.random() - .5) * spread;
        var v = 7 + Math.random() * 9;
        parts.push({
          x: x, y: y,
          vx: Math.cos(a) * v, vy: Math.sin(a) * v,
          w: 6 + Math.random() * 6, h: 8 + Math.random() * 10,
          r: Math.random() * Math.PI, vr: (Math.random() - .5) * .3,
          c: colors[(Math.random() * colors.length) | 0],
          life: 0, max: 160 + Math.random() * 90,
          round: Math.random() < .25
        });
      }
    };
    var start = performance.now();
    burst(W * .15, H * .75, 90, 1.3);
    burst(W * .85, H * .75, 90, 1.3);
    setTimeout(function () { burst(W * .5, H * .55, 120, 2.2); }, 450);
    setTimeout(function () { burst(W * .3, H * .8, 60, 1.2); burst(W * .7, H * .8, 60, 1.2); }, 1200);
    var frame = function (t) {
      ctx.clearRect(0, 0, W, H);
      for (var i = parts.length - 1; i >= 0; i--) {
        var p = parts[i];
        p.life++;
        p.vx *= .985; p.vy = p.vy * .985 + .22;
        p.x += p.vx + Math.sin(p.life / 12) * .6; p.y += p.vy; p.r += p.vr;
        var alpha = Math.max(0, 1 - p.life / p.max);
        if (alpha <= 0 || p.y > H + 40) { parts.splice(i, 1); continue; }
        ctx.save();
        ctx.globalAlpha = alpha;
        ctx.translate(p.x, p.y);
        ctx.rotate(p.r);
        ctx.fillStyle = p.c;
        if (p.round) {
          ctx.beginPath(); ctx.arc(0, 0, p.w / 2, 0, Math.PI * 2); ctx.fill();
        } else {
          ctx.fillRect(-p.w / 2, -p.h / 2, p.w, p.h * Math.abs(Math.cos(p.life / 8)) + 2);
        }
        ctx.restore();
      }
      if (parts.length || t - start < 1500) {
        requestAnimationFrame(frame);
      } else {
        ctx.clearRect(0, 0, W, H);
      }
    };
    requestAnimationFrame(frame);
  }
})();
