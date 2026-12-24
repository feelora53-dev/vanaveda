(function () {
  'use strict';

  var cfg = window.vanavedaConfig || {};

  // Populate address fields when selecting a saved address card
  document.querySelectorAll('.vv-saved-addr-radio').forEach(function (radio) {
    radio.addEventListener('change', function () {
      if (!radio.checked) return;
      try {
        var addr = JSON.parse(radio.getAttribute('data-addr') || '{}');
        var names = (addr.name || '').split(' ');
        var fn = document.getElementById('billing_first_name');
        var ln = document.getElementById('billing_last_name');
        var st = document.getElementById('billing_address_1');
        var ct = document.getElementById('billing_city');
        var pc = document.getElementById('billing_postcode');
        var ph = document.getElementById('billing_phone');
        if (fn && names[0]) fn.value = names[0];
        if (ln) ln.value = names.slice(1).join(' ');
        if (st && addr.address) st.value = addr.address;
        if (ct && addr.city) ct.value = addr.city;
        if (pc && addr.postcode) pc.value = addr.postcode;
        if (ph && addr.phone) ph.value = addr.phone;
      } catch (err) {
        // Ignore malformed JSON
      }
    });
  });

  // Payment method panel visibility
  document.querySelectorAll('input[name="payment_method"]').forEach(function (radio) {
    radio.addEventListener('change', function () {
      document.querySelectorAll('.payment_box').forEach(function (box) {
        box.style.display = box.classList.contains('payment_method_' + radio.value) ? 'block' : 'none';
      });
    });
  });

  // Checkout Mobile OTP Send & Verify (Mobile-first)
  var checkoutOtpChannel = 'mobile';
  var sendOtpBtn = document.getElementById('checkout-send-otp-btn');
  var verifyOtpBtn = document.getElementById('checkout-verify-otp-btn');
  var otpMsg = document.getElementById('checkout-otp-msg');
  var phoneInput = document.getElementById('billing_phone');
  var emailInput = document.getElementById('billing_email');
  var otpCodeInput = document.getElementById('checkout-otp-code');

  if (phoneInput) {
    phoneInput.addEventListener('input', function () {
      this.value = this.value.replace(/\D/g, '').slice(0, 10);
    });
  }
  if (otpCodeInput) {
    otpCodeInput.addEventListener('input', function () {
      this.value = this.value.replace(/\D/g, '').slice(0, 6);
      if (this.value.length === 6 && verifyOtpBtn && !verifyOtpBtn.disabled) {
        verifyOtpBtn.click();
      }
    });
  }

  // PIN Code -> Auto-fill City & State via India Post API
  var pinInput = document.getElementById('billing_postcode');
  var cityInput = document.getElementById('billing_city');
  var stateSelect = document.getElementById('billing_state');
  var pinMsg = document.getElementById('vv-pin-autofill-msg');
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
          var areaInput = document.getElementById('billing_address_2');
          if (areaInput && !areaInput.value.trim() && areaVal) areaInput.value = areaVal;
          if (cityInput && cityVal) cityInput.value = cityVal;
          if (stateVal) matchStateOption(stateVal);
          if (pinMsg) {
            pinMsg.hidden = false;
            pinMsg.textContent = cityVal + (stateVal ? ', ' + stateVal : '') + ' ✓';
            pinMsg.style.color = '#2D5A27';
          }
          if (window.jQuery) {
            window.jQuery(document.body).trigger('update_checkout');
          }
        } else if (pinMsg) {
          pinMsg.hidden = false;
          pinMsg.textContent = 'Could not auto-detect PIN. Please enter City & State.';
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
      if (this.value.length === 6) {
        lookupPin(this.value);
      } else if (pinMsg) {
        pinMsg.hidden = true;
      }
    });
    if (/^[1-9][0-9]{5}$/.test((pinInput.value || '').trim()) && cityInput && !cityInput.value.trim()) {
      lookupPin(pinInput.value.trim());
    }
  }

  function getCheckoutIdentifier() {
    return checkoutOtpChannel === 'email'
      ? (emailInput ? emailInput.value.trim() : '')
      : (phoneInput ? phoneInput.value.trim() : '');
  }

  function validCheckoutIdentifier(val) {
    if (checkoutOtpChannel === 'email') {
      return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val);
    }
    return /^[0-9]{10}$/.test(val.replace(/[^0-9]/g, '').slice(-10));
  }

  document.querySelectorAll('[data-checkout-otp-channel]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      checkoutOtpChannel = btn.getAttribute('data-checkout-otp-channel') === 'mobile' ? 'mobile' : 'email';
      document.querySelectorAll('[data-checkout-otp-channel]').forEach(function (b) {
        b.classList.toggle('is-active', b.getAttribute('data-checkout-otp-channel') === checkoutOtpChannel);
      });
      if (sendOtpBtn) {
        sendOtpBtn.textContent = checkoutOtpChannel === 'email' ? 'Send Email OTP' : 'Send SMS OTP';
      }
      if (otpMsg) otpMsg.hidden = true;
    });
  });

  if (sendOtpBtn && cfg.ajaxUrl) {
    sendOtpBtn.addEventListener('click', function () {
      var identifier = getCheckoutIdentifier();
      if (!validCheckoutIdentifier(identifier)) {
        if (otpMsg) {
          otpMsg.hidden = false;
          otpMsg.textContent = checkoutOtpChannel === 'email'
            ? 'Please enter a valid Email address above first.'
            : 'Please enter a valid 10-digit Mobile number above first.';
          otpMsg.classList.remove('text-primary');
          otpMsg.classList.add('text-error');
        }
        return;
      }
      sendOtpBtn.disabled = true;
      var fd = new FormData();
      fd.append('action', 'vanaveda_send_otp');
      fd.append('nonce', cfg.nonce || '');
      fd.append('identifier', identifier);
      fd.append('channel', checkoutOtpChannel);
      fd.append('context', 'checkout');
      fetch(cfg.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          sendOtpBtn.disabled = false;
          if (otpMsg && res && res.data) {
            otpMsg.hidden = false;
            otpMsg.textContent = res.data.message;
            otpMsg.classList.toggle('text-primary', !!(res && res.success));
            otpMsg.classList.toggle('text-error', !(res && res.success));
          }
        })
        .catch(function () {
          sendOtpBtn.disabled = false;
          if (otpMsg) {
            otpMsg.hidden = false;
            otpMsg.textContent = 'Network error. Please try again.';
            otpMsg.classList.remove('text-primary');
            otpMsg.classList.add('text-error');
          }
        });
    });
  }

  if (verifyOtpBtn && cfg.ajaxUrl) {
    verifyOtpBtn.addEventListener('click', function () {
      var identifier = getCheckoutIdentifier();
      var code = document.getElementById('checkout-otp-code');
      var codeVal = code ? code.value.trim() : '';
      if (!validCheckoutIdentifier(identifier) || !/^[0-9]{6}$/.test(codeVal)) {
        if (otpMsg) {
          otpMsg.hidden = false;
          otpMsg.textContent = 'Please enter your contact detail above and 6-digit OTP.';
          otpMsg.classList.remove('text-primary');
          otpMsg.classList.add('text-error');
        }
        return;
      }
      verifyOtpBtn.disabled = true;
      var fd = new FormData();
      fd.append('action', 'vanaveda_verify_otp');
      fd.append('nonce', cfg.nonce || '');
      fd.append('identifier', identifier);
      fd.append('channel', checkoutOtpChannel);
      fd.append('code', codeVal);
      fd.append('context', 'checkout');
      fetch(cfg.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          verifyOtpBtn.disabled = false;
          if (res && res.success) {
            var badge = document.getElementById('otp-verified-badge');
            var row = document.getElementById('otp-input-row');
            var sw = document.querySelector('.vv-checkout-otp-switch');
            if (badge) badge.hidden = false;
            if (row) row.hidden = true;
            if (sw) sw.hidden = true;
            if (otpMsg) {
              otpMsg.hidden = false;
              otpMsg.classList.remove('text-error');
              otpMsg.classList.add('text-primary');
              otpMsg.textContent = (res.data && res.data.message) || 'Verified.';
            }
          } else if (otpMsg && res && res.data) {
            otpMsg.hidden = false;
            otpMsg.classList.remove('text-primary');
            otpMsg.classList.add('text-error');
            otpMsg.textContent = res.data.message;
          }
        })
        .catch(function () {
          verifyOtpBtn.disabled = false;
          if (otpMsg) {
            otpMsg.hidden = false;
            otpMsg.textContent = 'Network error. Please try again.';
            otpMsg.classList.remove('text-primary');
            otpMsg.classList.add('text-error');
          }
        });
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
        if (couponMsg) {
          couponMsg.hidden = false;
          couponMsg.textContent = 'Enter a coupon code.';
          couponMsg.style.color = '#9B2C23';
        }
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
          if (window.jQuery) {
            window.jQuery(document.body).trigger('update_checkout');
          }
        })
        .catch(function () {
          couponBtn.disabled = false;
        });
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
