/* İncirPos Ürünleri — istemci betikleri */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var tl = function (n) { return (Math.round(n * 100) / 100).toLocaleString('tr-TR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ₺'; };
  var dec = function (v) { v = String(v || '').trim(); if (v.indexOf(',') > -1) v = v.replace(/\./g, '').replace(',', '.'); var n = parseFloat(v); return isNaN(n) ? 0 : n; };
  var esc = function (s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  window.IncirTL = tl; window.IncirDec = dec;

  /* Modallar */
  $$('.modal').forEach(function (m) {
    m.addEventListener('click', function (e) { if (e.target === m || e.target.hasAttribute('data-close')) m.classList.remove('open'); });
  });
  /* Sayısal tuş takımları */
  $$('.numpad').forEach(function (np) {
    var keys = ['7', '8', '9', '4', '5', '6', '1', '2', '3', np.hasAttribute('data-int') ? 'C' : ',', '0', '⌫'];
    keys.forEach(function (k) {
      var b = document.createElement('button'); b.type = 'button'; b.textContent = k;
      b.onclick = function () {
        var t = document.getElementById(np.getAttribute('data-target'));
        if (k === '⌫') t.value = t.value.slice(0, -1); else if (k === 'C') t.value = ''; else t.value += k;
        t.dispatchEvent(new Event('input'));
      };
      np.appendChild(b);
    });
  });

  /* Otomatik yenileme: <body data-refresh="30"> ya da [data-refresh] öğesi */
  var rf = $('[data-refresh]');
  if (rf) setTimeout(function () { location.reload(); }, parseInt(rf.getAttribute('data-refresh'), 10) * 1000);

  /* Geri sayım / süre sayaçları: data-start="unix" data-planned="dakika" */
  var timers = $$('[data-start]');
  if (timers.length) {
    var tick = function () {
      var now = Date.now() / 1000;
      timers.forEach(function (el) {
        var st = parseInt(el.getAttribute('data-start'), 10), pl = parseInt(el.getAttribute('data-planned') || '0', 10) * 60;
        var passed = Math.max(0, now - st), left = pl - passed;
        var show = pl ? Math.abs(left) : passed;
        var h = Math.floor(show / 3600), m = Math.floor(show % 3600 / 60), s = Math.floor(show % 60);
        var txt = (h ? h + ':' : '') + String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
        el.querySelector('.timer').textContent = (pl && left < 0 ? '+' : '') + txt;
        el.classList.toggle('late', pl > 0 && left < 0);
      });
    };
    tick(); setInterval(tick, 1000);
  }

  /* Canlı saat */
  var clk = $('#liveClock');
  if (clk) { var ck = function () { clk.textContent = new Date().toLocaleTimeString('tr-TR', { hour: '2-digit', minute: '2-digit', second: '2-digit' }); }; ck(); setInterval(ck, 1000); }

  /* ---------------- POS ---------------- */
  var pos = $('#pos');
  if (pos && window.POS_DATA) {
    var D = window.POS_DATA, cart = [], curCat = '', weigh = pos.getAttribute('data-weigh') === '1', pendingProd = null, payMode = '';
    var grid = $('#posGrid'), lines = $('#posLines'), search = $('#posSearch');
    var renderGrid = function () {
      var q = search.value.trim().toLocaleLowerCase('tr-TR');
      var list = D.products.filter(function (p) { return (!curCat || String(p.c) === curCat) && (!q || p.name.toLocaleLowerCase('tr-TR').indexOf(q) > -1 || (p.b && p.b === q)); });
      grid.innerHTML = list.length ? list.map(function (p) {
        return '<button class="pos-item" style="--c:' + esc(p.col) + '" data-id="' + p.id + '">' + esc(p.name) + '<span>' + tl(p.price) + (p.unit !== 'adet' ? ' <small>/' + esc(p.unit) + '</small>' : '') + '</span></button>';
      }).join('') : '<div class="pos-empty">Ürün bulunamadı. Ürünleri panelden ekleyebilirsiniz.</div>';
    };
    var find = function (id) { for (var i = 0; i < D.products.length; i++) if (D.products[i].id == id) return D.products[i]; return null; };
    var totals = function () {
      var sub = cart.reduce(function (a, l) { return a + Math.round(l.p.price * l.qty * 100) / 100; }, 0);
      var disc = Math.min(dec($('#posDisc').value), sub);
      return { sub: sub, disc: disc, tot: Math.round((sub - disc) * 100) / 100 };
    };
    var renderCart = function () {
      if (!cart.length) lines.innerHTML = '<div class="pos-empty">Sepet boş.<br><small>Ürünlere dokunarak ekleyin.</small></div>';
      else lines.innerHTML = cart.map(function (l, i) {
        var step = l.p.unit === 'adet' || l.p.unit === 'porsiyon' ? 1 : 0.1;
        return '<div class="pos-line"><div><b>' + esc(l.p.name) + '</b><small class="muted">' + tl(l.p.price) + ' / ' + esc(l.p.unit) + '</small></div>' +
          '<div class="qty"><button data-i="' + i + '" data-d="-' + step + '">−</button><input data-i="' + i + '" value="' + String(l.qty).replace('.', ',') + '"><button data-i="' + i + '" data-d="' + step + '">+</button></div>' +
          '<b>' + tl(l.p.price * l.qty) + '</b></div>';
      }).join('');
      var t = totals();
      $('#posSub').textContent = tl(t.sub); $('#posTot').textContent = tl(t.tot);
    };
    var add = function (p, qty) {
      var ex = cart.filter(function (l) { return l.p.id === p.id; })[0];
      if (ex && (p.unit === 'adet' || p.unit === 'porsiyon')) ex.qty = Math.round((ex.qty + qty) * 1000) / 1000;
      else cart.push({ p: p, qty: qty });
      renderCart();
    };
    var askQty = function (p) {
      pendingProd = p;
      $('#mQtyT').textContent = p.name; $('#mQtyS').textContent = tl(p.price) + ' / ' + p.unit + ' — miktarı girin (' + p.unit + ')';
      $('#mQtyV').value = ''; $('#mQty').classList.add('open'); setTimeout(function () { $('#mQtyV').focus(); }, 50);
    };
    grid.addEventListener('click', function (e) {
      var b = e.target.closest('.pos-item'); if (!b) return;
      var p = find(b.getAttribute('data-id'));
      if (weigh && p.unit !== 'adet' && p.unit !== 'porsiyon') askQty(p); else add(p, 1);
    });
    $('#mQtyOk').onclick = function () { var v = dec($('#mQtyV').value); if (v > 0 && pendingProd) add(pendingProd, Math.round(v * 1000) / 1000); $('#mQty').classList.remove('open'); };
    $('#mQtyV').addEventListener('keydown', function (e) { if (e.key === 'Enter') $('#mQtyOk').click(); });
    $('#posCats').addEventListener('click', function (e) {
      var b = e.target.closest('button'); if (!b) return;
      $$('#posCats button').forEach(function (x) { x.classList.remove('on'); }); b.classList.add('on');
      curCat = b.getAttribute('data-c'); renderGrid();
    });
    search.addEventListener('input', renderGrid);
    search.addEventListener('keydown', function (e) {
      if (e.key !== 'Enter') return;
      e.preventDefault();
      var v = search.value.trim();
      var m = D.products.filter(function (p) { return p.b && p.b === v; })[0];
      if (!m) { var vis = $$('.pos-item', grid); if (vis.length === 1) m = find(vis[0].getAttribute('data-id')); }
      if (m) { if (weigh && m.unit !== 'adet' && m.unit !== 'porsiyon') askQty(m); else add(m, 1); search.value = ''; renderGrid(); }
    });
    lines.addEventListener('click', function (e) {
      var b = e.target.closest('button[data-d]'); if (!b) return;
      var i = +b.getAttribute('data-i'), l = cart[i];
      l.qty = Math.round((l.qty + parseFloat(b.getAttribute('data-d'))) * 1000) / 1000;
      if (l.qty <= 0) cart.splice(i, 1);
      renderCart();
    });
    lines.addEventListener('change', function (e) {
      if (!e.target.matches('input[data-i]')) return;
      var i = +e.target.getAttribute('data-i'), v = dec(e.target.value);
      if (v <= 0) cart.splice(i, 1); else cart[i].qty = Math.round(v * 1000) / 1000;
      renderCart();
    });
    $('#posDisc').addEventListener('input', renderCart);
    $('#posClear').onclick = function () { if (!cart.length || confirm('Sepet temizlensin mi?')) { cart = []; $('#posDisc').value = ''; renderCart(); } };

    var save = function (payment, cash) {
      var fd = new FormData();
      fd.append('_csrf', D.csrf); fd.append('act', 'save'); fd.append('payment', payment); fd.append('cash', cash || 0);
      fd.append('discount', $('#posDisc').value || '0');
      fd.append('items', JSON.stringify(cart.map(function (l) { return { id: l.p.id, qty: l.qty }; })));
      $$('.pos-pay button, #mPayOk').forEach(function (b) { b.disabled = true; });
      fetch(D.url, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) {
        $$('.pos-pay button, #mPayOk').forEach(function (b) { b.disabled = false; });
        if (!j.ok) { alert(j.msg || 'Kaydedilemedi'); return; }
        cart = []; $('#posDisc').value = ''; renderCart();
        $('#mPay').classList.remove('open');
        $('#mDoneT').textContent = j.no + ' · ' + tl(j.total);
        $('#mDoneP').href = j.receipt;
        $('#mDone').classList.add('open');
      }).catch(function () { $$('.pos-pay button, #mPayOk').forEach(function (b) { b.disabled = false; }); alert('Bağlantı hatası. Tekrar deneyin.'); });
    };
    var payCalc = function () {
      var t = totals().tot, v = dec($('#mPayV').value);
      if (payMode === 'nakit') { $('#mPayR').textContent = tl(Math.max(0, v - t)); }
      else { $('#mPayR').textContent = tl(Math.max(0, t - v)); }
    };
    $('#mPayV').addEventListener('input', payCalc);
    $$('.pos-pay button').forEach(function (b) {
      b.onclick = function () {
        if (!cart.length) { alert('Sepet boş.'); return; }
        payMode = b.getAttribute('data-pay');
        var t = totals().tot;
        if (payMode === 'kart') { if (confirm('Kredi kartı ile ' + tl(t) + ' tahsil edildi mi?')) save('kart', 0); return; }
        $('#mPayT').textContent = payMode === 'nakit' ? 'Nakit ödeme' : 'Karma ödeme';
        $('#mPayL').textContent = payMode === 'nakit' ? 'Alınan nakit' : 'Nakit kısmı';
        $('#mPayRL').textContent = payMode === 'nakit' ? 'Para üstü' : 'Karttan çekilecek';
        $('#mPayTot').textContent = tl(t); $('#mPayV').value = ''; payCalc();
        $('#mPay').classList.add('open'); setTimeout(function () { $('#mPayV').focus(); }, 50);
      };
    });
    $('#mPayOk').onclick = function () {
      var t = totals().tot, v = dec($('#mPayV').value);
      if (payMode === 'nakit') { if (v && v < t) { alert('Alınan tutar toplamdan az.'); return; } save('nakit', t); }
      else { if (v <= 0 || v >= t) { alert('Nakit kısmı 0 ile toplam arasında olmalı.'); return; } save('karma', v); }
    };
    $('#mPayV').addEventListener('keydown', function (e) { if (e.key === 'Enter') $('#mPayOk').click(); });
    renderGrid(); renderCart();
  }

  /* PIN ekranı (puantaj kiosk / kurye) */
  var pin = $('[data-pin]');
  if (pin) {
    var inp = $('input[name=pin]', pin), dots = $$('.pin-dots i', pin), max = dots.length;
    var paint = function () { dots.forEach(function (d, i) { d.classList.toggle('f', i < inp.value.length); }); };
    $$('.numpad button', pin).forEach(function (b) {
      b.addEventListener('click', function () { setTimeout(function () { inp.value = inp.value.replace(/[^0-9]/g, '').slice(0, max); paint(); }, 0); });
    });
  }
})();
