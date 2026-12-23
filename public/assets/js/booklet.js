(function () {
  var cfg = window.BOOKLET;
  var src = document.getElementById('bkSource');
  var out = document.getElementById('bkOut');
  if (!cfg || !src || !out) return;
  var brand = src.getAttribute('data-brand') || '';
  var glyphTpl = document.getElementById('bkGlyph');
  var glyph = glyphTpl ? glyphTpl.innerHTML : '';

  function page(tone) {
    var p = document.createElement('section');
    p.className = 'pg tone-' + (tone || 'alt');
    var deco = document.createElement('div');
    deco.className = 'pg-frame';
    deco.innerHTML = '<i class="fg t">' + glyph + '</i>';
    p.appendChild(deco);
    var bg = document.createElement('div');
    bg.className = 'pg-deco';
    p.insertBefore(bg, deco);
    var body = document.createElement('div');
    body.className = 'pg-body';
    p.appendChild(body);
    return p;
  }

  var dense = {};
  var tries = 0;
  var stuck = {};

  function run() {
    var stage = document.createElement('div');
    stage.className = 'bk-stage';
    document.body.appendChild(stage);

    var pages = [];
    var cur = null;
    var tone = 'alt';
    var chapter = 0;
    var sec = 0;
    var open = function (t) { tone = t || tone; cur = page(tone); stage.appendChild(cur); pages.push(cur); return cur; };
    var body = function () { return cur.querySelector('.pg-body'); };
    var fits = function () { var b = body(); return b.scrollHeight <= b.clientHeight + 1; };
    var extra = function (from, cls, text) {
      var n = document.createElement('div');
      n.className = 'blk ' + cls;
      n.setAttribute('data-s', from.getAttribute('data-s'));
      ['dense', 'denser', 'densest'].forEach(function (c) { if (from.classList.contains(c)) n.classList.add(c); });
      var p = document.createElement('p');
      p.textContent = text;
      n.appendChild(p);
      return n;
    };
    var split = function (node) {
      if (!node.classList.contains('para') || node.classList.contains('lead') || node.classList.contains('sub')) return false;
      var before = node.previousElementSibling;
      if (before && before.classList.contains('sub')) return false;
      var p = node.querySelector('p');
      var text = p ? p.textContent : '';
      var parts = text.match(/[^.!?]+[.!?]+["\u201d\u2019)]*\s*|[^.!?]+$/g) || [];
      if (parts.length < 2) return false;
      for (var k = parts.length - 1; k >= 1; k--) {
        var keep = parts.slice(0, k).join('').trim();
        var rest = parts.slice(k).join('').trim();
        if (keep.length < 180 || rest.length < 120) continue;
        p.textContent = keep;
        if (fits()) {
          var tail = extra(node, node.className.replace(/\bblk\b|\bgap\b|\bdense\w*\b/g, '').trim() + ' cont', parts.slice(k).join('').trim());
          place(tail);
          return true;
        }
      }
      p.textContent = text;
      return false;
    };
    var squeeze = function (node) {
      if (!node.classList.contains('person')) return;
      if (node.classList.contains('wide') && !node.classList.contains('landscape')) node.classList.remove('wide');
      ['tight', 'snug', 'tighter', 'snugger'].forEach(function (c) { if (!fits()) node.classList.add(c); });
      if (fits()) return;
      var spill = [];
      var ps = node.querySelectorAll('.pt p');
      for (var i = ps.length - 1; i >= 1 && !fits(); i--) {
        spill.unshift(ps[i].textContent);
        ps[i].remove();
      }
      if (!spill.length) return;
      var parts = spill[0].match(/[^.!?]+[.!?]+["\u201d\u2019)]*\s*|[^.!?]+$/g) || [];
      var pt = node.querySelector('.pt');
      for (var k = parts.length - 1; k >= 1; k--) {
        var np = document.createElement('p');
        np.textContent = parts.slice(0, k).join('').trim();
        pt.appendChild(np);
        if (fits()) { spill[0] = parts.slice(k).join('').trim(); break; }
        np.remove();
      }
      var head = null;
      for (var h = node.previousElementSibling; h; h = h.previousElementSibling) {
        if (h.classList.contains('h')) { head = h.querySelector('h2'); break; }
      }
      var label = extra(node, 'para sub keep cont-h', (head ? head.textContent.trim() + ' ' : '') + '(' + cfg.cont + ')');
      place(label);
      spill.forEach(function (t) { place(extra(node, 'para bio-more', t)); });
    };
    var place = function (node) {
      if (!cur) open();
      body().appendChild(node);
      if (fits()) return;
      if (body().children.length > 1 && split(node)) return;
      var moved = [node];
      body().removeChild(node);
      node.classList.remove('gap');
      var prev = body().lastElementChild;
      while (prev && prev.classList.contains('keep') && body().children.length > 1) {
        moved.unshift(prev);
        body().removeChild(prev);
        prev = body().lastElementChild;
      }
      var head = body().lastElementChild;
      if (head && head.classList.contains('h')) {
        moved.unshift(head);
        body().removeChild(head);
        head.classList.remove('gap');
        if (!body().children.length) { stage.removeChild(cur); pages.pop(); }
      }
      open();
      moved.forEach(function (n) { body().appendChild(n); });
      if (fits()) return;
      if (node.classList.contains('person')) squeeze(node);
      else split(node);
    };

    Array.prototype.forEach.call(src.children, function (el) {
      var node = el.cloneNode(true);
      if (el.hasAttribute('data-fixed')) {
        stage.appendChild(node);
        pages.push(node);
        cur = null;
        return;
      }
      var t = el.getAttribute('data-tone');
      if (el.hasAttribute('data-new')) sec++;
      node.setAttribute('data-s', sec);
      if (dense[sec] && !el.hasAttribute('data-new')) node.classList.add(['dense', 'denser', 'densest'][dense[sec] - 1]);
      if (el.hasAttribute('data-new')) {
        chapter++;
        var no = node.querySelector('.h-no');
        if (no) no.textContent = String(chapter).padStart(2, '0');
        if (!cur || t !== tone || (el.hasAttribute('data-break') && body().children.length)) open(t);
        else if (body().children.length) {
          var b = body();
          var used = b.lastElementChild.offsetTop + b.lastElementChild.offsetHeight;
          if (used > b.clientHeight * 0.62) open(t);
          else node.classList.add('gap');
        }
      } else if (el.hasAttribute('data-cont')) {
        var cn = node.querySelector('.h-no');
        if (cn) cn.textContent = String(chapter).padStart(2, '0');
        if (!cur || body().children.length) open(t);
      } else if (!cur) open();
      place(node);
    });

    if (tries < 6) {
      var again = false;
      pages.forEach(function (p, i) {
        var b = p.querySelector('.pg-body');
        if (!b || !b.children.length || b.firstElementChild.classList.contains('h')) return;
        var used = b.lastElementChild.offsetTop + b.lastElementChild.offsetHeight;
        var s = b.firstElementChild.getAttribute('data-s');
        var ids = {};
        Array.prototype.forEach.call(b.children, function (c) { ids[c.getAttribute('data-s')] = true; });
        if (used >= b.clientHeight * 0.42 || Object.keys(ids).length !== 1 || stuck[s]) return;
        if ((dense[s] || 0) < 3) dense[s] = (dense[s] || 0) + 1;
        else { dense[s] = 0; stuck[s] = true; }
        again = true;
      });
      if (again) {
        tries++;
        stage.remove();
        return run();
      }
    }

    var print = cfg.size === 'a5';
    var last = cfg.back && pages.length && pages[pages.length - 1].hasAttribute('data-last') ? pages.pop() : null;
    var pad = print ? (4 - ((pages.length + (last ? 1 : 0)) % 4)) % 4 : 0;
    for (var i = 0; i < pad; i++) {
      var blank = page('alt');
      blank.classList.add('blank');
      blank.querySelector('.pg-body').innerHTML = '<p class="blank-t">' + cfg.blank + '</p><div class="lines"></div>';
      pages.push(blank);
    }
    if (last) pages.push(last);

    pages.forEach(function (p, i) {
      if (p.hasAttribute('data-fixed')) return;
      var f = document.createElement('div');
      f.className = 'pg-foot';
      f.innerHTML = '<span></span><b></b><span></span>';
      f.children[i % 2 ? 2 : 0].textContent = brand;
      f.children[1].textContent = String(i + 1).padStart(2, '0');
      p.appendChild(f);
      var first = p.querySelector('.pg-body > .blk.h:first-child');
      if (first) p.classList.add('opener');
    });

    out.innerHTML = '';
    if (print) {
      var n = pages.length;
      for (var s = 0; s < n / 4; s++) {
        [[n - 1 - 2 * s, 2 * s], [2 * s + 1, n - 2 - 2 * s]].forEach(function (pair) {
          var sheet = document.createElement('div');
          sheet.className = 'sheet';
          pair.forEach(function (idx) { sheet.appendChild(pages[idx]); });
          out.appendChild(sheet);
        });
      }
    } else if (cfg.size === 'a4') {
      pages.forEach(function (p) {
        var a4 = document.createElement('div');
        a4.className = 'a4';
        a4.appendChild(p);
        out.appendChild(a4);
      });
    } else {
      pages.forEach(function (p) { out.appendChild(p); });
    }
    stage.remove();
    var info = document.getElementById('bkCount');
    if (info) info.textContent = cfg.pages.replace(':n', pages.length) + (print ? ', ' + cfg.sheets.replace(':n', pages.length / 4) : '');
    document.body.classList.add('ready');
  }

  var images = function () {
    var list = Array.prototype.slice.call(src.querySelectorAll('img'));
    return Promise.all(list.map(function (img) {
      if (img.complete && img.naturalWidth) return null;
      return new Promise(function (done) {
        var pre = new Image();
        pre.onload = pre.onerror = done;
        pre.src = img.currentSrc || img.src;
        setTimeout(done, 10000);
      });
    }));
  };
  var fonts = document.fonts && document.fonts.ready ? document.fonts.ready : Promise.resolve();
  Promise.all([fonts, images()]).then(function () { setTimeout(run, 50); });
})();
