(function () {
  var cfg = window.PAY;
  var btn = document.getElementById('payBtn');
  var err = document.getElementById('payError');
  if (!cfg || !btn) return;
  var T = window.I18N || {};
  var t = function (key, rep) {
    return String(T[key] || key).replace(/:(\w+)/g, function (m, k) { return rep && k in rep ? rep[k] : m; });
  };
  var radios = Array.prototype.slice.call(document.querySelectorAll('input[name="method"]'));
  var picked = function () { return radios.filter(function (r) { return r.checked; })[0]; };
  var busy = false;

  function label() {
    var r = picked();
    btn.textContent = r ? t('Bayar :amount dengan :method', { amount: cfg.amount, method: r.dataset.short }) : t('Pilih cara bayar');
    btn.disabled = !r;
  }

  function reset() {
    busy = false;
    label();
  }

  function fail(message) {
    err.textContent = message;
    err.hidden = false;
    reset();
  }

  radios.forEach(function (r) {
    r.addEventListener('change', function () { err.hidden = true; label(); });
  });

  btn.addEventListener('click', function () {
    var r = picked();
    if (busy || !r) return;
    busy = true;
    btn.disabled = true;
    btn.textContent = t('Memproses');
    err.hidden = true;
    fetch(cfg.url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': cfg.csrf },
      body: JSON.stringify({ t: cfg.t, method: r.value })
    }).then(function (res) {
      return res.json().catch(function () { return {}; }).then(function (body) { return { ok: res.ok, status: res.status, body: body }; });
    }).then(function (out) {
      if (out.body.reload) { location.reload(); return; }
      if (out.status === 419) { fail(t('Halaman sudah terlalu lama dibuka. Muat ulang halaman lalu coba lagi.')); return; }
      if (!out.ok || !out.body.token || !window.snap) {
        fail(out.body.message || t('Pembayaran sedang bermasalah. Coba lagi beberapa saat lagi.'));
        return;
      }
      window.snap.pay(out.body.token, {
        onSuccess: function () { location.reload(); },
        onPending: function () { location.reload(); },
        onError: function () { location.reload(); },
        onClose: reset
      });
    }).catch(function () {
      fail(t('Gagal terhubung, cek koneksi internet.'));
    });
  });

  var d = document.getElementById('deadline');
  var bar = document.getElementById('holdBar');
  if (d && d.dataset.at) {
    var end = new Date(d.dataset.at).getTime();
    var total = Number(d.dataset.total) || 900;
    var tick = function () {
      var left = Math.max(0, Math.round((end - Date.now()) / 1000));
      d.textContent = Math.floor(left / 60) + ':' + String(left % 60).padStart(2, '0');
      if (bar) bar.style.width = Math.min(100, (left / total) * 100) + '%';
      d.classList.toggle('low', left <= 120);
      if (left === 0) { location.reload(); return; }
      setTimeout(tick, 1000);
    };
    tick();
  }

  setInterval(function () {
    if (document.querySelector('iframe[id^="snap"]')) return;
    fetch(location.href, { headers: { Accept: 'text/html' }, cache: 'no-store' })
      .then(function (r) { return r.text(); })
      .then(function (html) {
        var m = /data-order-status="(\w+)"/.exec(html);
        if (m && m[1] !== 'pending') location.reload();
      })
      .catch(function () {});
  }, 15000);

  label();
})();
