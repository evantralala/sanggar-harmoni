(function () {
  var cfg = window.TICKET;
  var map = document.getElementById('seatMap');
  var form = document.getElementById('orderForm');
  if (!cfg || !map || !form) return;

  var inputs = document.getElementById('seatInputs');
  var barSeats = document.getElementById('barSeats');
  var barTotal = document.getElementById('barTotal');
  var submit = document.getElementById('submitBtn');
  var bar = document.getElementById('bar');
  var selected = [];

  function rupiah(n) {
    return 'Rp' + String(n).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  }

  function render() {
    inputs.innerHTML = '';
    var total = 0;
    selected.forEach(function (id) {
      var el = map.querySelector('[data-seat="' + id + '"]');
      var cat = cfg.cats[el.dataset.cat];
      total += cat ? cat.price : 0;
      var i = document.createElement('input');
      i.type = 'hidden';
      i.name = 'seats[]';
      i.value = id;
      inputs.appendChild(i);
    });
    map.querySelectorAll('.seat.on').forEach(function (el) {
      if (selected.indexOf(el.dataset.seat) < 0) { el.classList.remove('on'); el.setAttribute('aria-pressed', 'false'); }
    });
    selected.forEach(function (id) {
      var el = map.querySelector('[data-seat="' + id + '"]');
      el.classList.add('on');
      el.setAttribute('aria-pressed', 'true');
    });
    if (selected.length) {
      barSeats.textContent = selected.length + ' kursi: ' + selected.join(', ');
      barTotal.textContent = cfg.paid ? rupiah(total) : 'Gratis';
    } else {
      barSeats.textContent = 'Belum ada kursi';
      barTotal.textContent = 'Maksimal ' + cfg.max + ' kursi';
    }
    submit.disabled = selected.length === 0;
    bar.classList.toggle('has', selected.length > 0);
  }

  function flash(msg) {
    var old = barTotal.textContent;
    barTotal.textContent = msg;
    barTotal.classList.add('warn');
    setTimeout(function () { barTotal.classList.remove('warn'); render(); }, 1600);
  }

  map.addEventListener('click', function (e) {
    var el = e.target.closest('.seat[data-seat]');
    if (!el || el.disabled) return;
    var id = el.dataset.seat;
    var at = selected.indexOf(id);
    if (at >= 0) {
      selected.splice(at, 1);
    } else {
      if (selected.length >= cfg.max) { flash('Maksimal ' + cfg.max + ' kursi'); return; }
      selected.push(id);
    }
    render();
  });

  form.addEventListener('submit', function (e) {
    if (!selected.length) { e.preventDefault(); return; }
    if (!form.checkValidity()) {
      e.preventDefault();
      var bad = form.querySelector(':invalid');
      document.getElementById('buyer').scrollIntoView({ behavior: 'smooth', block: 'start' });
      setTimeout(function () { if (bad) { bad.focus(); form.reportValidity(); } }, 350);
      return;
    }
    submit.disabled = true;
    submit.textContent = 'Memproses';
  });

  (cfg.selected || []).forEach(function (id) {
    var el = map.querySelector('[data-seat="' + id + '"]');
    if (el && !el.disabled && selected.length < cfg.max) selected.push(id);
  });
  render();
})();
