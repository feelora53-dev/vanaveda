(function () {
  'use strict';

  var updating = false;

  function submitCartUpdate() {
    var form = document.querySelector('form.woocommerce-cart-form');
    if (!form) return;
    var btn = form.querySelector('button[name="update_cart"]');
    if (!btn) return;
    if (updating) {
      // Wait for the current AJAX refresh to finish, then update once more.
      form.setAttribute('data-vv-pending-update', '1');
      return;
    }
    updating = true;
    btn.disabled = false;
    btn.removeAttribute('disabled');
    btn.click();
  }

  function triggerQtyChange(input) {
    input.dispatchEvent(new Event('input', { bubbles: true }));
    input.dispatchEvent(new Event('change', { bubbles: true }));
    if (window.jQuery) {
      window.jQuery(input).trigger('change');
    }
  }

  document.addEventListener('click', function (e) {
    var decBtn = e.target.closest('.vv-cart-qty-dec');
    var incBtn = e.target.closest('.vv-cart-qty-inc');
    if (!decBtn && !incBtn) return;

    var btn = decBtn || incBtn;
    var wrap = btn.closest('.vv-cart-qty');
    var input = wrap ? wrap.querySelector('.vv-cart-qty-input') : null;
    if (!input) return;

    var cur = parseInt(input.value || '1', 10);
    if (isNaN(cur)) cur = 1;
    var max = parseInt(input.getAttribute('max') || '9999', 10);
    if (decBtn && cur > 0) {
      input.value = String(cur - 1);
      triggerQtyChange(input);
    } else if (incBtn && cur < max) {
      input.value = String(cur + 1);
      triggerQtyChange(input);
    }
  });

  // Direct changes to the quantity input also refresh totals automatically.
  document.addEventListener('change', function (e) {
    var input = e.target.closest('.vv-cart-qty-input');
    if (!input) return;
    submitCartUpdate();
  });

  // Copy share link.
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('.vv-cart-copy-link');
    if (!btn) return;
    var link = btn.getAttribute('data-copy-link') || window.location.href;
    var done = function () {
      var prev = btn.textContent;
      btn.textContent = 'Copied';
      setTimeout(function () { btn.textContent = prev; }, 1500);
    };
    if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard.writeText(link).then(done).catch(function () {});
    } else {
      var tmp = document.createElement('input');
      tmp.value = link;
      document.body.appendChild(tmp);
      tmp.select();
      try { document.execCommand('copy'); done(); } catch (err) {}
      document.body.removeChild(tmp);
    }
  });

  // Update header free-shipping message and cart badges after WooCommerce AJAX replaces totals.
  function syncCartHeader() {
    var summary = document.querySelector('.cart_totals[data-vv-subtotal]');
    if (!summary) {
      var emptyD = document.getElementById('cart-count');
      var emptyM = document.getElementById('mobile-cart-count');
      if (emptyD) emptyD.textContent = '0';
      if (emptyM) emptyM.textContent = '0';
      return;
    }
    var msg = document.querySelector('[data-vv-ship-msg]');
    if (msg) {
      var subtotal = parseFloat(summary.getAttribute('data-vv-subtotal') || '0');
      var threshold = parseFloat(msg.getAttribute('data-vv-threshold') || '399');
      var bar = document.querySelector('[data-vv-ship-bar]');
      if (isNaN(threshold) || threshold <= 0) threshold = 399;
      if (subtotal >= threshold) {
        msg.textContent = 'Congratulations! You are eligible for free shipping!';
      } else {
        var remaining = Math.max(0, threshold - subtotal);
        msg.textContent = 'Add \u20B9' + Math.round(remaining) + ' more to get free shipping!';
      }
      if (bar) bar.style.width = Math.min(100, (subtotal / threshold) * 100) + '%';
    }
    var countEl = summary ? summary.getAttribute('data-vv-count') : null;
    if (countEl !== null) {
      var d = document.getElementById('cart-count');
      var m = document.getElementById('mobile-cart-count');
      if (d) d.textContent = countEl;
      if (m) m.textContent = countEl;
    }
  }

  if (window.jQuery) {
    window.jQuery(document.body).on('updated_wc_div updated_cart_totals', function () {
      updating = false;
      var form = document.querySelector('form.woocommerce-cart-form');
      if (form && form.getAttribute('data-vv-pending-update') === '1') {
        form.removeAttribute('data-vv-pending-update');
        submitCartUpdate();
      }
      syncCartHeader();
    });
    // Also reset the latch after blocked AJAX requests finish without replacing the form.
    window.jQuery(document).ajaxComplete(function (event, xhr, settings) {
      if (settings && settings.url && settings.url.indexOf(window.location.origin + '/cart') === 0) {
        updating = false;
      }
    });
  }
})();
