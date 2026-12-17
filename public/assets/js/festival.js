(function () {
  var cfg = window.FESTIVAL;
  var form = document.getElementById('festivalForm');
  if (!cfg || !form) return;
  var T = window.I18N || {};
  var t = function (key, rep) {
    return String(T[key] || key).replace(/:(\w+)/g, function (m, k) { return rep && k in rep ? rep[k] : m; });
  };
  var barCount = document.getElementById('barCount');
  var barDetail = document.getElementById('barDetail');
  var submit = document.getElementById('submitBtn');
  var inputs = Array.prototype.slice.call(form.querySelectorAll('.fx-step input'));

  function rupiah(n) {
    return 'Rp' + String(n).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  }

  function key(input) {
    return input.closest('.fx-cat').dataset.cat;
  }

  function total() {
    return inputs.reduce(function (s, i) { return s + (parseInt(i.value, 10) || 0); }, 0);
  }

  function clamp(input) {
    var c = cfg.cats[key(input)];
    var others = total() - (parseInt(input.value, 10) || 0);
    var max = Math.max(0, Math.min(c.left, cfg.max - others));
    var v = Math.max(0, Math.min(parseInt(input.value, 10) || 0, max));
    input.value = v;
  }

  function render() {
    var count = 0, sum = 0, parts = [];
    inputs.forEach(function (i) {
      var n = parseInt(i.value, 10) || 0;
      var c = cfg.cats[key(i)];
      if (n > 0) { parts.push(c.label + ' x' + n); count += n; sum += n * c.price; }
      var others = total() - n;
      var wrap = i.closest('.fx-step');
      wrap.querySelector('.fx-minus').disabled = n <= 0;
      wrap.querySelector('.fx-plus').disabled = n >= Math.min(c.left, cfg.max - others);
    });
    barCount.textContent = count ? t(':n tiket', { n: count }) + (cfg.paid ? ', ' + rupiah(sum) : '') : t('Belum ada tiket');
    barDetail.textContent = parts.join(', ');
    submit.disabled = count === 0;
  }

  inputs.forEach(function (i) {
    var wrap = i.closest('.fx-step');
    wrap.querySelector('.fx-minus').addEventListener('click', function () { i.value = (parseInt(i.value, 10) || 0) - 1; clamp(i); render(); });
    wrap.querySelector('.fx-plus').addEventListener('click', function () { i.value = (parseInt(i.value, 10) || 0) + 1; clamp(i); render(); });
    i.addEventListener('input', function () { clamp(i); render(); });
  });

  form.addEventListener('submit', function (e) {
    if (total() === 0) { e.preventDefault(); return; }
    submit.disabled = true;
    submit.textContent = t('Memproses');
  });

  render();
})();
