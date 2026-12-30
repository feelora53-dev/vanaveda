(function () {
  'use strict';

  var cfg = window.vanavedaConfig || {};
  var drawer = document.getElementById('vv-cart-drawer');
  if (!drawer) return;

  var panel = document.getElementById('vv-cart-drawer-panel');
  var busy = false;
  var lastFocus = null;
  var closeTimer = null;

  function isVisible() {
    return !drawer.hasAttribute('hidden');
  }

  function lockScroll(lock) {
    var root = document.documentElement;
    if (lock) {
      var sbw = window.innerWidth - root.clientWidth;
      root.style.setProperty('--vv-cd-sbw', (sbw > 0 ? sbw : 0) + 'px');
      root.classList.add('vv-cd-lock');
    } else {
      root.classList.remove('vv-cd-lock');
      root.style.removeProperty('--vv-cd-sbw');
    }
  }

  function open() {
    if (isVisible() && drawer.classList.contains('is-open')) return;
    window.clearTimeout(closeTimer);
    if (!isVisible()) lastFocus = document.activeElement;
    drawer.removeAttribute('hidden');
    drawer.setAttribute('aria-hidden', 'false');
    void drawer.offsetWidth; // Force reflow so the slide-in transition runs.
    drawer.classList.add('is-open');
    lockScroll(true);
    window.setTimeout(function () {
      var focusEl = drawer.querySelector('[data-vv-cd-close]');
      if (focusEl && typeof focusEl.focus === 'function') {
        try { focusEl.focus({ preventScroll: true }); } catch (err) { focusEl.focus(); }
      }
    }, 80);
  }

  function close() {
    if (!isVisible()) return;
    drawer.classList.remove('is-open');
    drawer.setAttribute('aria-hidden', 'true');
    lockScroll(false);
    window.clearTimeout(closeTimer);
    closeTimer = window.setTimeout(function () {
      drawer.setAttribute('hidden', '');
    }, 300);
    if (lastFocus && typeof lastFocus.focus === 'function') {
      try { lastFocus.focus({ preventScroll: true }); } catch (err) {}
    }
  }

  var cartPageSyncSeq = 0;
  function syncCartPageIfPresent() {
    var cartWrap = document.querySelector('.vv-cart-wrap');
    if (!cartWrap) return;
    var seq = ++cartPageSyncSeq;
    fetch(window.location.href, { credentials: 'same-origin', cache: 'no-store', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { return r.ok ? r.text() : ''; })
      .then(function (html) {
        if (!html || seq !== cartPageSyncSeq) return;
        var doc = new DOMParser().parseFromString(html, 'text/html');
        var nextWrap = doc.querySelector('.vv-cart-wrap');
        var liveWrap = document.querySelector('.vv-cart-wrap');
        if (nextWrap && liveWrap) {
          liveWrap.innerHTML = nextWrap.innerHTML;
        }
      })
      .catch(function () {});
  }

  function applyFragments(fragments) {
    if (!fragments) return;
    var scroller = drawer.querySelector('.vv-cd-scroll');
    var scrollTop = scroller ? scroller.scrollTop : 0;
    Object.keys(fragments).forEach(function (selector) {
      var target = document.querySelector(selector);
      if (target) target.outerHTML = fragments[selector];
    });
    var nextScroller = drawer.querySelector('.vv-cd-scroll');
    if (nextScroller) nextScroller.scrollTop = scrollTop;
    syncCartPageIfPresent();
  }

  function showCouponMessage(message, ok) {
    if (!message) return;
    var el = drawer.querySelector('[data-vv-cd-coupon-msg]');
    if (!el) return;
    el.hidden = false;
    el.textContent = message;
    el.classList.toggle('is-error', !ok);
  }

  function postAction(op, fields) {
    var fd = new FormData();
    fd.append('action', 'vanaveda_cart_drawer_action');
    fd.append('nonce', cfg.nonce || '');
    fd.append('op', op);
    Object.keys(fields || {}).forEach(function (key) {
      fd.append(key, fields[key]);
    });
    return fetch(cfg.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { return r.json(); });
  }

  function runAction(op, fields) {
    if (busy) return;
    busy = true;
    drawer.classList.add('is-busy');
    postAction(op, fields)
      .then(function (res) {
        busy = false;
        drawer.classList.remove('is-busy');
        if (!res || !res.success || !res.data) {
          showCouponMessage((res && res.data && res.data.message) || (cfg.i18n && cfg.i18n.errorGeneric) || 'Something went wrong. Please try again.', false);
          return;
        }
        applyFragments(res.data.fragments);
        if (res.data.message) showCouponMessage(res.data.message, res.data.coupon_ok !== false);
      })
      .catch(function () {
        busy = false;
        drawer.classList.remove('is-busy');
        showCouponMessage((cfg.i18n && cfg.i18n.errorGeneric) || 'Something went wrong. Please try again.', false);
      });
  }

  function refresh() {
    if (busy || !cfg.ajaxUrl) return;
    postAction('refresh', {}).then(function (res) {
      if (res && res.success && res.data) applyFragments(res.data.fragments);
    }).catch(function () {});
  }

  // Open triggers: header cart icon (desktop + mobile).
  document.addEventListener('click', function (e) {
    var opener = e.target.closest('[data-cart-open]');
    if (opener) {
      e.preventDefault();
      open();
      return;
    }

    if (!drawer.contains(e.target)) return;

    if (e.target.closest('[data-vv-cd-close]')) {
      close();
      return;
    }

    var detailsBtn = e.target.closest('[data-vv-cd-details]');
    if (detailsBtn) {
      var bd = drawer.querySelector('#vv-cd-breakdown');
      if (bd) {
        var willShow = bd.hasAttribute('hidden');
        if (willShow) bd.removeAttribute('hidden');
        else bd.setAttribute('hidden', '');
        detailsBtn.setAttribute('aria-expanded', willShow ? 'true' : 'false');
      }
      return;
    }

    var removeBtn = e.target.closest('[data-vv-cd-remove]');
    if (removeBtn) {
      var row = removeBtn.closest('[data-vv-cd-key]');
      if (row) runAction('remove', { cart_item_key: row.getAttribute('data-vv-cd-key') });
      return;
    }

    var qtyBtn = e.target.closest('[data-vv-cd-qty-btn]');
    if (qtyBtn) {
      var item = qtyBtn.closest('[data-vv-cd-key]');
      if (!item) return;
      var key = item.getAttribute('data-vv-cd-key');
      var cur = parseInt(item.getAttribute('data-vv-cd-qty') || '1', 10) || 1;
      var dir = qtyBtn.getAttribute('data-vv-cd-qty-btn');
      var next = dir === 'inc' ? cur + 1 : cur - 1;
      if (next < 1) runAction('remove', { cart_item_key: key });
      else runAction('qty', { cart_item_key: key, quantity: next });
      return;
    }

    var couponRemove = e.target.closest('[data-vv-cd-remove-coupon]');
    if (couponRemove) {
      runAction('remove_coupon', { coupon_code: couponRemove.getAttribute('data-vv-cd-remove-coupon') });
    }
  });

  // Coupon apply form.
  document.addEventListener('submit', function (e) {
    var form = e.target.closest('[data-vv-cd-coupon-form]');
    if (!form) return;
    e.preventDefault();
    var input = form.querySelector('input[name="coupon_code"]');
    var code = input ? input.value.trim() : '';
    if (!code) {
      showCouponMessage('Please enter a coupon code.', false);
      return;
    }
    runAction('coupon', { coupon_code: code });
  });

  // Escape to close + simple focus trap.
  document.addEventListener('keydown', function (e) {
    if (!isVisible()) return;
    if (e.key === 'Escape') {
      close();
      return;
    }
    if (e.key === 'Tab' && panel) {
      var focusables = panel.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), [tabindex]:not([tabindex="-1"])');
      var list = Array.prototype.filter.call(focusables, function (el) {
        return el.offsetParent !== null;
      });
      if (!list.length) return;
      var first = list[0];
      var last = list[list.length - 1];
      if (e.shiftKey && document.activeElement === first) {
        e.preventDefault();
        last.focus();
      } else if (!e.shiftKey && document.activeElement === last) {
        e.preventDefault();
        first.focus();
      }
    }
  });

  // Product page: Add to cart opens the drawer (Buy Now keeps its checkout redirect).
  var pdpForm = document.getElementById('vv-pdp-cart-form');
  if (pdpForm && cfg.wcCartAjaxUrl) {
    var nativePdpSubmit = function () {
      HTMLFormElement.prototype.submit.call(pdpForm);
    };
    pdpForm.addEventListener('submit', function (e) {
      if (e.defaultPrevented) return;
      if (e.submitter && e.submitter.name === 'vv_buy_now') return;
      e.preventDefault();

      var pid = 0;
      var varEl = pdpForm.querySelector('input[name="variation_id"]') || pdpForm.querySelector('#vv-variation-id');
      if (varEl && parseInt(varEl.value, 10) > 0) {
        pid = parseInt(varEl.value, 10);
      } else {
        var addEl = pdpForm.querySelector('input[name="add-to-cart"]');
        pid = addEl ? parseInt(addEl.value, 10) : 0;
      }
      if (!pid) {
        nativePdpSubmit();
        return;
      }
      var qtyEl = pdpForm.querySelector('input[name="quantity"]');
      var qty = qtyEl ? parseInt(qtyEl.value, 10) || 1 : 1;
      var submitter = e.submitter || null;
      if (submitter) submitter.disabled = true;

      var url = cfg.wcCartAjaxUrl.replace('%%endpoint%%', 'add_to_cart');
      var fd = new FormData();
      fd.append('product_id', pid);
      fd.append('quantity', qty);

      fetch(url, { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          if (submitter) submitter.disabled = false;
          if (!res || res.error) {
            nativePdpSubmit();
            return;
          }
          applyFragments(res.fragments);
          open();
        })
        .catch(function () {
          if (submitter) submitter.disabled = false;
          nativePdpSubmit();
        });
    });
  }

  // Public API used by add-to-cart handlers.
  window.VVCartDrawer = {
    open: open,
    close: close,
    refresh: refresh,
    applyFragments: applyFragments
  };

  function bindWcCartEvents() {
    if (window.jQuery && document.querySelector('.vv-cart-wrap')) {
      window.jQuery(document.body).on('added_to_cart removed_from_cart', syncCartPageIfPresent);
    }
  }
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bindWcCartEvents);
  } else {
    bindWcCartEvents();
  }
})();
