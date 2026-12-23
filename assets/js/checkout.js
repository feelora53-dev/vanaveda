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

  // Checkout Mobile / Email OTP Send & Verify
  var checkoutOtpChannel = 'email';
  var sendOtpBtn = document.getElementById('checkout-send-otp-btn');
  var verifyOtpBtn = document.getElementById('checkout-verify-otp-btn');
  var otpMsg = document.getElementById('checkout-otp-msg');
  var phoneInput = document.getElementById('billing_phone');
  var emailInput = document.getElementById('billing_email');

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

  // Show processing overlay when submitting checkout form
  var checkoutForm = document.querySelector('form.woocommerce-checkout');
  var overlay = document.getElementById('payment-processing-overlay');
  if (checkoutForm && overlay) {
    checkoutForm.addEventListener('submit', function () {
      if (checkoutForm.checkValidity()) {
        overlay.removeAttribute('hidden');
      }
    });
  }
})();
