(function () {
  'use strict';

  var cfg = window.vanavedaConfig || {};
  var wizard = document.querySelector('[data-vv-wizard]');
  var currentStep = wizard ? parseInt(wizard.getAttribute('data-initial-step') || '1', 10) : 1;
  var phoneVerified = wizard ? wizard.getAttribute('data-verified') === '1' : false;

  var tabs = wizard ? Array.prototype.slice.call(wizard.querySelectorAll('[data-vv-wiz-tab]')) : [];
  var panes = wizard ? Array.prototype.slice.call(wizard.querySelectorAll('[data-vv-wiz-pane]')) : [];

  var wizPhone = document.getElementById('vv-wiz-phone');
  var wizPhoneChange = document.getElementById('vv-wiz-phone-change');
  var wizOtpWrap = document.getElementById('vv-wiz-otp-wrap');
  var wizOtpCode = document.getElementById('vv-wiz-otp-code');
  var wizResend = document.getElementById('vv-wiz-resend');
  var wizOtpMsg = document.getElementById('vv-wiz-otp-msg');
  var wizStep1Btn = document.getElementById('vv-wiz-step1-btn');

  var phoneInput = document.getElementById('billing_phone');
  var emailInput = document.getElementById('billing_email');
  var pinInput = document.getElementById('billing_postcode');
  var cityInput = document.getElementById('billing_city');
  var stateSelect = document.getElementById('billing_state');
  var areaInput = document.getElementById('billing_address_2');
  var pinMsg = document.getElementById('vv-pin-autofill-msg');

  var verifiedLbl = document.getElementById('vv-wiz-verified-phone-lbl');
  var topPhoneLbl = document.getElementById('vv-top-user-phone');
  var topNameLbl = document.getElementById('vv-top-user-name');
  var addrErr = document.getElementById('vv-wiz-addr-err');

  function goToStep(step) {
    currentStep = step;
    panes.forEach(function (p) {
      p.hidden = parseInt(p.getAttribute('data-vv-wiz-pane') || '0', 10) !== step;
    });
    tabs.forEach(function (t) {
      var s = parseInt(t.getAttribute('data-vv-wiz-tab') || '0', 10);
      t.classList.toggle('is-active', s === step);
      t.classList.toggle('is-done', s < step || (s === 1 && phoneVerified));
    });
    if (step === 2 && pinInput && !pinInput.value.trim()) {
      pinInput.focus();
    } else if (step === 1 && wizPhone) {
      wizPhone.focus();
    }
  }

  tabs.forEach(function (tab) {
    tab.addEventListener('click', function () {
      var target = parseInt(tab.getAttribute('data-vv-wiz-tab') || '1', 10);
      if (target === 1) {
        goToStep(1);
      } else if (target === 2 && (phoneVerified || currentStep >= 2)) {
        goToStep(2);
      } else if (target === 3 && currentStep === 3) {
        goToStep(3);
      }
    });
  });

  // Step 1: Mobile OTP Auto-Send + WebOTP Autofill + Auto-Verify
  var isSending = false;
  var isVerifying = false;
  var lastSentMobile = '';
  var cooldownTimer = null;
  var webOtpAbort = null;

  function showOtpMsg(msg, isErr) {
    if (!wizOtpMsg) return;
    wizOtpMsg.hidden = !msg;
    wizOtpMsg.textContent = msg || '';
    wizOtpMsg.style.color = isErr ? '#9B2C23' : '#2D5A27';
  }

  function setStep1Label(txt, disabled) {
    if (!wizStep1Btn) return;
    var sp = wizStep1Btn.querySelector('span');
    if (sp) sp.textContent = txt;
    else wizStep1Btn.textContent = txt;
    wizStep1Btn.disabled = !!disabled;
  }

  function postAjax(action, payload) {
    var body = new URLSearchParams(Object.assign({ action: action, nonce: cfg.nonce || '' }, payload));
    return fetch(cfg.ajaxUrl || '/wp-admin/admin-ajax.php', {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
      body: body.toString()
    }).then(function (r) { return r.json(); });
  }

  function startCooldown(secs) {
    window.clearInterval(cooldownTimer);
    var left = secs;
    if (!wizResend) return;
    wizResend.hidden = false;
    wizResend.disabled = true;
    wizResend.textContent = 'Resend OTP in ' + left + 's';
    cooldownTimer = window.setInterval(function () {
      left -= 1;
      if (left <= 0) {
        window.clearInterval(cooldownTimer);
        wizResend.disabled = false;
        wizResend.textContent = 'Resend OTP';
      } else {
        wizResend.textContent = 'Resend OTP in ' + left + 's';
      }
    }, 1000);
  }

  function stopWebOtp() {
    if (webOtpAbort) { try { webOtpAbort.abort(); } catch (e) {} webOtpAbort = null; }
  }

  function startWebOtp() {
    stopWebOtp();
    if (!('OTPCredential' in window) || !navigator.credentials || typeof AbortController === 'undefined') return;
    webOtpAbort = new AbortController();
    navigator.credentials.get({ otp: { transport: ['sms'] }, signal: webOtpAbort.signal })
      .then(function (otp) {
        if (otp && otp.code && wizOtpCode) {
          var digits = String(otp.code).replace(/\D/g, '').slice(0, 6);
          if (digits.length === 6) {
            wizOtpCode.value = digits;
            verifyStep1Otp();
          }
        }
      }).catch(function () {});
  }

  function isFakeMobileWiz(val) {
    if (!/^[6-9][0-9]{9}$/.test(val)) return 'Enter a valid 10-digit Indian mobile number (starting with 6-9).';
    if (/(\d)\1{6,}/.test(val) || /^(\d\d)\1{4}$/.test(val)) return 'Test or repeated mobile numbers are not allowed.';
    if (/^(9876543210|9876543211|9876543212|9123456789|6789012345|9999988888|9999999998|8888877777|7777766666|9000000000|8000000000|7000000000|6000000000)$/.test(val)) {
      return 'Demo/test mobile numbers cannot receive OTP.';
    }
    return '';
  }

  function sendStep1Otp(force) {
    if (!wizPhone || isSending) return;
    var val = wizPhone.value.trim();
    var fakeErr = isFakeMobileWiz(val);
    if (fakeErr) {
      if (/^[0-9]{10}$/.test(val)) showOtpMsg(fakeErr, true);
      return;
    }
    if (!force && lastSentMobile === val) return;

    isSending = true;
    showOtpMsg('', false);
    setStep1Label('Sending OTP...', true);
    wizPhone.readOnly = true;

    postAjax('vanaveda_send_otp', { identifier: val, channel: 'mobile', context: 'login' })
      .then(function (res) {
        isSending = false;
        if (res && res.success) {
          lastSentMobile = val;
          if (wizPhoneChange) wizPhoneChange.hidden = false;
          if (wizOtpWrap) wizOtpWrap.hidden = false;
          if (wizOtpCode) { wizOtpCode.value = ''; wizOtpCode.focus(); }
          setStep1Label('Verify & Continue →', false);
          var msgTxt = (res.data && res.data.message) || ('OTP sent to +91 ' + val);
          if (res.data && res.data.customer_name) msgTxt = 'Account: ' + res.data.customer_name + ' ✓ — ' + msgTxt;
          showOtpMsg(msgTxt, false);
          if (res.data && typeof res.data.resends_left === 'number' && res.data.resends_left <= 0) {
            window.clearInterval(cooldownTimer);
            if (wizResend) { wizResend.hidden = false; wizResend.disabled = true; wizResend.textContent = 'Max resends used'; }
          } else {
            startCooldown(30);
          }
          startWebOtp();
        } else {
          wizPhone.readOnly = false;
          setStep1Label('Continue →', false);
          showOtpMsg((res && res.data && res.data.message) || 'Could not send OTP.', true);
        }
      })
      .catch(function () {
        isSending = false;
        wizPhone.readOnly = false;
        setStep1Label('Continue →', false);
        showOtpMsg('Network error. Please try again.', true);
      });
  }

  function verifyStep1Otp() {
    if (!wizPhone || !wizOtpCode || isVerifying) return;
    var val = wizPhone.value.trim();
    var code = wizOtpCode.value.trim();
    if (!/^[6-9][0-9]{9}$/.test(val) || !/^[0-9]{6}$/.test(code)) return;

    isVerifying = true;
    showOtpMsg('', false);
    setStep1Label('Verifying...', true);
    wizOtpCode.readOnly = true;

    postAjax('vanaveda_verify_otp', { identifier: val, channel: 'mobile', code: code, context: 'login' })
      .then(function (res) {
        isVerifying = false;
        if (res && res.success) {
          stopWebOtp();
          window.clearInterval(cooldownTimer);
          phoneVerified = true;
          if (phoneInput) phoneInput.value = val;
          if (verifiedLbl) verifiedLbl.textContent = '✓ +91 ' + val;
          if (topPhoneLbl) topPhoneLbl.textContent = '+91 ' + val;
          setStep1Label('Verified ✓', false);
          goToStep(2);
        } else {
          wizOtpCode.readOnly = false;
          wizOtpCode.select();
          setStep1Label('Verify & Continue →', false);
          showOtpMsg((res && res.data && res.data.message) || 'Invalid OTP. Please retry.', true);
        }
      })
      .catch(function () {
        isVerifying = false;
        wizOtpCode.readOnly = false;
        setStep1Label('Verify & Continue →', false);
        showOtpMsg('Network error. Please try again.', true);
      });
  }

  if (wizPhone) {
    wizPhone.addEventListener('input', function () {
      this.value = this.value.replace(/\D/g, '').slice(0, 10);
      if (this.value.length === 10) sendStep1Otp(false);
      else showOtpMsg('', false);
    });
  }

  if (wizOtpCode) {
    wizOtpCode.addEventListener('input', function () {
      this.value = this.value.replace(/\D/g, '').slice(0, 6);
      if (this.value.length === 6) verifyStep1Otp();
    });
  }

  if (wizPhoneChange) {
    wizPhoneChange.addEventListener('click', function () {
      stopWebOtp();
      window.clearInterval(cooldownTimer);
      lastSentMobile = '';
      if (wizPhone) { wizPhone.readOnly = false; wizPhone.select(); }
      if (wizOtpWrap) wizOtpWrap.hidden = true;
      wizPhoneChange.hidden = true;
      setStep1Label('Continue →', false);
      showOtpMsg('', false);
    });
  }

  if (wizResend) {
    wizResend.addEventListener('click', function () {
      if (!wizResend.disabled) sendStep1Otp(true);
    });
  }

  if (wizStep1Btn) {
    wizStep1Btn.addEventListener('click', function () {
      if (phoneVerified) {
        goToStep(2);
        return;
      }
      if (!wizOtpWrap || wizOtpWrap.hidden) {
        var v = wizPhone ? wizPhone.value.trim() : '';
        if (!/^[6-9][0-9]{9}$/.test(v)) {
          showOtpMsg('Please enter a valid 10-digit Indian mobile number.', true);
          if (wizPhone) wizPhone.focus();
          return;
        }
        sendStep1Otp(false);
      } else {
        var c = wizOtpCode ? wizOtpCode.value.trim() : '';
        if (!/^[0-9]{6}$/.test(c)) {
          showOtpMsg('Please enter the 6-digit OTP.', true);
          if (wizOtpCode) wizOtpCode.focus();
          return;
        }
        verifyStep1Otp();
      }
    });
  }

  var editPhoneBtn = document.getElementById('vv-wiz-edit-phone');
  if (editPhoneBtn) {
    editPhoneBtn.addEventListener('click', function () {
      goToStep(1);
    });
  }

  // Saved address picker
  document.querySelectorAll('.vv-saved-addr-radio').forEach(function (radio) {
    radio.addEventListener('change', function () {
      if (!radio.checked) return;
      try {
        var addr = JSON.parse(radio.getAttribute('data-addr') || '{}');
        var names = (addr.name || '').split(' ');
        var fn = document.getElementById('billing_first_name');
        var ln = document.getElementById('billing_last_name');
        var st = document.getElementById('billing_address_1');
        if (fn && names[0]) fn.value = names[0];
        if (ln) ln.value = names.slice(1).join(' ');
        if (st && addr.address) st.value = addr.address;
        if (cityInput && addr.city) cityInput.value = addr.city;
        if (pinInput && addr.postcode) pinInput.value = addr.postcode;
        if (phoneInput && addr.phone) phoneInput.value = String(addr.phone).replace(/\D/g, '').slice(-10);
      } catch (err) {}
    });
  });

  if (phoneInput) {
    phoneInput.addEventListener('input', function () {
      this.value = this.value.replace(/\D/g, '').slice(0, 10);
    });
  }

  // PIN Code -> Auto-fill Area, City & State
  var lastPinLookedUp = '';

  function matchStateOption(stateName) {
    if (!stateSelect || !stateName) return;
    var norm = stateName.trim().toLowerCase();
    var aliases = {
      'nct of delhi': 'delhi',
      'orissa': 'odisha',
      'jammu & kashmir': 'jammu and kashmir',
      'andaman & nicobar islands': 'andaman and nicobar islands',
      'dadra and nagar haveli and daman and diu': 'dadra and nagar haveli'
    };
    var target = aliases[norm] || norm;
    Array.prototype.some.call(stateSelect.options, function (opt) {
      var txt = (opt.text || '').trim().toLowerCase();
      if (txt === target || txt.indexOf(target) !== -1 || target.indexOf(txt) !== -1) {
        if (opt.value) {
          stateSelect.value = opt.value;
          stateSelect.dispatchEvent(new Event('change', { bubbles: true }));
          return true;
        }
      }
      return false;
    });
  }

  function lookupPin(pin) {
    if (!/^[1-9][0-9]{5}$/.test(pin) || pin === lastPinLookedUp) return;
    lastPinLookedUp = pin;
    if (pinMsg) {
      pinMsg.hidden = false;
      pinMsg.textContent = 'Detecting city & state...';
      pinMsg.style.color = '#5F6E5F';
    }
    fetch('https://api.postalpincode.in/pincode/' + pin)
      .then(function (r) { return r.json(); })
      .then(function (data) {
        var row = Array.isArray(data) ? data[0] : null;
        if (row && row.Status === 'Success' && Array.isArray(row.PostOffice) && row.PostOffice.length) {
          var po = row.PostOffice[0];
          var areaVal = po.Block && po.Block !== 'NA' ? po.Block : (po.Name || '');
          var cityVal = po.District || po.Block || po.Name || '';
          var stateVal = po.State || '';
          if (areaInput && !areaInput.value.trim() && areaVal) areaInput.value = areaVal;
          if (cityInput && cityVal) cityInput.value = cityVal;
          if (stateVal) matchStateOption(stateVal);
          if (pinMsg) {
            pinMsg.hidden = false;
            pinMsg.textContent = cityVal + (stateVal ? ', ' + stateVal : '') + ' ✓';
            pinMsg.style.color = '#2D5A27';
          }
          if (window.jQuery) window.jQuery(document.body).trigger('update_checkout');
        } else if (pinMsg) {
          pinMsg.hidden = false;
          pinMsg.textContent = 'Enter City & State manually.';
          pinMsg.style.color = '#9B2C23';
        }
      })
      .catch(function () {
        if (pinMsg) pinMsg.hidden = true;
      });
  }

  if (pinInput) {
    pinInput.addEventListener('input', function () {
      this.value = this.value.replace(/\D/g, '').slice(0, 6);
      if (this.value.length === 6) lookupPin(this.value);
      else if (pinMsg) pinMsg.hidden = true;
    });
    if (/^[1-9][0-9]{5}$/.test((pinInput.value || '').trim()) && cityInput && !cityInput.value.trim()) {
      lookupPin(pinInput.value.trim());
    }
  }

  // Step 2 -> Step 3 validation & summary population
  var toPaymentBtn = document.getElementById('vv-wiz-to-payment');
  if (toPaymentBtn) {
    toPaymentBtn.addEventListener('click', function () {
      var fn = document.getElementById('billing_first_name');
      var ln = document.getElementById('billing_last_name');
      var a1 = document.getElementById('billing_address_1');
      var checks = [
        { el: pinInput, ok: pinInput && /^[1-9][0-9]{5}$/.test(pinInput.value.trim()), msg: 'Please enter a valid 6-digit Pincode.' },
        { el: phoneInput, ok: phoneInput && /^[6-9][0-9]{9}$/.test(phoneInput.value.trim()), msg: 'Please enter a valid 10-digit mobile number.' },
        { el: fn, ok: fn && fn.value.trim().length > 0, msg: 'Please enter your First name.' },
        { el: ln, ok: ln && ln.value.trim().length > 0, msg: 'Please enter your Last name.' },
        { el: a1, ok: a1 && a1.value.trim().length > 0, msg: 'Please enter your House / Flat / Building.' },
        { el: cityInput, ok: cityInput && cityInput.value.trim().length > 0, msg: 'Please enter your City.' },
        { el: stateSelect, ok: stateSelect && stateSelect.value.trim().length > 0, msg: 'Please select your State.' }
      ];
      for (var i = 0; i < checks.length; i++) {
        if (!checks[i].ok) {
          if (addrErr) { addrErr.hidden = false; addrErr.textContent = checks[i].msg; }
          if (checks[i].el) checks[i].el.focus();
          return;
        }
      }
      if (addrErr) addrErr.hidden = true;

      var fullName = fn.value.trim() + ' ' + ln.value.trim();
      var stateTxt = stateSelect.options[stateSelect.selectedIndex] ? stateSelect.options[stateSelect.selectedIndex].text : stateSelect.value;
      var fullAddr = [a1.value.trim(), areaInput ? areaInput.value.trim() : '', cityInput.value.trim(), stateTxt + ' — ' + pinInput.value.trim()].filter(Boolean).join(', ');
      var typeRadio = document.querySelector('input[name="vv_address_type"]:checked');

      var sumType = document.getElementById('vv-wiz-sum-type');
      var sumName = document.getElementById('vv-wiz-sum-name');
      var sumAddr = document.getElementById('vv-wiz-sum-addr');
      var sumPhone = document.getElementById('vv-wiz-sum-phone');
      if (sumType) sumType.textContent = typeRadio ? typeRadio.value : 'Home';
      if (sumName) sumName.textContent = fullName;
      if (sumAddr) sumAddr.textContent = fullAddr;
      if (sumPhone) sumPhone.textContent = '+91 ' + phoneInput.value.trim();
      if (topNameLbl) topNameLbl.textContent = fullName;
      if (topPhoneLbl) topPhoneLbl.textContent = '+91 ' + phoneInput.value.trim();

      goToStep(3);
    });
  }

  var editAddrBtn = document.getElementById('vv-wiz-edit-addr');
  if (editAddrBtn) {
    editAddrBtn.addEventListener('click', function () {
      goToStep(2);
    });
  }

  var proxyPlaceOrder = document.getElementById('vv-wiz-place-order-proxy');
  if (proxyPlaceOrder) {
    proxyPlaceOrder.addEventListener('click', function () {
      var realBtn = document.getElementById('place_order');
      if (realBtn) realBtn.click();
    });
  }

  // Inline Discount Coupon Apply via WooCommerce AJAX
  var couponBtn = document.getElementById('vv-checkout-coupon-btn');
  var couponInput = document.getElementById('vv-checkout-coupon-input');
  var couponMsg = document.getElementById('vv-checkout-coupon-msg');
  if (couponBtn && couponInput) {
    couponBtn.addEventListener('click', function () {
      var code = (couponInput.value || '').trim();
      if (!code) {
        if (couponMsg) { couponMsg.hidden = false; couponMsg.textContent = 'Enter a coupon code.'; couponMsg.style.color = '#9B2C23'; }
        return;
      }
      var wcUrl = (cfg.wcCartAjaxUrl || '/?wc-ajax=%%endpoint%%').replace('%%endpoint%%', 'apply_coupon');
      var sec = (window.wc_checkout_params && window.wc_checkout_params.apply_coupon_nonce) ? window.wc_checkout_params.apply_coupon_nonce : '';
      var body = new URLSearchParams({ coupon_code: code, security: sec });
      couponBtn.disabled = true;
      fetch(wcUrl, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
        body: body.toString()
      })
        .then(function (r) { return r.text(); })
        .then(function (html) {
          couponBtn.disabled = false;
          var tmp = document.createElement('div');
          tmp.innerHTML = html || '';
          var txt = (tmp.textContent || '').trim();
          if (couponMsg) {
            couponMsg.hidden = !txt;
            couponMsg.textContent = txt;
            couponMsg.style.color = /error|not exist|invalid|sorry|removed/i.test(txt) ? '#9B2C23' : '#2D5A27';
          }
          if (window.jQuery) window.jQuery(document.body).trigger('update_checkout');
        })
        .catch(function () { couponBtn.disabled = false; });
    });
  }

  // Show processing overlay when submitting checkout form (auto-fill synthetic email if left blank)
  var checkoutForm = document.querySelector('form.woocommerce-checkout');
  var overlay = document.getElementById('payment-processing-overlay');
  if (checkoutForm) {
    checkoutForm.addEventListener('submit', function () {
      if (emailInput && !emailInput.value.trim() && phoneInput && /^[0-9]{10}$/.test(phoneInput.value.trim())) {
        emailInput.value = 'mobile_' + phoneInput.value.trim() + '@phone.namoayurveda.local';
      }
      if (overlay && checkoutForm.checkValidity()) {
        overlay.removeAttribute('hidden');
      }
    });
  }
})();
