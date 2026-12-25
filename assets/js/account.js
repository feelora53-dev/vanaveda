(function () {
  'use strict';

  var cfg = window.vanavedaConfig || {};

  // Login Password / OTP tabs
  var pwForm = document.getElementById('password-login-form');
  var otpForm = document.getElementById('otp-login-form');
  var errBanner = document.getElementById('login-error-banner');
  var errText = document.getElementById('login-error-text');

  document.querySelectorAll('[data-auth-tab]').forEach(function (tab) {
    tab.addEventListener('click', function () {
      var mode = tab.getAttribute('data-auth-tab');
      var isPw = mode === 'password';
      if (pwForm) pwForm.hidden = !isPw;
      if (otpForm) otpForm.hidden = isPw;
      if (errBanner) errBanner.hidden = true;

      document.querySelectorAll('[data-auth-tab]').forEach(function (t) {
        var active = t.getAttribute('data-auth-tab') === mode;
        t.setAttribute('aria-selected', String(active));
        t.className = active
          ? 'min-h-10 rounded bg-primary text-on-primary font-label text-label-md'
          : 'min-h-10 rounded text-on-surface-variant hover:text-on-surface font-label text-label-md';
      });
    });
  });

  // Password visibility toggle
  var pwInput = document.getElementById('password');
  var toggleBtn = document.getElementById('toggle-password-btn');
  if (pwInput && toggleBtn) {
    toggleBtn.addEventListener('click', function () {
      var isPw = pwInput.type === 'password';
      pwInput.type = isPw ? 'text' : 'password';
      var icon = toggleBtn.querySelector('.material-symbols-outlined');
      if (icon) icon.textContent = isPw ? 'visibility_off' : 'visibility';
      toggleBtn.setAttribute('aria-pressed', String(isPw));
    });
  }

  // Mobile OTP Login Send / Verify
  var loginSendOtp = document.getElementById('login-send-otp-btn');
  if (loginSendOtp && cfg.ajaxUrl) {
    loginSendOtp.addEventListener('click', function () {
      var mobile = document.getElementById('otp-login-mobile');
      var fd = new FormData();
      fd.append('action', 'vanaveda_send_otp');
      fd.append('nonce', cfg.nonce || '');
      fd.append('identifier', mobile ? mobile.value.trim() : '');
      fd.append('context', 'login');
      fetch(cfg.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          if (!(res && res.success) && errBanner && errText && res && res.data) {
            errText.textContent = res.data.message;
            errBanner.hidden = false;
          }
        });
    });
  }

  if (otpForm && cfg.ajaxUrl) {
    otpForm.addEventListener('submit', function (e) {
      e.preventDefault();
      var mobile = document.getElementById('otp-login-mobile');
      var code = document.getElementById('otp-login-code');
      var fd = new FormData();
      fd.append('action', 'vanaveda_verify_otp');
      fd.append('nonce', cfg.nonce || '');
      fd.append('identifier', mobile ? mobile.value.trim() : '');
      fd.append('code', code ? code.value.trim() : '');
      fd.append('context', 'login');
      fetch(cfg.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          if (res && res.success && res.data && res.data.redirect) {
            window.location.href = res.data.redirect;
          } else if (errBanner && errText && res && res.data) {
            errText.textContent = res.data.message;
            errBanner.hidden = false;
          }
        });
    });
  }

  // My Orders live search & status filter
  var orderSearch = document.getElementById('vv-orders-search');
  var orderFilter = document.getElementById('vv-orders-status-filter');
  var orderCards = document.querySelectorAll('[data-order-card]');
  if (orderCards.length && (orderSearch || orderFilter)) {
    var filterOrders = function () {
      var q = orderSearch ? orderSearch.value.trim().toLowerCase() : '';
      var st = orderFilter ? orderFilter.value : 'all';
      var visible = 0;
      orderCards.forEach(function (card) {
        var cSt = card.getAttribute('data-status') || '';
        var matchSt = st === 'all' || cSt === st;
        var matchQ = !q || card.textContent.toLowerCase().indexOf(q) !== -1;
        var show = matchSt && matchQ;
        card.hidden = !show;
        if (show) visible += 1;
      });
      var empty = document.getElementById('orders-empty');
      if (empty) empty.hidden = visible > 0;
    };
    if (orderSearch) orderSearch.addEventListener('input', filterOrders);
    if (orderFilter) orderFilter.addEventListener('change', filterOrders);
  }

  // 1-Click Reorder from My Orders / Order Details
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-vv-reorder]');
    if (!btn || !cfg.ajaxUrl) return;
    e.preventDefault();
    var oid = btn.getAttribute('data-vv-reorder');
    if (!oid) return;
    var orig = btn.textContent;
    btn.disabled = true;
    btn.textContent = 'Adding...';

    var body = new URLSearchParams({ action: 'vanaveda_reorder', nonce: cfg.nonce || '', order_id: oid });
    fetch(cfg.ajaxUrl, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
      body: body.toString()
    })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        btn.disabled = false;
        btn.textContent = orig;
        if (res && res.success && res.data) {
          var dc = document.getElementById('cart-count');
          var mc = document.getElementById('mobile-cart-count');
          if (dc) dc.textContent = String(res.data.count || 0);
          if (mc) mc.textContent = String(res.data.count || 0);
          if (window.VVCheckoutModal && typeof window.VVCheckoutModal.open === 'function') {
            window.VVCheckoutModal.open();
          } else if (window.VVCartDrawer && typeof window.VVCartDrawer.open === 'function') {
            window.VVCartDrawer.open();
          } else {
            window.location.href = cfg.checkoutUrl || '/checkout/';
          }
        } else {
          alert((res && res.data && res.data.message) || 'Could not reorder items.');
        }
      })
      .catch(function () {
        btn.disabled = false;
        btn.textContent = orig;
      });
  });
})();
