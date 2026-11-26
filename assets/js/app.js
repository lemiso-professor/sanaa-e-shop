/* Sana E-Shop - vanilla JS interactions */
(function () {
  'use strict';
  const csrf = document.body.dataset.csrf;

  // ---- Toasts ----
  window.toast = function (msg, type) {
    const stack = document.getElementById('toastStack'); if (!stack) return;
    const t = document.createElement('div');
    t.className = 'toast-item ' + (type || 'success');
    t.innerHTML = '<i class="fa-solid ' + (type === 'error' ? 'fa-circle-exclamation' : 'fa-circle-check') + '"></i><span></span>';
    t.querySelector('span').textContent = msg;
    stack.appendChild(t);
    setTimeout(() => { t.classList.add('out'); setTimeout(() => t.remove(), 300); }, 3200);
  };

  // ---- Confirm dialogs (Bootstrap modal) ----
  let pendingForm = null, modalEl, modal;
  function ensureModal() {
    if (modalEl) return;
    modalEl = document.createElement('div');
    modalEl.className = 'modal fade'; modalEl.tabIndex = -1;
    modalEl.innerHTML = '<div class="modal-dialog modal-dialog-centered modal-sm"><div class="modal-content p-2"><div class="modal-body text-center pt-4">' +
      '<div class="empty-state__icon" style="width:56px;height:56px;font-size:1.2rem"><i class="fa-solid fa-triangle-exclamation"></i></div>' +
      '<h5 class="mb-2">Are you sure?</h5><p class="text-muted small mb-0" id="confirmMsg"></p></div>' +
      '<div class="modal-footer border-0 justify-content-center pb-4"><button class="btn btn-ghost" data-bs-dismiss="modal">Cancel</button><button class="btn btn-brand" id="confirmOk">Yes, continue</button></div></div></div>';
    document.body.appendChild(modalEl);
    modal = new bootstrap.Modal(modalEl);
    modalEl.querySelector('#confirmOk').addEventListener('click', () => { if (pendingForm) { pendingForm.dataset.confirmed = '1'; modal.hide(); pendingForm.requestSubmit(); } });
  }
  document.addEventListener('submit', function (e) {
    const f = e.target;
    if (f.dataset.confirm && f.dataset.confirmed !== '1') {
      e.preventDefault(); ensureModal(); pendingForm = f;
      modalEl.querySelector('#confirmMsg').textContent = f.dataset.confirm; modal.show();
    }
  }, true);

  // ---- Loading state on submit buttons ----
  document.addEventListener('submit', function (e) {
    if (e.defaultPrevented) return;
    const f = e.target; if (f.dataset.ajax) return;
    const b = f.querySelector('button[type=submit].btn:not([data-no-load])');
    if (b) setTimeout(() => b.classList.add('is-loading'), 0);
  });

  // ---- AJAX cart / wishlist ----
  document.addEventListener('submit', function (e) {
    const f = e.target, kind = f.dataset.ajax; if (!kind || e.defaultPrevented) return;
    e.preventDefault();
    const btn = f.querySelector('button[type=submit]');
    btn && btn.classList.add('is-loading');
    // No custom headers (some hosts reject them); the server recognises the "ajax" field instead.
    const data = new FormData(f); data.append('ajax', '1');
    const ctl = typeof AbortController === 'function' ? new AbortController() : null;
    const timer = ctl && setTimeout(() => ctl.abort(), 15000);
    // getAttribute: forms with a field named "action" shadow the f.action property.
    fetch(f.getAttribute('action') || location.href, { method: 'POST', body: data, headers: { 'Accept': 'application/json' }, credentials: 'same-origin', signal: ctl ? ctl.signal : undefined })
      .then(r => r.json().catch(() => ({ ok: false, message: 'Unexpected response. Please refresh the page.' })).then(j => ({ r, j })))
      .then(({ r, j }) => {
        if (j.login) { window.location = j.login; return; }
        toast(j.message || (j.ok ? 'Done' : 'Something went wrong'), j.ok ? 'success' : 'error');
        if (j.cart_count !== undefined) document.querySelectorAll('[data-cart-count]').forEach(el => { el.textContent = j.cart_count; el.hidden = !j.cart_count; el.classList.remove('bump'); void el.offsetWidth; el.classList.add('bump'); });
        if (kind === 'wishlist' && j.ok) {
          const ic = f.querySelector('i'), bt = f.querySelector('.icon-btn');
          if (ic) { ic.className = (j.active ? 'fa-solid' : 'fa-regular') + ' fa-heart'; } if (bt) bt.classList.toggle('is-active', !!j.active);
        }
      })
      .catch(() => {
        // The background request never got an answer: fall back to a normal form submit so the action still works.
        f.removeAttribute('data-ajax'); HTMLFormElement.prototype.submit.call(f);
      })
      .finally(() => { timer && clearTimeout(timer); btn && btn.classList.remove('is-loading'); });
  });

  // ---- Quantity steppers ----
  document.querySelectorAll('.qty').forEach(q => {
    const input = q.querySelector('input'), max = parseInt(input.max || '99', 10);
    q.querySelectorAll('button').forEach(b => b.addEventListener('click', () => {
      let v = parseInt(input.value || '1', 10) + (b.dataset.step === 'up' ? 1 : -1);
      v = Math.max(parseInt(input.min || '1', 10), Math.min(max, v)); input.value = v;
      input.dispatchEvent(new Event('change', { bubbles: true }));
    }));
  });
  // Cart page: auto-submit when quantity changes
  document.querySelectorAll('form[data-autosubmit] input[name=quantity]').forEach(i => i.addEventListener('change', () => i.form.requestSubmit()));

  // ---- Product gallery ----
  const main = document.getElementById('galleryMain');
  document.querySelectorAll('.gallery__thumbs button').forEach(b => b.addEventListener('click', () => {
    main.style.opacity = .3;
    setTimeout(() => { main.src = b.dataset.src; main.style.opacity = 1; }, 120);
    document.querySelectorAll('.gallery__thumbs button').forEach(x => x.classList.remove('active')); b.classList.add('active');
  }));

  // ---- Image upload previews ----
  document.querySelectorAll('input[type=file][data-preview]').forEach(inp => inp.addEventListener('change', () => {
    const box = document.querySelector(inp.dataset.preview); if (!box) return; box.innerHTML = '';
    Array.from(inp.files).slice(0, 12).forEach(f => { if (!f.type.startsWith('image/')) return; const im = document.createElement('img'); im.src = URL.createObjectURL(f); box.appendChild(im); });
  }));

  // ---- Dashboard sidebar toggle ----
  const sb = document.getElementById('sidebar'), bd = document.getElementById('sidebarBackdrop'), tg = document.getElementById('sidebarToggle');
  if (sb && tg) { const t = () => { sb.classList.toggle('open'); bd.classList.toggle('show'); }; tg.addEventListener('click', t); bd.addEventListener('click', t); }

  // ---- Client-side password match hint ----
  document.querySelectorAll('input[data-match]').forEach(inp => {
    const other = document.querySelector(inp.dataset.match);
    const chk = () => inp.setCustomValidity(inp.value && other && inp.value !== other.value ? 'Passwords do not match' : '');
    inp.addEventListener('input', chk); other && other.addEventListener('input', chk);
  });

  // ---- Checkout: fill from saved address ----
  const sel = document.getElementById('savedAddress');
  if (sel) sel.addEventListener('change', () => {
    const o = sel.selectedOptions[0]; if (!o || !o.dataset.name) return;
    ['name', 'phone', 'county', 'town', 'address'].forEach(k => { const el = document.querySelector('[name=' + k + ']'); if (el && o.dataset[k] !== undefined) el.value = o.dataset[k]; });
  });

  // ---- Seller order action: show relevant fields ----
  document.querySelectorAll('[data-toggle-reject]').forEach(sel => sel.addEventListener('change', () => {
    const t = document.querySelector(sel.dataset.toggleReject); if (t) t.hidden = sel.value !== 'rejected';
  }));
})();
