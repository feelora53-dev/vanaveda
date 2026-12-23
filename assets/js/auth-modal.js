(function () {
  'use strict';

  var cfg = window.vanavedaConfig || {};
  var modal = document.getElementById('vv-auth-modal');
  if (!modal) return;

  var lastTrigger = null;
  var redirectTarget = '';
  var tabs = modal.querySelectorAll('[data-auth-mode]');
  var tabLogin = document.getElementById('vv-auth-tab-login');
  var tabRegister = document.getElementById('vv-auth-tab-register');
  var paneLogin = document.getElementById('vv-auth-pane-login');
  var paneRegister = document.getElementById('vv-auth-pane-register');
  var titleEl = modal.querySelector('[data-auth-title]');
  var subEl = modal.querySelector('[data-auth-subtitle]');

  var loginErr = document.getElementById('vv-login-error');
  var regErr = document.getElementById('vv-reg-error');
  var pwForm = document.getElementById('vv-modal-pw-form');
  var otpForm = document.getElementById('vv-modal-otp-form');
  var regForm = document.getElementById('vv-modal-register-form');
  var otpMsg = document.getElementById('vv-otp-msg');
  var loginAlt = document.getElementById('vv-login-alt');
  var otpToggle = document.getElementById('vv-modal-otp-toggle');
  var otpBack = document.getElementById('vv-modal-otp-back');

  function showOtpView(show) {
    if (pwForm) pwForm.hidden = !!show;
    if (loginAlt) loginAlt.hidden = !!show;
    if (otpForm) otpForm.hidden = !show;
    if (otpMsg) otpMsg.hidden = true;
  }

  function showError(el, message) {
    if (!el) return;
    el.textContent = message || '';
    el.hidden = !message;
    el.classList.remove('is-success');
  }

  function showSuccess(el, message) {
    if (!el) return;
    el.textContent = message || '';
    el.hidden = !message;
    el.classList.add('is-success');
  }

  function setMode(mode) {
    var isRegister = mode === 'register';
    if (paneLogin) paneLogin.hidden = isRegister;
    if (paneRegister) paneRegister.hidden = !isRegister;
    if (tabLogin) {
      tabLogin.classList.toggle('is-active', !isRegister);
      tabLogin.setAttribute('aria-selected', String(!isRegister));
    }
    if (tabRegister) {
      tabRegister.classList.toggle('is-active', isRegister);
      tabRegister.setAttribute('aria-selected', String(isRegister));
    }
    if (titleEl) {
      titleEl.textContent = isRegister ? 'Create Your Account' : 'Unlock Maximum Savings';
    }
    if (subEl) {
      subEl.textContent = isRegister
        ? 'Join us for faster checkout, order tracking and exclusive Ayurvedic offers.'
        : 'Log in to your account to continue shopping.';
    }
    showError(loginErr, '');
    showError(regErr, '');
    showOtpView(false);

    var focusTarget = isRegister
      ? document.getElementById('vv-reg-name')
      : document.getElementById('vv-login-username');
    if (focusTarget) focusTarget.focus();
  }

  function openModal(mode) {
    lastTrigger = document.activeElement;
    modal.removeAttribute('hidden');
    document.documentElement.classList.add('vv-auth-lock');
    setMode(mode === 'register' ? 'register' : 'login');
  }

  function closeModal() {
    modal.setAttribute('hidden', '');
    document.documentElement.classList.remove('vv-auth-lock');
    if (lastTrigger && typeof lastTrigger.focus === 'function') {
      lastTrigger.focus();
    }
  }

  // Open triggers (header account icon, mobile menu, checkout sign-in, etc.)
  document.addEventListener('click', function (e) {
    var trigger = e.target.closest('[data-auth-open]');
    if (!trigger) return;
    e.preventDefault();
    openModal(trigger.getAttribute('data-auth-open') || 'login');
  });

  // Mode switches (tabs + bottom links)
  tabs.forEach(function (btn) {
    btn.addEventListener('click', function () {
      setMode(btn.getAttribute('data-auth-mode'));
    });
  });

  // Close buttons, overlay, Escape
  modal.querySelectorAll('[data-auth-close]').forEach(function (el) {
    el.addEventListener('click', closeModal);
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && !modal.hasAttribute('hidden')) closeModal();
  });

  if (otpToggle) {
    otpToggle.addEventListener('click', function () {
      showError(loginErr, '');
      showOtpView(true);
      var mobileInput = document.getElementById('vv-otp-mobile');
      if (mobileInput) mobileInput.focus();
    });
  }
  if (otpBack) {
    otpBack.addEventListener('click', function () {
      showOtpView(false);
      if (pwForm) pwForm.hidden = false;
      var userInput = document.getElementById('vv-login-username');
      if (userInput) userInput.focus();
    });
  }

  // Password show/hide
  var pwInput = document.getElementById('vv-login-password');
  var pwToggle = document.getElementById('vv-toggle-password');
  if (pwInput && pwToggle) {
    pwToggle.addEventListener('click', function () {
      var isPw = pwInput.type === 'password';
      pwInput.type = isPw ? 'text' : 'password';
      var icon = pwToggle.querySelector('.material-symbols-outlined');
      if (icon) icon.textContent = isPw ? 'visibility_off' : 'visibility';
      pwToggle.setAttribute('aria-pressed', String(isPw));
    });
  }

  function post(action, data) {
    var fd = new FormData();
    fd.append('action', action);
    fd.append('nonce', cfg.nonce || '');
    Object.keys(data || {}).forEach(function (key) {
      fd.append(key, data[key]);
    });
    return fetch(cfg.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { return r.json(); });
  }

  function setBusy(form, busy) {
    if (!form) return;
    form.querySelectorAll('button[type=submit]').forEach(function (b) {
      b.disabled = busy;
    });
  }

  // Password login
  if (pwForm && cfg.ajaxUrl) {
    pwForm.addEventListener('submit', function (e) {
      e.preventDefault();
      showError(loginErr, '');
      var username = (document.getElementById('vv-login-username') || {}).value || '';
      var password = (document.getElementById('vv-login-password') || {}).value || '';
      var remember = pwForm.querySelector('input[name=rememberme]');
      if (!username.trim() || !password) {
        showError(loginErr, 'Please enter your mobile/email and password.');
        return;
      }
      setBusy(pwForm, true);
      post('vanaveda_modal_login', {
        username: username.trim(),
        password: password,
        rememberme: remember && remember.checked ? '1' : '',
        redirect_to: redirectTarget
      }).then(function (res) {
        setBusy(pwForm, false);
        if (res && res.success && res.data) {
          showSuccess(loginErr, res.data.message || 'Signed in.');
          window.location.href = res.data.redirect || cfg.checkoutUrl;
        } else {
          showError(loginErr, (res && res.data && res.data.message) || 'Incorrect login details. Please try again.');
        }
      }).catch(function () {
        setBusy(pwForm, false);
        showError(loginErr, 'Network error. Please try again.');
      });
    });
  }

  // Mobile / Email OTP login
  var loginOtpChannel = 'mobile';
  var loginOtpLabel = document.getElementById('vv-otp-id-label');
  var loginOtpPrefix = document.getElementById('vv-otp-prefix');
  var loginOtpInput = document.getElementById('vv-otp-mobile');
  var loginOtpCode = document.getElementById('vv-otp-code');
  var sendOtpBtn = document.getElementById('vv-modal-send-otp');

  function setLoginOtpChannel(ch) {
    loginOtpChannel = ch === 'email' ? 'email' : 'mobile';
    modal.querySelectorAll('[data-login-otp-channel]').forEach(function (btn) {
      btn.classList.toggle('is-active', btn.getAttribute('data-login-otp-channel') === loginOtpChannel);
    });
    if (loginOtpPrefix) loginOtpPrefix.hidden = loginOtpChannel === 'email';
    if (loginOtpLabel) {
      loginOtpLabel.textContent = loginOtpChannel === 'email' ? 'Email / Gmail Address' : 'Mobile Number';
    }
    if (loginOtpInput) {
      loginOtpInput.value = '';
      loginOtpInput.type = loginOtpChannel === 'email' ? 'email' : 'tel';
      loginOtpInput.setAttribute('inputmode', loginOtpChannel === 'email' ? 'email' : 'numeric');
      loginOtpInput.maxLength = loginOtpChannel === 'email' ? 120 : 10;
      loginOtpInput.placeholder = loginOtpChannel === 'email' ? 'you@gmail.com' : '10-digit mobile number';
      loginOtpInput.setAttribute('autocomplete', loginOtpChannel === 'email' ? 'email' : 'tel');
    }
    if (otpMsg) {
      otpMsg.hidden = true;
      otpMsg.classList.remove('is-error');
    }
  }

  modal.querySelectorAll('[data-login-otp-channel]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      setLoginOtpChannel(btn.getAttribute('data-login-otp-channel'));
      if (loginOtpInput) loginOtpInput.focus();
    });
  });

  function isValidOtpIdentifier(ch, val) {
    var trimmed = (val || '').trim();
    if (ch === 'email') return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(trimmed);
    return /^[0-9]{10}$/.test(trimmed);
  }

  if (sendOtpBtn && cfg.ajaxUrl) {
    sendOtpBtn.addEventListener('click', function () {
      var val = loginOtpInput ? loginOtpInput.value.trim() : '';
      if (otpMsg) {
        otpMsg.hidden = true;
        otpMsg.classList.remove('is-error');
      }
      if (!isValidOtpIdentifier(loginOtpChannel, val)) {
        if (otpMsg) {
          otpMsg.textContent = loginOtpChannel === 'email'
            ? 'Enter a valid email / Gmail address.'
            : 'Enter a valid 10-digit mobile number.';
          otpMsg.classList.add('is-error');
          otpMsg.hidden = false;
        }
        return;
      }
      sendOtpBtn.disabled = true;
      post('vanaveda_send_otp', { identifier: val, channel: loginOtpChannel, context: 'login' })
        .then(function (res) {
          sendOtpBtn.disabled = false;
          if (otpMsg) {
            otpMsg.hidden = false;
            otpMsg.classList.toggle('is-error', !(res && res.success));
            otpMsg.textContent = (res && res.data && res.data.message) || 'Could not send OTP. Please try again.';
          }
        })
        .catch(function () {
          sendOtpBtn.disabled = false;
          if (otpMsg) {
            otpMsg.textContent = 'Network error. Please try again.';
            otpMsg.classList.add('is-error');
            otpMsg.hidden = false;
          }
        });
    });
  }

  if (otpForm && cfg.ajaxUrl) {
    otpForm.addEventListener('submit', function (e) {
      e.preventDefault();
      var val = loginOtpInput ? loginOtpInput.value.trim() : '';
      var code = loginOtpCode ? loginOtpCode.value.trim() : '';
      if (!isValidOtpIdentifier(loginOtpChannel, val) || !/^[0-9]{6}$/.test(code)) {
        if (otpMsg) {
          otpMsg.textContent = loginOtpChannel === 'email'
            ? 'Enter your email address and 6-digit OTP.'
            : 'Enter your 10-digit mobile number and 6-digit OTP.';
          otpMsg.classList.add('is-error');
          otpMsg.hidden = false;
        }
        return;
      }
      setBusy(otpForm, true);
      post('vanaveda_verify_otp', { identifier: val, channel: loginOtpChannel, code: code, context: 'login' })
        .then(function (res) {
          setBusy(otpForm, false);
          if (res && res.success && res.data && res.data.redirect) {
            if (otpMsg) {
              otpMsg.classList.remove('is-error');
              otpMsg.textContent = res.data.message || 'Signed in.';
              otpMsg.hidden = false;
            }
            window.location.href = res.data.redirect;
          } else if (otpMsg) {
            otpMsg.textContent = (res && res.data && res.data.message) || 'Invalid OTP.';
            otpMsg.classList.add('is-error');
            otpMsg.hidden = false;
          }
        })
        .catch(function () {
          setBusy(otpForm, false);
          if (otpMsg) {
            otpMsg.textContent = 'Network error. Please try again.';
            otpMsg.classList.add('is-error');
            otpMsg.hidden = false;
          }
        });
    });
  }

  // Register Mobile / Email OTP verification
  var regOtpChannel = 'email';
  var regMobileEl = document.getElementById('vv-reg-mobile');
  var regEmailEl = document.getElementById('vv-reg-email');
  var regSendOtpBtn = document.getElementById('vv-reg-send-otp');
  var regVerifyOtpBtn = document.getElementById('vv-reg-verify-otp');
  var regOtpCodeEl = document.getElementById('vv-reg-otp-code');
  var regOtpMsg = document.getElementById('vv-reg-otp-msg');
  var regOtpBadge = document.getElementById('vv-reg-otp-badge');
  var regOtpRow = document.getElementById('vv-reg-otp-row');

  function resetRegOtpState() {
    if (regOtpBadge) regOtpBadge.hidden = true;
    if (regOtpRow) regOtpRow.hidden = false;
    if (regOtpMsg) {
      regOtpMsg.hidden = true;
      regOtpMsg.classList.remove('is-error');
    }
  }

  modal.querySelectorAll('[data-reg-otp-channel]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      regOtpChannel = btn.getAttribute('data-reg-otp-channel') === 'mobile' ? 'mobile' : 'email';
      modal.querySelectorAll('[data-reg-otp-channel]').forEach(function (b) {
        b.classList.toggle('is-active', b.getAttribute('data-reg-otp-channel') === regOtpChannel);
      });
      if (regOtpMsg) {
        regOtpMsg.hidden = true;
        regOtpMsg.classList.remove('is-error');
      }
    });
  });

  if (regMobileEl) regMobileEl.addEventListener('input', function () { if (regOtpChannel === 'mobile') resetRegOtpState(); });
  if (regEmailEl) regEmailEl.addEventListener('input', function () { if (regOtpChannel === 'email') resetRegOtpState(); });

  function getRegOtpIdentifier() {
    return regOtpChannel === 'email'
      ? ((regEmailEl && regEmailEl.value.trim()) || '')
      : ((regMobileEl && regMobileEl.value.trim()) || '');
  }

  if (regSendOtpBtn && cfg.ajaxUrl) {
    regSendOtpBtn.addEventListener('click', function () {
      var val = getRegOtpIdentifier();
      if (regOtpMsg) {
        regOtpMsg.hidden = true;
        regOtpMsg.classList.remove('is-error');
      }
      if (!isValidOtpIdentifier(regOtpChannel, val)) {
        if (regOtpMsg) {
          regOtpMsg.textContent = regOtpChannel === 'email'
            ? 'Please enter your email address above first.'
            : 'Please enter a valid 10-digit mobile number above first.';
          regOtpMsg.classList.add('is-error');
          regOtpMsg.hidden = false;
        }
        return;
      }
      regSendOtpBtn.disabled = true;
      post('vanaveda_send_otp', { identifier: val, channel: regOtpChannel, context: 'register' })
        .then(function (res) {
          regSendOtpBtn.disabled = false;
          if (regOtpMsg) {
            regOtpMsg.hidden = false;
            regOtpMsg.classList.toggle('is-error', !(res && res.success));
            regOtpMsg.textContent = (res && res.data && res.data.message) || 'Could not send OTP.';
          }
        })
        .catch(function () {
          regSendOtpBtn.disabled = false;
          if (regOtpMsg) {
            regOtpMsg.textContent = 'Network error. Please try again.';
            regOtpMsg.classList.add('is-error');
            regOtpMsg.hidden = false;
          }
        });
    });
  }

  if (regVerifyOtpBtn && cfg.ajaxUrl) {
    regVerifyOtpBtn.addEventListener('click', function () {
      var val = getRegOtpIdentifier();
      var code = (regOtpCodeEl && regOtpCodeEl.value.trim()) || '';
      if (!isValidOtpIdentifier(regOtpChannel, val) || !/^[0-9]{6}$/.test(code)) {
        if (regOtpMsg) {
          regOtpMsg.textContent = 'Enter your contact detail above and 6-digit OTP.';
          regOtpMsg.classList.add('is-error');
          regOtpMsg.hidden = false;
        }
        return;
      }
      regVerifyOtpBtn.disabled = true;
      post('vanaveda_verify_otp', { identifier: val, channel: regOtpChannel, code: code, context: 'register' })
        .then(function (res) {
          regVerifyOtpBtn.disabled = false;
          if (res && res.success) {
            if (regOtpBadge) regOtpBadge.hidden = false;
            if (regOtpRow) regOtpRow.hidden = true;
            if (regOtpMsg) {
              regOtpMsg.hidden = false;
              regOtpMsg.classList.remove('is-error');
              regOtpMsg.textContent = (res.data && res.data.message) || 'Verified.';
            }
          } else if (regOtpMsg) {
            regOtpMsg.textContent = (res && res.data && res.data.message) || 'Invalid OTP.';
            regOtpMsg.classList.add('is-error');
            regOtpMsg.hidden = false;
          }
        })
        .catch(function () {
          regVerifyOtpBtn.disabled = false;
          if (regOtpMsg) {
            regOtpMsg.textContent = 'Network error. Please try again.';
            regOtpMsg.classList.add('is-error');
            regOtpMsg.hidden = false;
          }
        });
    });
  }

  // Register
  if (regForm && cfg.ajaxUrl) {
    regForm.addEventListener('submit', function (e) {
      e.preventDefault();
      showError(regErr, '');
      var name = (document.getElementById('vv-reg-name') || {}).value || '';
      var mobile = (document.getElementById('vv-reg-mobile') || {}).value || '';
      var email = (document.getElementById('vv-reg-email') || {}).value || '';
      var password = (document.getElementById('vv-reg-password') || {}).value || '';
      var confirm = (document.getElementById('vv-reg-confirm') || {}).value || '';
      var terms = regForm.querySelector('input[name=terms]');

      if (name.trim().length < 2) {
        showError(regErr, 'Please enter your full name.');
        return;
      }
      if (!/^[6-9][0-9]{9}$/.test(mobile.trim())) {
        showError(regErr, 'Please enter a valid 10-digit mobile number.');
        return;
      }
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.trim())) {
        showError(regErr, 'Please enter a valid email address.');
        return;
      }
      if (password.length < 6) {
        showError(regErr, 'Password must be at least 6 characters.');
        return;
      }
      if (password !== confirm) {
        showError(regErr, 'Passwords do not match.');
        return;
      }
      if (!terms || !terms.checked) {
        showError(regErr, 'Please accept the Terms & Conditions and Privacy Policy.');
        return;
      }

      setBusy(regForm, true);
      post('vanaveda_modal_register', {
        full_name: name.trim(),
        mobile: mobile.trim(),
        email: email.trim(),
        password: password,
        confirm_password: confirm,
        terms: '1'
      }).then(function (res) {
        setBusy(regForm, false);
        if (res && res.success && res.data) {
          showSuccess(regErr, res.data.message || 'Account created.');
          window.location.href = res.data.redirect || cfg.cartUrl;
        } else {
          showError(regErr, (res && res.data && res.data.message) || 'Could not create your account. Please try again.');
        }
      }).catch(function () {
        setBusy(regForm, false);
        showError(regErr, 'Network error. Please try again.');
      });
    });
  }

  // Open from ?auth=login / ?auth=register (also used by account page redirects)
  var params = new URLSearchParams(window.location.search);
  var authMode = params.get('auth');
  if (authMode === 'login' || authMode === 'register') {
    redirectTarget = params.get('redirect_to') || '';
    openModal(authMode);
  }
})();
