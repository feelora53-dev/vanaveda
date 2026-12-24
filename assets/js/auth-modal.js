(function () {
  'use strict';

  var cfg = window.vanavedaConfig || {};
  var modal = document.getElementById('vv-auth-modal');
  if (!modal) return;

  var lastTrigger = null;
  var otpForm = document.getElementById('vv-modal-otp-form');
  var loginOtpInput = document.getElementById('vv-otp-mobile');
  var loginOtpCode = document.getElementById('vv-otp-code');
  var sendOtpBtn = document.getElementById('vv-modal-send-otp');
  var otpMsg = document.getElementById('vv-otp-msg');

  function showMsg(message, isError) {
    if (!otpMsg) return;
    otpMsg.textContent = message || '';
    otpMsg.hidden = !message;
    otpMsg.classList.toggle('is-error', !!isError);
  }

  function setBusy(form, busy) {
    if (!form) return;
    var btn = form.querySelector('button[type="submit"]');
    if (!btn) return;
    btn.disabled = !!busy;
    if (busy) {
      btn.setAttribute('data-orig-text', btn.textContent);
      btn.textContent = 'Verifying...';
    } else if (btn.getAttribute('data-orig-text')) {
      btn.textContent = btn.getAttribute('data-orig-text');
    }
  }

  function post(action, payload) {
    var body = new URLSearchParams(Object.assign({ action: action, nonce: cfg.nonce || cfg.ajaxNonce || '' }, payload));
    return fetch(cfg.ajaxUrl, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
      body: body.toString()
    }).then(function (r) { return r.json(); });
  }

  function openModal() {
    lastTrigger = document.activeElement;
    modal.removeAttribute('hidden');
    document.documentElement.classList.add('vv-auth-lock');
    showMsg('', false);
    if (loginOtpInput) loginOtpInput.focus();
  }

  function closeModal() {
    modal.setAttribute('hidden', '');
    document.documentElement.classList.remove('vv-auth-lock');
    if (lastTrigger && typeof lastTrigger.focus === 'function') {
      lastTrigger.focus();
    }
  }

  document.addEventListener('click', function (e) {
    var trigger = e.target.closest('[data-auth-open]');
    if (!trigger) return;
    e.preventDefault();
    openModal();
  });

  modal.querySelectorAll('[data-auth-close]').forEach(function (el) {
    el.addEventListener('click', closeModal);
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && !modal.hasAttribute('hidden')) closeModal();
  });

  if (loginOtpInput) {
    loginOtpInput.addEventListener('input', function () {
      this.value = this.value.replace(/\D/g, '').slice(0, 10);
    });
  }

  if (loginOtpCode) {
    loginOtpCode.addEventListener('input', function () {
      this.value = this.value.replace(/\D/g, '').slice(0, 6);
    });
  }

  if (sendOtpBtn && cfg.ajaxUrl) {
    sendOtpBtn.addEventListener('click', function () {
      var val = loginOtpInput ? loginOtpInput.value.trim() : '';
      showMsg('', false);
      if (!/^[0-9]{10}$/.test(val)) {
        showMsg('Enter a valid 10-digit mobile number.', true);
        if (loginOtpInput) loginOtpInput.focus();
        return;
      }
      sendOtpBtn.disabled = true;
      post('vanaveda_send_otp', { identifier: val, channel: 'mobile', context: 'login' })
        .then(function (res) {
          sendOtpBtn.disabled = false;
          var ok = !!(res && res.success);
          showMsg((res && res.data && res.data.message) || 'Could not send OTP. Please try again.', !ok);
          if (ok && loginOtpCode) loginOtpCode.focus();
        })
        .catch(function () {
          sendOtpBtn.disabled = false;
          showMsg('Network error. Please try again.', true);
        });
    });
  }

  if (otpForm && cfg.ajaxUrl) {
    otpForm.addEventListener('submit', function (e) {
      e.preventDefault();
      var val = loginOtpInput ? loginOtpInput.value.trim() : '';
      var code = loginOtpCode ? loginOtpCode.value.trim() : '';
      if (!/^[0-9]{10}$/.test(val) || !/^[0-9]{6}$/.test(code)) {
        showMsg('Enter your 10-digit mobile number and 6-digit OTP.', true);
        return;
      }
      setBusy(otpForm, true);
      post('vanaveda_verify_otp', { identifier: val, channel: 'mobile', code: code, context: 'login' })
        .then(function (res) {
          setBusy(otpForm, false);
          if (res && res.success && res.data && res.data.redirect) {
            showMsg(res.data.message || 'Signed in.', false);
            window.location.href = res.data.redirect;
          } else {
            showMsg((res && res.data && res.data.message) || 'Invalid OTP.', true);
          }
        })
        .catch(function () {
          setBusy(otpForm, false);
          showMsg('Network error. Please try again.', true);
        });
    });
  }
})();
