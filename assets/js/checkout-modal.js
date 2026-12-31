(function () {
  'use strict';

  var cfg = window.vanavedaConfig || {};
  var modal = document.getElementById('vv-cm-modal');
  if (!modal) return;

  var state = null;
  var curStep = 1;
  var phoneVerified = false;
  var isSending = false;
  var isVerifying = false;
  var lastSentMob = '';
  var cooldownTimer = null;
  var webOtpAbort = null;
  var lastPin = '';

  var tabs = Array.prototype.slice.call(modal.querySelectorAll('[data-vv-cm-tab]'));
  var panes = Array.prototype.slice.call(modal.querySelectorAll('[data-vv-cm-pane]'));

  var sumToggle = document.getElementById('vv-cm-summary-toggle');
  var sumBody = document.getElementById('vv-cm-summary-body');
  var sumCount = document.getElementById('vv-cm-summary-count');
  var sumTotal = document.getElementById('vv-cm-summary-total');
  var itemsEl = document.getElementById('vv-cm-items');
  var totalsEl = document.getElementById('vv-cm-totals');
  var couponIn = document.getElementById('vv-cm-coupon-in');
  var couponBtn = document.getElementById('vv-cm-coupon-btn');
  var couponMsg = document.getElementById('vv-cm-coupon-msg');

  var phoneEl = document.getElementById('vv-cm-phone');
  var phoneChange = document.getElementById('vv-cm-phone-change');
  var otpWrap = document.getElementById('vv-cm-otp-wrap');
  var otpEl = document.getElementById('vv-cm-otp');
  var resendBtn = document.getElementById('vv-cm-resend');
  var s1Msg = document.getElementById('vv-cm-s1-msg');
  var s1Btn = document.getElementById('vv-cm-s1-btn');

  var verPill = document.getElementById('vv-cm-ver-pill');
  var savedList = document.getElementById('vv-cm-saved-list');
  var pinEl = document.getElementById('vv-cm-pin');
  var pinMsg = document.getElementById('vv-cm-pin-msg');
  var recPhoneEl = document.getElementById('vv-cm-rec-phone');
  var fnEl = document.getElementById('vv-cm-fn');
  var lnEl = document.getElementById('vv-cm-ln');
  var a1El = document.getElementById('vv-cm-a1');
  var a2El = document.getElementById('vv-cm-a2');
  var cityEl = document.getElementById('vv-cm-city');
  var stateEl = document.getElementById('vv-cm-state');
  var emailEl = document.getElementById('vv-cm-email');
  var s2Msg = document.getElementById('vv-cm-s2-msg');
  var s2Btn = document.getElementById('vv-cm-s2-btn');

  var shipWrap = document.getElementById('vv-cm-ship-wrap');
  var s3Msg = document.getElementById('vv-cm-s3-msg');
  var placeBtn = document.getElementById('vv-cm-place-btn');

  function post(action, payload) {
    var body = new URLSearchParams(Object.assign({ action: action, nonce: cfg.nonce || '' }, payload || {}));
    return fetch(cfg.ajaxUrl || '/wp-admin/admin-ajax.php', {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
      body: body.toString()
    }).then(function (r) { return r.json(); });
  }

  function showStep(step) {
    curStep = step;
    panes.forEach(function (p) {
      p.hidden = parseInt(p.getAttribute('data-vv-cm-pane') || '0', 10) !== step;
    });
    tabs.forEach(function (t) {
      var s = parseInt(t.getAttribute('data-vv-cm-tab') || '0', 10);
      t.classList.toggle('is-active', s === step);
      t.classList.toggle('is-done', s < step || (s === 1 && phoneVerified));
    });
    if (step === 1 && phoneEl) phoneEl.focus();
    else if (step === 2 && pinEl && !pinEl.value.trim()) pinEl.focus();
  }

  tabs.forEach(function (t) {
    t.addEventListener('click', function () {
      var s = parseInt(t.getAttribute('data-vv-cm-tab') || '1', 10);
      if (s === 1) showStep(1);
      else if (s === 2 && (phoneVerified || curStep >= 2)) showStep(2);
      else if (s === 3 && curStep === 3) showStep(3);
    });
  });

  function renderSummary(st) {
    if (!st || st.empty) return;
    if (sumCount) sumCount.textContent = st.itemCount + (st.itemCount === 1 ? ' item' : ' items');
    if (sumTotal) sumTotal.textContent = st.total || '';
    if (placeBtn) placeBtn.textContent = 'Place Order · ' + (st.total || '') + ' →';

    if (itemsEl) {
      itemsEl.innerHTML = '';
      (st.items || []).forEach(function (it) {
        var row = document.createElement('div');
        row.className = 'vv-cm-item-row';
        var img = document.createElement('img');
        img.src = it.image || '';
        img.alt = it.name || '';
        var info = document.createElement('div');
        info.className = 'vv-cm-item-info';
        var nm = document.createElement('div');
        nm.className = 'vv-cm-item-name';
        nm.textContent = it.name || '';
        var q = document.createElement('div');
        q.className = 'vv-cm-item-qty';
        q.textContent = 'Qty: ' + (it.qty || 1);
        info.appendChild(nm);
        info.appendChild(q);
        var pr = document.createElement('strong');
        pr.textContent = it.subtotal || '';
        row.appendChild(img);
        row.appendChild(info);
        row.appendChild(pr);
        itemsEl.appendChild(row);
      });
    }

    if (totalsEl) {
      var html = '<div class="vv-cm-tot-row"><span>Subtotal</span><span>' + (st.subtotal || '') + '</span></div>';
      if (st.discount > 0) {
        html += '<div class="vv-cm-tot-row"><span>Discount</span><span>-' + (st.discountText || '') + '</span></div>';
      }
      html += '<div class="vv-cm-tot-row"><span>Shipping</span><span>' + (st.shippingText || 'Free') + '</span></div>';
      html += '<div class="vv-cm-tot-row is-grand"><span>Total</span><span>' + (st.total || '') + '</span></div>';
      totalsEl.innerHTML = html;
    }

    if (shipWrap) {
      shipWrap.innerHTML = '';
      var rates = st.shippingRates || [];
      if (rates.length > 1) {
        rates.forEach(function (rt) {
          var lbl = document.createElement('label');
          lbl.className = 'vv-cm-ship-opt';
          var left = document.createElement('span');
          var inp = document.createElement('input');
          inp.type = 'radio';
          inp.name = 'vv_cm_ship';
          inp.value = rt.id;
          inp.checked = !!rt.selected;
          inp.addEventListener('change', function () {
            if (!inp.checked) return;
            post('vanaveda_cm_shipping', { rate_id: rt.id }).then(function (res) {
              if (res && res.success && res.data) {
                state = res.data;
                renderSummary(state);
              }
            });
          });
          left.appendChild(inp);
          left.appendChild(document.createTextNode(rt.label));
          var cost = document.createElement('strong');
          cost.textContent = rt.costText;
          lbl.appendChild(left);
          lbl.appendChild(cost);
          shipWrap.appendChild(lbl);
        });
      }
    }
  }

  function fillPrefill(st) {
    var pf = (st && st.prefill) || {};
    if (pf.phone && phoneEl && !phoneEl.value) phoneEl.value = pf.phone;
    if (pf.phone && recPhoneEl && !recPhoneEl.value) recPhoneEl.value = pf.phone;
    if (pf.first_name && fnEl && !fnEl.value) fnEl.value = pf.first_name;
    if (pf.last_name && lnEl && !lnEl.value) lnEl.value = pf.last_name;
    if (pf.email && emailEl && !emailEl.value) emailEl.value = pf.email;
    if (pf.postcode && pinEl && !pinEl.value) pinEl.value = pf.postcode;
    if (pf.address_1 && a1El && !a1El.value) a1El.value = pf.address_1;
    if (pf.address_2 && a2El && !a2El.value) a2El.value = pf.address_2;
    if (pf.city && cityEl && !cityEl.value) cityEl.value = pf.city;
    if (pf.state && stateEl && !stateEl.value) stateEl.value = pf.state;
    if (verPill && pf.phone) verPill.textContent = '✓ +91 ' + pf.phone;

    if (savedList) {
      savedList.innerHTML = '';
      var addrs = (st && st.savedAddrs) || [];
      if (addrs.length) {
        savedList.hidden = false;
        addrs.forEach(function (sa, idx) {
          var btn = document.createElement('button');
          btn.type = 'button';
          btn.className = 'vv-cm-saved-btn' + (idx === 0 ? ' is-picked' : '');
          btn.textContent = (sa.name || '') + ' — ' + [sa.address, sa.city, sa.postcode].filter(Boolean).join(', ');
          btn.addEventListener('click', function () {
            savedList.querySelectorAll('.vv-cm-saved-btn').forEach(function (b) { b.classList.remove('is-picked'); });
            btn.classList.add('is-picked');
            var parts = (sa.name || '').split(' ');
            if (fnEl) fnEl.value = parts[0] || '';
            if (lnEl) lnEl.value = parts.slice(1).join(' ');
            if (a1El && sa.address) a1El.value = sa.address;
            if (cityEl && sa.city) cityEl.value = sa.city;
            if (pinEl && sa.postcode) pinEl.value = sa.postcode;
            if (recPhoneEl && sa.phone) recPhoneEl.value = String(sa.phone).replace(/\D/g, '').slice(-10);
          });
          savedList.appendChild(btn);
        });
      } else {
        savedList.hidden = true;
      }
    }
  }

  function openModal(preferredStep) {
    modal.removeAttribute('hidden');
    document.documentElement.classList.add('vv-cm-lock');
    post('vanaveda_cm_state').then(function (res) {
      if (!res || !res.success || !res.data) {
        showStep(1);
        showS1((res && res.data && res.data.message) || 'Session expired — please refresh the page and try again.', true);
        return;
      }
      if (res.data.empty) {
        closeModal();
        if (window.VVCartDrawer) window.VVCartDrawer.open();
        return;
      }
      state = res.data;
      phoneVerified = !!state.verified;
      renderSummary(state);
      fillPrefill(state);
      var targetStep = phoneVerified ? 2 : 1;
      var pf = state.prefill || {};
      if (preferredStep === 3 && phoneVerified && pf.first_name && pf.phone && pf.address_1 && pf.postcode && pf.city && pf.state) {
        targetStep = 3;
      }
      showStep(targetStep);
    });
  }

  function closeModal() {
    if (webOtpAbort) { try { webOtpAbort.abort(); } catch (e) {} }
    window.clearInterval(cooldownTimer);
    modal.setAttribute('hidden', '');
    document.documentElement.classList.remove('vv-cm-lock');
  }

  window.VVCheckoutModal = { open: openModal, close: closeModal };

  if (sumToggle && sumBody) {
    sumToggle.addEventListener('click', function () {
      var exp = sumToggle.getAttribute('aria-expanded') === 'true';
      sumToggle.setAttribute('aria-expanded', String(!exp));
      sumBody.hidden = exp;
    });
  }

  modal.querySelectorAll('[data-vv-cm-close]').forEach(function (el) {
    el.addEventListener('click', closeModal);
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && !modal.hasAttribute('hidden')) closeModal();
  });

  // Intercept Cart Drawer "Buy Now" & Cart Page "Proceed to checkout"
  document.addEventListener('click', function (e) {
    var trig = e.target.closest('.vv-cd-buy, [data-vv-checkout-open], .wc-proceed-to-checkout a.checkout-button');
    if (!trig) return;
    e.preventDefault();
    if (window.VVCartDrawer && typeof window.VVCartDrawer.close === 'function') {
      window.VVCartDrawer.close();
    }
    openModal();
  });

  // Coupon Apply
  if (couponBtn && couponIn) {
    function showCouponErr(msg) {
      if (!couponMsg) return;
      couponMsg.hidden = false;
      couponMsg.textContent = msg;
      couponMsg.classList.add('is-err');
    }
    couponBtn.addEventListener('click', function () {
      var code = couponIn.value.trim();
      couponBtn.disabled = true;
      post('vanaveda_cm_coupon', { op: 'apply', code: code }).then(function (res) {
        couponBtn.disabled = false;
        if (res && res.success && res.data) {
          state = res.data;
          renderSummary(state);
          if (couponMsg) {
            couponMsg.hidden = !state.message;
            couponMsg.textContent = state.message || '';
            couponMsg.classList.toggle('is-err', !state.ok);
          }
        } else {
          var errMsg = (res && res.data && typeof res.data.message === 'string' && res.data.message) ? res.data.message : ((cfg.i18n && cfg.i18n.errorGeneric) || 'Unable to apply coupon right now. Please try again.');
          showCouponErr(errMsg);
        }
      }).catch(function () {
        couponBtn.disabled = false;
        showCouponErr((cfg.i18n && cfg.i18n.errorGeneric) || 'Unable to apply coupon right now. Please try again.');
      });
    });
  }

  // Step 1: Auto-Send & Auto-Verify OTP
  function showS1(msg, err) {
    if (!s1Msg) return;
    s1Msg.hidden = !msg;
    s1Msg.textContent = msg || '';
    s1Msg.classList.toggle('is-err', !!err);
  }

  function startCooldown(secs) {
    window.clearInterval(cooldownTimer);
    var left = secs;
    if (!resendBtn) return;
    resendBtn.hidden = false;
    resendBtn.disabled = true;
    resendBtn.textContent = 'Resend in ' + left + 's';
    cooldownTimer = window.setInterval(function () {
      left -= 1;
      if (left <= 0) {
        window.clearInterval(cooldownTimer);
        resendBtn.disabled = false;
        resendBtn.textContent = 'Resend OTP';
      } else {
        resendBtn.textContent = 'Resend in ' + left + 's';
      }
    }, 1000);
  }

  function startWebOtp() {
    if (webOtpAbort) { try { webOtpAbort.abort(); } catch (e) {} }
    if (!('OTPCredential' in window) || !navigator.credentials || typeof AbortController === 'undefined') return;
    webOtpAbort = new AbortController();
    navigator.credentials.get({ otp: { transport: ['sms'] }, signal: webOtpAbort.signal })
      .then(function (otp) {
        if (otp && otp.code && otpEl) {
          var d = String(otp.code).replace(/\D/g, '').slice(0, 6);
          if (d.length === 6) { otpEl.value = d; verifyS1(); }
        }
      }).catch(function () {});
  }

  function isFakeMobileCm(val) {
    if (!/^[6-9][0-9]{9}$/.test(val)) return 'Enter a valid 10-digit Indian mobile (6-9).';
    if (/(\d)\1{6,}/.test(val) || /^(\d\d)\1{4}$/.test(val)) return 'Test or repeated mobile numbers are not allowed.';
    if (/^(9876543210|9876543211|9876543212|9123456789|6789012345|9999988888|9999999998|8888877777|7777766666|9000000000|8000000000|7000000000|6000000000)$/.test(val)) {
      return 'Demo/test mobile numbers cannot receive OTP.';
    }
    return '';
  }

  function sendS1(force) {
    if (!phoneEl || isSending) return;
    var val = phoneEl.value.trim();
    var fakeErr = isFakeMobileCm(val);
    if (fakeErr) {
      if (/^[0-9]{10}$/.test(val)) showS1(fakeErr, true);
      return;
    }
    if (!force && lastSentMob === val) return;
    isSending = true;
    s1Btn.disabled = true;
    s1Btn.textContent = 'Sending OTP...';
    phoneEl.readOnly = true;
    showS1('', false);

    post('vanaveda_send_otp', { identifier: val, channel: 'mobile', context: 'login' }).then(function (res) {
      isSending = false;
      if (res && res.success) {
        lastSentMob = val;
        if (phoneChange) phoneChange.hidden = false;
        if (otpWrap) otpWrap.hidden = false;
        if (otpEl) { otpEl.value = ''; otpEl.focus(); }
        s1Btn.disabled = false;
        s1Btn.textContent = 'Verify & Continue →';
        var msgTxt = (res.data && res.data.message) || ('OTP sent to +91 ' + val);
        if (res.data && res.data.customer_name) msgTxt = 'Account: ' + res.data.customer_name + ' ✓ — ' + msgTxt;
        showS1(msgTxt, false);
        if (res.data && typeof res.data.resends_left === 'number' && res.data.resends_left <= 0) {
          window.clearInterval(cooldownTimer);
          if (resendBtn) { resendBtn.hidden = false; resendBtn.disabled = true; resendBtn.textContent = 'Max resends used'; }
        } else {
          startCooldown(30);
        }
        startWebOtp();
      } else {
        phoneEl.readOnly = false;
        s1Btn.disabled = false;
        s1Btn.textContent = 'Continue →';
        showS1((res && res.data && res.data.message) || 'Could not send OTP.', true);
      }
    }).catch(function () {
      isSending = false;
      phoneEl.readOnly = false;
      s1Btn.disabled = false;
      s1Btn.textContent = 'Continue →';
      showS1('Network error. Try again.', true);
    });
  }

  function verifyS1() {
    if (!phoneEl || !otpEl || isVerifying) return;
    var val = phoneEl.value.trim();
    var code = otpEl.value.trim();
    if (!/^[6-9][0-9]{9}$/.test(val) || !/^[0-9]{6}$/.test(code)) return;
    isVerifying = true;
    s1Btn.disabled = true;
    s1Btn.textContent = 'Verifying...';
    otpEl.readOnly = true;
    showS1('', false);

    post('vanaveda_verify_otp', { identifier: val, channel: 'mobile', code: code, context: 'login' }).then(function (res) {
      isVerifying = false;
      if (res && res.success) {
        if (webOtpAbort) { try { webOtpAbort.abort(); } catch (e) {} }
        window.clearInterval(cooldownTimer);
        phoneVerified = true;
        if (recPhoneEl && !recPhoneEl.value) recPhoneEl.value = val;
        if (verPill) verPill.textContent = '✓ +91 ' + val;
        s1Btn.disabled = false;
        s1Btn.textContent = 'Verified ✓';
        showStep(2);
      } else {
        otpEl.readOnly = false;
        otpEl.select();
        s1Btn.disabled = false;
        s1Btn.textContent = 'Verify & Continue →';
        showS1((res && res.data && res.data.message) || 'Invalid OTP.', true);
      }
    }).catch(function () {
      isVerifying = false;
      otpEl.readOnly = false;
      s1Btn.disabled = false;
      s1Btn.textContent = 'Verify & Continue →';
      showS1('Network error. Try again.', true);
    });
  }

  if (phoneEl) {
    phoneEl.addEventListener('input', function () {
      this.value = this.value.replace(/\D/g, '').slice(0, 10);
      if (this.value.length === 10) sendS1(false);
    });
  }
  if (otpEl) {
    otpEl.addEventListener('input', function () {
      this.value = this.value.replace(/\D/g, '').slice(0, 6);
      if (this.value.length === 6) verifyS1();
    });
  }
  if (phoneChange) {
    phoneChange.addEventListener('click', function () {
      lastSentMob = '';
      if (phoneEl) { phoneEl.readOnly = false; phoneEl.select(); }
      if (otpWrap) otpWrap.hidden = true;
      phoneChange.hidden = true;
      s1Btn.textContent = 'Continue →';
      showS1('', false);
    });
  }
  if (resendBtn) {
    resendBtn.addEventListener('click', function () { if (!resendBtn.disabled) sendS1(true); });
  }
  if (s1Btn) {
    s1Btn.addEventListener('click', function () {
      if (phoneVerified) { showStep(2); return; }
      if (!otpWrap || otpWrap.hidden) sendS1(false);
      else verifyS1();
    });
  }

  // Step 2: PIN Auto-Fill + Validation
  function matchState(name) {
    if (!stateEl || !name) return;
    var norm = name.trim().toLowerCase();
    var aliases = { 'nct of delhi': 'delhi', 'orissa': 'odisha', 'jammu & kashmir': 'jammu and kashmir' };
    var target = aliases[norm] || norm;
    Array.prototype.some.call(stateEl.options, function (opt) {
      var t = (opt.text || '').trim().toLowerCase();
      if (t === target || t.indexOf(target) !== -1 || target.indexOf(t) !== -1) {
        if (opt.value) { stateEl.value = opt.value; return true; }
      }
      return false;
    });
  }

  if (pinEl) {
    pinEl.addEventListener('input', function () {
      this.value = this.value.replace(/\D/g, '').slice(0, 6);
      if (this.value.length === 6 && /^[1-9][0-9]{5}$/.test(this.value) && this.value !== lastPin) {
        lastPin = this.value;
        if (pinMsg) { pinMsg.hidden = false; pinMsg.textContent = 'Detecting...'; }
        fetch('https://api.postalpincode.in/pincode/' + this.value)
          .then(function (r) { return r.json(); })
          .then(function (d) {
            var row = Array.isArray(d) ? d[0] : null;
            if (row && row.Status === 'Success' && row.PostOffice && row.PostOffice.length) {
              var po = row.PostOffice[0];
              var area = po.Block && po.Block !== 'NA' ? po.Block : (po.Name || '');
              var city = po.District || po.Block || po.Name || '';
              if (a2El && !a2El.value.trim() && area) a2El.value = area;
              if (cityEl && city) cityEl.value = city;
              if (po.State) matchState(po.State);
              if (pinMsg) { pinMsg.hidden = false; pinMsg.textContent = city + ', ' + (po.State || '') + ' ✓'; }
            } else if (pinMsg) {
              pinMsg.hidden = true;
            }
          }).catch(function () { if (pinMsg) pinMsg.hidden = true; });
      }
    });
  }
  if (recPhoneEl) {
    recPhoneEl.addEventListener('input', function () {
      this.value = this.value.replace(/\D/g, '').slice(0, 10);
    });
  }

  if (s2Btn) {
    s2Btn.addEventListener('click', function () {
      var checks = [
        [pinEl, pinEl && /^[1-9][0-9]{5}$/.test(pinEl.value.trim()), 'Enter valid 6-digit Pincode.'],
        [recPhoneEl, recPhoneEl && /^[6-9][0-9]{9}$/.test(recPhoneEl.value.trim()), 'Enter valid 10-digit Receiver mobile.'],
        [fnEl, fnEl && fnEl.value.trim(), 'Enter First name.'],
        [lnEl, lnEl && lnEl.value.trim(), 'Enter Last name.'],
        [a1El, a1El && a1El.value.trim(), 'Enter House / Flat / Building.'],
        [cityEl, cityEl && cityEl.value.trim(), 'Enter City.'],
        [stateEl, stateEl && stateEl.value.trim(), 'Select State.']
      ];
      for (var i = 0; i < checks.length; i++) {
        if (!checks[i][1]) {
          if (s2Msg) { s2Msg.hidden = false; s2Msg.textContent = checks[i][2]; }
          if (checks[i][0]) checks[i][0].focus();
          return;
        }
      }
      if (s2Msg) s2Msg.hidden = true;

      var stTxt = stateEl.options[stateEl.selectedIndex] ? stateEl.options[stateEl.selectedIndex].text : stateEl.value;
      var tRadio = modal.querySelector('input[name="vv_cm_type"]:checked');
      var sumType = document.getElementById('vv-cm-sum-type');
      var sumName = document.getElementById('vv-cm-sum-name');
      var sumAddr = document.getElementById('vv-cm-sum-addr');
      var sumPhone = document.getElementById('vv-cm-sum-phone');
      if (sumType) sumType.textContent = tRadio ? tRadio.value : 'Home';
      if (sumName) sumName.textContent = fnEl.value.trim() + ' ' + lnEl.value.trim();
      if (sumAddr) sumAddr.textContent = [a1El.value.trim(), a2El ? a2El.value.trim() : '', cityEl.value.trim(), stTxt + ' — ' + pinEl.value.trim()].filter(Boolean).join(', ');
      if (sumPhone) sumPhone.textContent = '+91 ' + recPhoneEl.value.trim();

      showStep(3);
    });
  }

  var editAddrBtn = document.getElementById('vv-cm-edit-addr');
  if (editAddrBtn) editAddrBtn.addEventListener('click', function () { showStep(2); });

  // Step 3: Place Order
  if (placeBtn) {
    placeBtn.addEventListener('click', function () {
      var tRadio = modal.querySelector('input[name="vv_cm_type"]:checked');
      if (s3Msg) s3Msg.hidden = true;
      placeBtn.disabled = true;
      placeBtn.textContent = 'Placing Order...';

      post('vanaveda_cm_place_order', {
        postcode: pinEl ? pinEl.value.trim() : '',
        phone: recPhoneEl ? recPhoneEl.value.trim() : '',
        first_name: fnEl ? fnEl.value.trim() : '',
        last_name: lnEl ? lnEl.value.trim() : '',
        address_1: a1El ? a1El.value.trim() : '',
        address_2: a2El ? a2El.value.trim() : '',
        city: cityEl ? cityEl.value.trim() : '',
        state: stateEl ? stateEl.value.trim() : '',
        email: emailEl ? emailEl.value.trim() : '',
        address_type: tRadio ? tRadio.value : 'Home'
      }).then(function (res) {
        if (res && res.success && res.data && res.data.redirect) {
          placeBtn.textContent = 'Order Confirmed ✓';
          window.location.href = res.data.redirect;
        } else {
          placeBtn.disabled = false;
          placeBtn.textContent = 'Place Order · ' + ((state && state.total) || '') + ' →';
          if (s3Msg) { s3Msg.hidden = false; s3Msg.textContent = (res && res.data && res.data.message) || 'Could not place order.'; }
        }
      }).catch(function () {
        placeBtn.disabled = false;
        placeBtn.textContent = 'Place Order · ' + ((state && state.total) || '') + ' →';
        if (s3Msg) { s3Msg.hidden = false; s3Msg.textContent = 'Network error. Please try again.'; }
      });
    });
  }
})();
