(function () {
  'use strict';

  var reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ================= util ================= */
  function $(sel, ctx) { return (ctx || document).querySelector(sel); }
  function $$(sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); }
  function on(el, ev, fn, opt) { if (el) el.addEventListener(ev, fn, opt); }

  /* ================= navbar & to-top ================= */
  var navbar = $('#navbar');
  var toTop = $('#to-top');
  function onScroll() {
    var y = window.scrollY || document.documentElement.scrollTop;
    if (navbar) navbar.classList.toggle('scrolled', y > 12);
    if (toTop) toTop.classList.toggle('show', y > 420);
  }
  on(window, 'scroll', onScroll, { passive: true });
  onScroll();
  on(toTop, 'click', function () {
    window.scrollTo({ top: 0, behavior: reduced ? 'auto' : 'smooth' });
  });

  /* ================= jam live ================= */
  var clock = $('#live-clock');
  if (clock) {
    var lastSec = -1;
    function tick() {
      var d = new Date();
      var s = d.toLocaleTimeString('id-ID', { hour12: false });
      if (s !== clock.textContent) {
        clock.textContent = s;
        if (d.getSeconds() !== lastSec) {
          lastSec = d.getSeconds();
          clock.classList.remove('tick');
          void clock.offsetWidth;
          clock.classList.add('tick');
        }
      }
    }
    tick();
    setInterval(tick, 1000);
  }

  /* ================= tutup flash ================= */
  $$('.flash-close').forEach(function (btn) {
    on(btn, 'click', function () {
      var flash = btn.closest('.flash');
      if (!flash) return;
      flash.classList.add('flash-out');
      setTimeout(function () { flash.remove(); }, 380);
    });
  });
  setTimeout(function () {
    $$('.flash').forEach(function (f) {
      if (f.classList.contains('flash-success') || f.classList.contains('flash-info')) {
        f.classList.add('flash-out');
        setTimeout(function () { f.remove(); }, 400);
      }
    });
  }, 7000);

  /* ================= tahan kirim form sebentar agar transisi terlihat ================= */


  /* ================= reveal on scroll ================= */
  var revealTargets = $$('.card, .choose-card, .paslon-card, .step-card, .section-head, .stat, .filter-bar, .voter-bar, .winner-banner, .receipt, .table-wrap, .admin-head, .steps-item, .bare-head, .empty-state, .form-group, .form-actions, .badge, .chip, .btn, .table tbody tr, .flash, .pilkos-bar, .pilkos-meta, .kop-kicker, .skeleton');
  var revealPending = [];
  var viewportH = window.innerHeight || document.documentElement.clientHeight;
  revealTargets.forEach(function (el) {
    if (!el.classList.contains('reveal')) el.classList.add('reveal');
  });
  revealTargets.forEach(function (el) {
    var idx = 0;
    var p = el.parentElement;
    if (p) {
      var sibs = Array.prototype.filter.call(p.children, function (n) {
        return n.classList && n.classList.contains('reveal');
      });
      var k = sibs.indexOf(el);
      if (k > -1) idx = k;
    }
    if (!el.style.getPropertyValue('--i')) {
      el.style.setProperty('--i', String(Math.min(idx, 8)));
    }
    var r = el.getBoundingClientRect();
    if (r.top < viewportH * 1.05 && r.bottom > -80) {
      el.classList.add('in');
    } else {
      revealPending.push(el);
    }
  });
  if ('IntersectionObserver' in window && !reduced) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (e) {
        if (e.isIntersecting) {
          e.target.classList.add('in');
          io.unobserve(e.target);
        }
      });
    }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
    revealPending.forEach(function (el) { io.observe(el); });
  } else {
    revealTargets.forEach(function (el) { el.classList.add('in'); });
  }
  setTimeout(function () {
    revealPending.forEach(function (el) {
      if (el.classList.contains('in')) return;
      var r = el.getBoundingClientRect();
      if (r.top < (window.innerHeight || 0) * 1.2 && r.bottom > -80) {
        el.classList.add('in');
      }
    });
  }, 900);

  /* ================= stagger baris tabel ================= */
  $$('.table tbody').forEach(function (tb) {
    Array.prototype.forEach.call(tb.rows, function (tr, i) {
      tr.style.setProperty('--ri', String(Math.min(i, 14)));
    });
  });

  /* ================= glow-hover otomatis pada kartu ================= */
  $$('.card:not(.stat):not(.choose-card)').forEach(function (c) {
    if (!c.classList.contains('taped') || c.classList.contains('chart-card')) {
      c.classList.add('glow-hover');
    }
  });

  /* ================= counter angka ================= */
  function animateCount(el) {
    var text = (el.textContent || '').trim();
    var countAttr = el.getAttribute('data-count');
    var raw = countAttr != null && countAttr !== '' ? countAttr : text;
    var m = String(raw).replace(/\s/g, '').match(/([\d.,]+)/);
    if (!m) return;
    var targetStr = m[1];
    var suffix = '';
    var prefix = '';
    if (countAttr == null || countAttr === '') {
      var flat = text.replace(/\s/g, '');
      var idx = flat.indexOf(targetStr);
      prefix = flat.slice(0, idx);
      suffix = flat.slice(idx + targetStr.length);
    } else {
      var sm = text.match(/[^0-9.,\s]+$/);
      if (sm) suffix = sm[0];
    }
    var numStr;
    var decimals = 0;
    if (targetStr.indexOf(',') !== -1) {
      numStr = targetStr.replace(/\./g, '').replace(',', '.');
      decimals = (targetStr.split(',')[1] || '').length;
    } else if ((targetStr.match(/\./g) || []).length === 1) {
      numStr = targetStr;
      decimals = (targetStr.split('.')[1] || '').length;
    } else {
      numStr = targetStr.replace(/\./g, '');
    }
    var target = parseFloat(numStr);
    if (isNaN(target)) return;
    if (reduced) {
      el.textContent = prefix + targetStr + suffix;
      return;
    }
    var dur = 680;
    var start = performance.now();
    function frame(now) {
      var t = Math.min(1, (now - start) / dur);
      var eased = 1 - Math.pow(1 - t, 3);
      var val = target * eased;
      var out;
      if (decimals > 0) {
        out = val.toFixed(decimals).replace('.', ',');
      } else {
        out = String(Math.round(val));
        if (target >= 1000) {
          out = out.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        }
      }
      el.textContent = prefix + out + suffix;
      if (t < 1) requestAnimationFrame(frame);
    }
    requestAnimationFrame(frame);
  }
  var counters = $$('.stat-value, .bar-value strong, .receipt-num');
  if (counters.length) {
    if ('IntersectionObserver' in window) {
      var cio = new IntersectionObserver(function (entries) {
        entries.forEach(function (e) {
          if (e.isIntersecting) {
            animateCount(e.target);
            cio.unobserve(e.target);
          }
        });
      }, { threshold: 0.4 });
      counters.forEach(function (c) { cio.observe(c); });
    } else {
      counters.forEach(animateCount);
    }
  }

  /* ================= grafik batang ================= */
  var bars = $$('.bar-fill[data-width]');
  function fillBars() {
    bars.forEach(function (b, i) {
      b.style.setProperty('--w', b.getAttribute('data-width') + '%');
      if (!reduced) b.style.animationDelay = (i * 80) + 'ms';
      b.classList.add('go');
    });
  }
  if (bars.length) fillBars();

  /* ================= validasi form ================= */
  $$('form[data-validate]').forEach(function (form) {
    on(form, 'submit', function (ev) {
      if (!form.checkValidity()) {
        ev.preventDefault();
        ev.stopPropagation();
        var first = form.querySelector(':invalid');
        if (first) {
          first.focus();
          first.reportValidity();
          if (!reduced) {
            first.classList.remove('shake');
            void first.offsetWidth;
            first.classList.add('shake');
          }
        }
      }
    });
    $$('.input', form).forEach(function (input) {
      on(input, 'input', function () { input.setCustomValidity(''); });
      on(input, 'focus', function () {
        var g = input.closest('.form-group');
        if (g) g.classList.add('focused');
      });
      on(input, 'blur', function () {
        var g = input.closest('.form-group');
        if (g) g.classList.remove('focused');
      });
    });
  });

  $$('form[data-confirm]').forEach(function (form) {
    on(form, 'submit', function (ev) {
      var msg = form.getAttribute('data-confirm') || 'Lanjutkan aksi ini?';
      if (!window.confirm(msg)) ev.preventDefault();
    });
  });

  $$('form[data-select-required]').forEach(function (form) {
    on(form, 'submit', function (ev) {
      if (!form.querySelector('input[name="id_paslon"]:checked')) {
        ev.preventDefault();
        window.alert('Silakan pilih salah satu paslon terlebih dahulu.');
      }
    });
  });

  /* ================= tahan kirim form sebentar agar transisi terlihat ================= */
  $$('form').forEach(function (form) {
    on(form, 'submit', function (ev) {
      if (ev.defaultPrevented || reduced) return;
      if (form.getAttribute('data-wiping') === '1') { ev.preventDefault(); return; }
      if (form.hasAttribute('data-pilih-confirm')) return;
      var submitter = ev.submitter || null;
      ev.preventDefault();
      form.setAttribute('data-wiping', '1');
      setTimeout(function () {
        if (submitter && submitter.name) {
          var h = document.createElement('input');
          h.type = 'hidden';
          h.name = submitter.name;
          h.value = submitter.value;
          form.appendChild(h);
        }
        HTMLFormElement.prototype.submit.call(form);
        form.removeAttribute('data-wiping');
      }, 320);
    });
  });

  /* ================= modal konfirmasi voting ================= */
  function openVoteModal(nomor, nama, onYes) {
    var mask = document.createElement('div');
    mask.className = 'modal-mask';
    mask.innerHTML =
      '<div class="modal-box" role="dialog" aria-modal="true">' +
      '<div class="modal-num">' + nomor + '</div>' +
      '<h3>Pilih nomor ' + nomor + '?</h3>' +
      '<p>' + nama + '<br><strong>Suara tidak dapat diubah.</strong></p>' +
      '<div class="modal-actions">' +
      '<button type="button" class="btn btn-outline" data-no>Batal</button>' +
      '<button type="button" class="btn btn-primary" data-yes>Ya, Pastikan!</button>' +
      '</div></div>';
    document.body.appendChild(mask);
    requestAnimationFrame(function () { mask.classList.add('open'); });
    function close() {
      mask.classList.remove('open');
      setTimeout(function () { mask.remove(); }, 280);
    }
    on($('[data-no]', mask), 'click', close);
    on(mask, 'click', function (e) { if (e.target === mask) close(); });
    on($('[data-yes]', mask), 'click', function () {
      close();
      onYes();
    });
    on(document, 'keydown', function esc(e) {
      if (e.key === 'Escape') { close(); document.removeEventListener('keydown', esc); }
    });
  }

  $$('form[data-pilih-confirm] .choose-btn').forEach(function (btn) {
    on(btn, 'click', function (ev) {
      ev.preventDefault();
      var nomor = btn.getAttribute('data-nomor') || '?';
      var namaEl = btn.querySelector('.choose-names strong');
      var nama = namaEl ? namaEl.textContent.trim() : '';
      if (reduced) {
        if (window.confirm('Anda yakin memilih nomor ' + nomor + '?\nSuara tidak dapat diubah.')) {
          submitWithPick(btn);
        }
        return;
      }
      openVoteModal(nomor, nama, function () {
        btn.classList.add('voting-now');
        var label = btn.querySelector('.choose-pick');
        if (label) label.textContent = 'Mencatat suara\u2026';
        setTimeout(function () { submitWithPick(btn); }, 650);
      });
    });
  });

  // sertakan nilai tombol id_paslon (form.submit() biasa TIDAK membawa nilai tombol)
  function submitWithPick(btn) {
    var form = btn.form;
    if (!form) return;
    if (typeof form.requestSubmit === 'function') {
      form.requestSubmit(btn);
      return;
    }
    var h = document.createElement('input');
    h.type = 'hidden';
    h.name = btn.name;
    h.value = btn.value;
    form.appendChild(h);
    btn.disabled = true;
    form.submit();
  }

  /* ================= filter tabel langsung ================= */
  $$('#q, #cari').forEach(function (input) {
    on(input, 'input', function () {
      var kata = input.value.toLowerCase().trim();
      $$('#tabel-data tbody tr').forEach(function (tr) {
        if (tr.querySelector('td[colspan]')) return;
        tr.style.display = tr.textContent.toLowerCase().indexOf(kata) === -1 ? 'none' : '';
      });
    });
  });

  /* ================= NISN angka saja ================= */
  $$('input#NISN').forEach(function (input) {
    on(input, 'input', function () {
      input.value = input.value.replace(/[^0-9]/g, '').slice(0, 10);
    });
  });

  /* ================= live refresh hasil ================= */
  (function liveHasil() {
    var root = $('[data-live-hasil]');
    if (!root) return;
    var url = root.getAttribute('data-live-hasil');
    var busy = false;
    function apply(data) {
      if (!data || !data.ok) return;
      var total = data.total || 0;
      var totalEl = $('#live-total');
      if (totalEl) totalEl.textContent = total;
      var statMap = {
        pemilih: data.pemilih,
        sudah: data.sudah,
        belum: data.belum,
        part: data.partisipasi
      };
      Object.keys(statMap).forEach(function (k) {
        var el = $('[data-stat="' + k + '"]');
        if (el && statMap[k] != null) {
          el.textContent = statMap[k] + (k === 'part' ? '%' : '');
        }
      });
      data.rekap.forEach(function (r) {
        var row = $('[data-paslon="' + r.id + '"]');
        if (!row) return;
        var fill = $('.bar-fill', row);
        var strong = $('.bar-value strong', row);
        var pct = $('.bar-value .muted', row);
        if (fill) {
          fill.style.setProperty('--w', r.persen + '%');
          fill.classList.toggle('lead', r.lead);
        }
        if (strong) strong.textContent = r.total;
        if (pct) pct.textContent = r.persen + '%';
      });
      root.classList.add('live-pulse');
      setTimeout(function () { root.classList.remove('live-pulse'); }, 900);
    }
    setInterval(function () {
      if (busy || document.hidden) return;
      busy = true;
      fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (data) { apply(data); })
        .catch(function () {})
        .then(function () { busy = false; });
    }, 8000);
  })();

})();
