(function () {
  'use strict';

  var cfg = window.vanavedaConfig || {};
  var modal = document.getElementById('vv-auth-modal');
  if (!modal) return;

  var lastTrigger = null;
  var otpForm = document.getElementById('vv-modal-otp-form');
  var mobileInput = document.getElementById('vv-otp-mobile');
  var codeWrap = document.getElementById('vv-otp-code-wrap');
  var codeInput = document.getElementById('vv-otp-code');
  var changeBtn = document.getElementById('vv-otp-change-btn');
  var resendBtn = document.getElementById('vv-modal-resend-otp');
  var sendingBadge = document.getElementById('vv-otp-sending-badge');
  var verifyingBadge = document.getElementById('vv-otp-verifying-badge');
  var submitBtn = document.getElementById('vv-otp-submit-btn');
  var otpMsg = document.getElementById('vv-otp-msg');

  function setSubmitLabel(text, disabled) {
    if (!submitBtn) return;
    var sp = submitBtn.querySelector('span');
    if (sp) sp.textContent = text;
    else submitBtn.textContent = text;
    submitBtn.disabled = !!disabled;
  }

  var isSending = false;
  var isVerifying = false;
  var lastSentMobile = '';
  var cooldownTimer = null;
  var cooldownLeft = 0;
  var webOtpAbort = null;

  function showMsg(message, isError) {
    if (!otpMsg) return;
    otpMsg.textContent = message || '';
    otpMsg.hidden = !message;
    otpMsg.classList.toggle('is-error', !!isError);
  }

  function post(action, payload) {
    var body = new URLSearchParams(Object.assign({ action: action, nonce: cfg.nonce || cfg.ajaxNonce || '' }, payload));
    return fetch(cfg.ajaxUrl || '/wp-admin/admin-ajax.php', {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
      body: body.toString()
    }).then(function (r) { return r.json(); });
  }

  function stopWebOtp() {
    if (webOtpAbort) {
      try { webOtpAbort.abort(); } catch (e) {}
      webOtpAbort = null;
    }
  }

  function startWebOtp() {
    stopWebOtp();
    if (!('OTPCredential' in window) || !navigator.credentials || typeof AbortController === 'undefined') return;
    webOtpAbort = new AbortController();
    navigator.credentials.get({
      otp: { transport: ['sms'] },
      signal: webOtpAbort.signal
    }).then(function (otp) {
      if (otp && otp.code && codeInput) {
        var digits = String(otp.code).replace(/\D/g, '').slice(0, 6);
        if (digits.length === 6) {
          codeInput.value = digits;
          verifyOtp();
        }
      }
    }).catch(function () {});
  }

  function startCooldown(seconds) {
    window.clearInterval(cooldownTimer);
    cooldownLeft = seconds;
    if (!resendBtn) return;
    resendBtn.hidden = false;
    resendBtn.disabled = true;
    resendBtn.textContent = 'Resend OTP in ' + cooldownLeft + 's';
    cooldownTimer = window.setInterval(function () {
      cooldownLeft -= 1;
      if (cooldownLeft <= 0) {
        window.clearInterval(cooldownTimer);
        resendBtn.disabled = false;
        resendBtn.textContent = 'Resend OTP';
      } else {
        resendBtn.textContent = 'Resend OTP in ' + cooldownLeft + 's';
      }
    }, 1000);
  }

  function resetToMobileStep(keepVal) {
    stopWebOtp();
    window.clearInterval(cooldownTimer);
    isSending = false;
    isVerifying = false;
    lastSentMobile = '';
    if (mobileInput) {
      mobileInput.readOnly = false;
      if (!keepVal) mobileInput.value = '';
      mobileInput.focus();
    }
    if (changeBtn) changeBtn.hidden = true;
    if (codeWrap) codeWrap.hidden = true;
    if (codeInput) codeInput.value = '';
    if (sendingBadge) sendingBadge.hidden = true;
    if (verifyingBadge) verifyingBadge.hidden = true;
    if (resendBtn) {
      resendBtn.hidden = true;
      resendBtn.disabled = true;
      resendBtn.textContent = '';
    }
    setSubmitLabel('Continue', false);
    showMsg('', false);
  }

  function isFakeMobile(val) {
    if (!/^[6-9][0-9]{9}$/.test(val)) return 'Please enter a valid 10-digit Indian mobile number (starting with 6-9).';
    if (/(\d)\1{6,}/.test(val) || /^(\d\d)\1{4}$/.test(val)) return 'Test or repeated mobile numbers are not allowed.';
    if (/^(9876543210|9876543211|9876543212|9123456789|6789012345|9999988888|9999999998|8888877777|7777766666|9000000000|8000000000|7000000000|6000000000)$/.test(val)) {
      return 'Demo/test mobile numbers cannot receive OTP. Enter your active number.';
    }
    return '';
  }

  function sendOtp(forceResend) {
    if (!mobileInput || isSending) return;
    var val = mobileInput.value.trim();
    var fakeErr = isFakeMobile(val);
    if (fakeErr) {
      if (/^[0-9]{10}$/.test(val)) {
        showMsg(fakeErr, true);
      }
      return;
    }
    if (!forceResend && lastSentMobile === val) return;

    isSending = true;
    showMsg('', false);
    if (sendingBadge) sendingBadge.hidden = false;
    setSubmitLabel('Sending OTP...', true);
    mobileInput.readOnly = true;
    if (resendBtn) resendBtn.disabled = true;

    post('vanaveda_send_otp', { identifier: val, channel: 'mobile', context: 'login' })
      .then(function (res) {
        isSending = false;
        if (sendingBadge) sendingBadge.hidden = true;
        if (res && res.success) {
          lastSentMobile = val;
          if (changeBtn) changeBtn.hidden = false;
          if (codeWrap) codeWrap.hidden = false;
          if (codeInput) {
            codeInput.value = '';
            codeInput.focus();
          }
          setSubmitLabel('Verify & Login', false);
          var msgTxt = (res.data && res.data.message) || ('OTP sent to +91 ' + val);
          if (res.data && res.data.customer_name) {
            msgTxt = 'Account: ' + res.data.customer_name + ' ✓ — ' + msgTxt;
          }
          showMsg(msgTxt, false);
          if (res.data && typeof res.data.resends_left === 'number' && res.data.resends_left <= 0) {
            window.clearInterval(cooldownTimer);
            if (resendBtn) { resendBtn.hidden = false; resendBtn.disabled = true; resendBtn.textContent = 'Max resends used'; }
          } else {
            startCooldown(30);
          }
          startWebOtp();
        } else {
          mobileInput.readOnly = false;
          setSubmitLabel('Continue', false);
          showMsg((res && res.data && res.data.message) || 'Could not send OTP. Please try again.', true);
          if (resendBtn && codeWrap && !codeWrap.hidden) resendBtn.disabled = false;
        }
      })
      .catch(function () {
        isSending = false;
        if (sendingBadge) sendingBadge.hidden = true;
        mobileInput.readOnly = false;
        setSubmitLabel('Continue', false);
        showMsg('Network error. Please try again.', true);
      });
  }

  function verifyOtp() {
    if (!mobileInput || !codeInput || isVerifying) return;
    var val = mobileInput.value.trim();
    var code = codeInput.value.trim();
    if (!/^[6-9][0-9]{9}$/.test(val) || !/^[0-9]{6}$/.test(code)) return;

    isVerifying = true;
    showMsg('', false);
    if (verifyingBadge) verifyingBadge.hidden = false;
    setSubmitLabel('Verifying...', true);
    codeInput.readOnly = true;

    post('vanaveda_verify_otp', { identifier: val, channel: 'mobile', code: code, context: 'login' })
      .then(function (res) {
        if (res && res.success) {
          stopWebOtp();
          showMsg((res.data && res.data.message) || 'OTP verified! Signing you in...', false);
          var target = (res.data && res.data.redirect) || window.location.href;
          var sep = target.indexOf('?') === -1 ? '?' : '&';
          window.location.replace(target + sep + 'vv_auth=1');
        } else {
          isVerifying = false;
          if (verifyingBadge) verifyingBadge.hidden = true;
          setSubmitLabel('Verify & Login', false);
          codeInput.readOnly = false;
          codeInput.select();
          showMsg((res && res.data && res.data.message) || 'Invalid OTP. Please check and try again.', true);
        }
      })
      .catch(function () {
        isVerifying = false;
        if (verifyingBadge) verifyingBadge.hidden = true;
        setSubmitLabel('Verify & Login', false);
        codeInput.readOnly = false;
        showMsg('Network error. Please try again.', true);
      });
  }

  function openModal() {
    var md = document.getElementById('mobile-drawer');
    if (md && !md.hasAttribute('hidden')) {
      var mc = document.getElementById('mobile-menu-close');
      if (mc) mc.click();
      else md.setAttribute('hidden', '');
    }
    lastTrigger = document.activeElement;
    modal.removeAttribute('hidden');
    document.documentElement.classList.add('vv-auth-lock');
    resetToMobileStep(false);
  }

  function closeModal() {
    stopWebOtp();
    window.clearInterval(cooldownTimer);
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

  if (mobileInput) {
    mobileInput.addEventListener('input', function () {
      this.value = this.value.replace(/\D/g, '').slice(0, 10);
      showMsg('', false);
    });
  }

  if (codeInput) {
    codeInput.addEventListener('input', function () {
      this.value = this.value.replace(/\D/g, '').slice(0, 6);
      if (this.value.length === 6) {
        verifyOtp();
      }
    });
  }

  if (changeBtn) {
    changeBtn.addEventListener('click', function () {
      resetToMobileStep(true);
      if (mobileInput) mobileInput.select();
    });
  }

  if (resendBtn) {
    resendBtn.addEventListener('click', function () {
      if (resendBtn.disabled) return;
      sendOtp(true);
    });
  }

  if (otpForm) {
    otpForm.addEventListener('submit', function (e) {
      e.preventDefault();
      if (codeWrap && codeWrap.hidden) {
        var val = mobileInput ? mobileInput.value.trim() : '';
        if (!/^[6-9][0-9]{9}$/.test(val)) {
          showMsg('Please enter a valid 10-digit Indian mobile number.', true);
          if (mobileInput) mobileInput.focus();
          return;
        }
        sendOtp(false);
      } else {
        var code = codeInput ? codeInput.value.trim() : '';
        if (!/^[0-9]{6}$/.test(code)) {
          showMsg('Please enter the 6-digit OTP.', true);
          if (codeInput) codeInput.focus();
          return;
        }
        verifyOtp();
      }
    });
  }

  // Auto-open on each visit/session until the user logs in (skipped on checkout/cart/account).
  try {
    var path = window.location.pathname || '';
    var skipAuto = /\/(checkout|cart|my-account|wp-login)/i.test(path);
    if (!skipAuto && !window.sessionStorage.getItem('vv_login_prompted')) {
      window.setTimeout(function () {
        if (!modal.hasAttribute('hidden')) return;
        var drawerOpen = document.querySelector('#vv-cart-drawer:not([hidden]), #vv-ai-panel:not([hidden])');
        if (drawerOpen) return;
        window.sessionStorage.setItem('vv_login_prompted', '1');
        openModal();
      }, 5500);
    }
  } catch (e) {}
})();
