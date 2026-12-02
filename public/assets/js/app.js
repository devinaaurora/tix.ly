/* tix.ly, interaksi ringan tanpa framework */
(function () {
  'use strict';

  const rupiah = (n) => n <= 0 ? 'Gratis' : 'Rp' + Math.round(n).toLocaleString('id-ID');
  window.TIXLY = {
    rupiah,
    csrf() {
      return {
        header: document.querySelector('meta[name="csrf-header"]').content,
        hash: document.querySelector('meta[name="csrf-hash"]').content,
      };
    },
    setCsrf(hash) { if (hash) document.querySelector('meta[name="csrf-hash"]').content = hash; },
  };

  // Konfirmasi sebelum aksi penting (hapus, batal, refund)
  document.addEventListener('submit', (e) => {
    const msg = e.target.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) e.preventDefault();
  });

  // Stepper jumlah tiket + ringkasan langsung (halaman detail acara)
  const picker = document.querySelector('[data-ticket-picker]');
  if (picker) {
    const fee = parseFloat(picker.dataset.fee || '0');
    const btn = document.querySelector('[data-checkout-btn]');
    const update = () => {
      let qty = 0, sub = 0;
      picker.querySelectorAll('[data-ticket]').forEach((row) => {
        const input = row.querySelector('input');
        const q = parseInt(input.value || '0', 10);
        qty += q; sub += q * parseFloat(row.dataset.price);
        row.classList.toggle('selected', q > 0);
      });
      const total = sub > 0 ? sub + fee : 0;
      document.querySelectorAll('[data-sum-qty]').forEach((el) => el.textContent = qty);
      document.querySelectorAll('[data-sum-sub]').forEach((el) => el.textContent = qty ? rupiah(sub) : '-');
      document.querySelectorAll('[data-sum-fee]').forEach((el) => el.textContent = sub > 0 ? rupiah(fee) : 'Rp0');
      document.querySelectorAll('[data-sum-total]').forEach((el) => el.textContent = qty ? rupiah(total) : 'Rp0');
      if (btn) btn.disabled = qty === 0;
    };
    picker.querySelectorAll('[data-ticket]').forEach((row) => {
      const input = row.querySelector('input');
      const max = parseInt(input.max || '0', 10);
      row.querySelectorAll('[data-step]').forEach((b) => b.addEventListener('click', () => {
        let v = parseInt(input.value || '0', 10) + parseInt(b.dataset.step, 10);
        input.value = Math.max(0, Math.min(max, v));
        update();
      }));
      input.addEventListener('input', () => { input.value = Math.max(0, Math.min(max, parseInt(input.value || '0', 10) || 0)); update(); });
    });
    update();
  }

  // Hitung mundur batas pembayaran
  document.querySelectorAll('[data-countdown]').forEach((el) => {
    const end = new Date(el.dataset.countdown).getTime();
    const tick = () => {
      const d = Math.max(0, end - Date.now());
      const m = Math.floor(d / 60000), s = Math.floor((d % 60000) / 1000);
      el.textContent = String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
      if (d <= 0) { clearInterval(t); if (el.dataset.reload) setTimeout(() => location.reload(), 1200); }
    };
    tick();
    const t = setInterval(tick, 1000);
  });

  // DataTables (area pengelola)
  if (window.jQuery && jQuery.fn.dataTable) {
    jQuery('.js-table').each(function () {
      jQuery(this).DataTable({
        pageLength: parseInt(this.dataset.pageLength || '10', 10),
        order: this.dataset.order ? JSON.parse(this.dataset.order) : [],
        language: {
          search: '', searchPlaceholder: 'Cari…', lengthMenu: '_MENU_ per halaman',
          info: '_START_ sampai _END_ dari _TOTAL_ data', infoEmpty: 'Tidak ada data', infoFiltered: '(disaring dari _MAX_)',
          zeroRecords: 'Data tidak ditemukan', emptyTable: 'Belum ada data',
          paginate: { previous: '‹', next: '›' },
        },
      });
    });
  }

  // Coverflow: card slider, card tengah tampil lebih besar & "timbul"
  document.querySelectorAll('[data-cflow]').forEach((root) => {
    const stage = root.querySelector('.cflow-stage');
    const cards = [...stage.querySelectorAll('.cf-card')];
    const dotsBox = root.querySelector('.cflow-dots');
    const n = cards.length;
    if (!n) return;
    let active = Math.min(parseInt(root.dataset.start || Math.floor(n / 2), 10), n - 1);
    const loop = n >= 5;
    const dots = [];
    if (dotsBox) cards.forEach((_, i) => { const b = document.createElement('button'); b.type = 'button'; b.setAttribute('aria-label', 'Kartu ' + (i + 1)); b.onclick = () => go(i); dotsBox.appendChild(b); dots.push(b); });
    const offset = (i) => { let d = i - active; if (loop) { if (d > n / 2) d -= n; if (d < -n / 2) d += n; } return d; };
    function layout() {
      const w = cards[0].offsetWidth;
      cards.forEach((c, i) => {
        const d = offset(i), a = Math.abs(d), sign = Math.sign(d);
        const x = a === 0 ? 0 : sign * (w * 0.78 + (a - 1) * w * 0.58);
        const sc = a === 0 ? 1.06 : Math.max(0.6, 0.84 - (a - 1) * 0.12);
        const y = a === 0 ? 0 : 26 + (a - 1) * 14;
        c.style.transform = `translateX(${x}px) translateY(${y}px) scale(${sc})`;
        c.style.zIndex = 100 - a;
        c.style.opacity = a > 2 ? 0 : 1;
        c.style.pointerEvents = a > 2 ? 'none' : 'auto';
        c.classList.toggle('is-center', a === 0);
        c.setAttribute('aria-hidden', a === 0 ? 'false' : 'true');
      });
      dots.forEach((b, i) => b.classList.toggle('on', i === active));
    }
    function go(i) { active = loop ? (i + n) % n : Math.max(0, Math.min(n - 1, i)); layout(); }
    root.querySelector('[data-prev]')?.addEventListener('click', () => go(active - 1));
    root.querySelector('[data-next]')?.addEventListener('click', () => go(active + 1));
    root.tabIndex = 0;
    root.addEventListener('keydown', (e) => { if (e.key === 'ArrowLeft') go(active - 1); if (e.key === 'ArrowRight') go(active + 1); });
    // geser (drag / swipe)
    let sx = null, moved = false;
    stage.addEventListener('pointerdown', (e) => { sx = e.clientX; moved = false; });
    window.addEventListener('pointerup', (e) => { if (sx === null) return; const dx = e.clientX - sx; if (Math.abs(dx) > 40) { moved = true; go(active + (dx < 0 ? 1 : -1)); } sx = null; });
    cards.forEach((c, i) => c.addEventListener('click', (e) => {
      if (moved) { e.preventDefault(); moved = false; return; }
      if (offset(i) !== 0) { e.preventDefault(); go(i); }
    }));
    stage.addEventListener('dragstart', (e) => e.preventDefault());
    // autoplay
    const ms = parseInt(root.dataset.autoplay || '0', 10);
    if (ms) { let t = setInterval(() => go(active + 1), ms); root.addEventListener('mouseenter', () => clearInterval(t)); root.addEventListener('mouseleave', () => { clearInterval(t); t = setInterval(() => go(active + 1), ms); }); }
    window.addEventListener('resize', layout);
    layout();
  });

  // Pratinjau poster sebelum upload
  const posterInput = document.querySelector('[data-poster-input]');
  if (posterInput) {
    posterInput.addEventListener('change', () => {
      const f = posterInput.files[0];
      const img = document.querySelector('[data-poster-preview]');
      if (f && img) img.src = URL.createObjectURL(f);
    });
  }
})();
