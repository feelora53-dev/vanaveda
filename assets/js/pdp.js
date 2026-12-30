(function () {
  'use strict';

  var cfg = window.vanavedaConfig || {};

  // Multi-slide gallery switcher (rail thumbnails, prev/next arrows) + Zoom toggle + Amazon Hover Lens
  var galleryWrap = document.querySelector('[data-pdp-gallery]');
  var stageEl = galleryWrap ? galleryWrap.querySelector('.vv-pdp-stage') : null;
  var lensEl = galleryWrap ? galleryWrap.querySelector('.vv-zoom-lens') : null;
  var flyoutEl = galleryWrap ? galleryWrap.querySelector('.vv-zoom-flyout') : null;
  var slides = document.querySelectorAll('.pdp-slide');
  var thumbs = document.querySelectorAll('.thumb-btn');
  var prevBtn = document.getElementById('pdp-prev-btn');
  var nextBtn = document.getElementById('pdp-next-btn');
  var counterEl = document.getElementById('pdp-slide-counter');
  var zoomBtn = document.getElementById('zoom-toggle-btn');
  var activeIdx = 0;
  var zoomed = false;
  var ZOOM_FACTOR = 2.6;

  function activeSlideImg() {
    if (!slides.length) return document.getElementById('main-product-img');
    var cur = slides[activeIdx];
    return cur ? cur.querySelector('.pdp-slide-img') : null;
  }

  function hideAmazonZoom() {
    if (lensEl) lensEl.hidden = true;
    if (flyoutEl) {
      flyoutEl.hidden = true;
      flyoutEl.classList.remove('is-open');
    }
    if (stageEl) stageEl.classList.remove('is-lens-active');
  }

  function resetZoom() {
    zoomed = false;
    hideAmazonZoom();
    document.querySelectorAll('.pdp-slide-img').forEach(function (im) {
      im.style.transform = 'scale(1)';
      im.style.cursor = '';
    });
    if (zoomBtn) {
      zoomBtn.setAttribute('aria-pressed', 'false');
      var iconEl = zoomBtn.querySelector('.material-symbols-outlined');
      if (iconEl) iconEl.textContent = 'zoom_in';
      var lblEl = zoomBtn.querySelector('span:not(.material-symbols-outlined)');
      if (lblEl) lblEl.textContent = 'Zoom';
    }
  }

  function goToSlide(idx) {
    if (!slides.length) return;
    resetZoom();
    activeIdx = (idx + slides.length) % slides.length;
    slides.forEach(function (s, i) {
      var on = i === activeIdx;
      if (on) { s.removeAttribute('hidden'); s.classList.add('is-active'); }
      else { s.setAttribute('hidden', ''); s.classList.remove('is-active'); }
    });
    thumbs.forEach(function (b, i) {
      b.classList.toggle('is-active', i === activeIdx);
    });
    if (counterEl) {
      counterEl.textContent = String(activeIdx + 1) + ' / ' + String(slides.length);
    }
    if (zoomBtn && slides[activeIdx]) {
      var isImg = slides[activeIdx].getAttribute('data-slide-type') === 'image';
      zoomBtn.style.display = isImg ? '' : 'none';
    }
  }

  // Amazon-style cursor magnifier lens + right-side zoomed panel on Desktop hover
  if (stageEl && lensEl && flyoutEl) {
    var rafPending = false;
    var lastEvent = null;

    function getRenderedImageRect(img) {
      var box = img.getBoundingClientRect();
      var nw = img.naturalWidth || box.width;
      var nh = img.naturalHeight || box.height;
      var cs = window.getComputedStyle(img);
      var padL = parseFloat(cs.paddingLeft) || 0;
      var padR = parseFloat(cs.paddingRight) || 0;
      var padT = parseFloat(cs.paddingTop) || 0;
      var padB = parseFloat(cs.paddingBottom) || 0;
      var cw = Math.max(1, box.width - padL - padR);
      var ch = Math.max(1, box.height - padT - padB);
      var rw = cw;
      var rh = ch;
      if (cs.objectFit === 'contain' && nw > 0 && nh > 0) {
        var scale = Math.min(cw / nw, ch / nh);
        rw = nw * scale;
        rh = nh * scale;
      }
      var left = box.left + padL + (cw - rw) / 2;
      var top = box.top + padT + (ch - rh) / 2;
      return { left: left, top: top, width: rw, height: rh };
    }

    function updateLensPosition() {
      rafPending = false;
      if (!lastEvent || zoomed || window.innerWidth < 1024) {
        hideAmazonZoom();
        return;
      }
      if (lastEvent.target && lastEvent.target.closest('button')) {
        hideAmazonZoom();
        return;
      }
      var img = activeSlideImg();
      if (!img || !img.complete || !(img.currentSrc || img.src)) {
        hideAmazonZoom();
        return;
      }

      var stageRect = stageEl.getBoundingClientRect();
      var imgRect = getRenderedImageRect(img);
      var cx = lastEvent.clientX;
      var cy = lastEvent.clientY;

      if (cx < imgRect.left || cx > imgRect.left + imgRect.width || cy < imgRect.top || cy > imgRect.top + imgRect.height) {
        hideAmazonZoom();
        return;
      }

      var flyW = stageRect.width;
      var flyH = stageRect.height;
      var lensW = Math.max(96, Math.round(flyW / ZOOM_FACTOR));
      var lensH = Math.max(96, Math.round(flyH / ZOOM_FACTOR));

      lensEl.style.width = lensW + 'px';
      lensEl.style.height = lensH + 'px';

      var minX = imgRect.left;
      var maxX = Math.max(minX, imgRect.left + imgRect.width - lensW);
      var minY = imgRect.top;
      var maxY = Math.max(minY, imgRect.top + imgRect.height - lensH);

      var lensClientX = Math.min(maxX, Math.max(minX, cx - lensW / 2));
      var lensClientY = Math.min(maxY, Math.max(minY, cy - lensH / 2));

      lensEl.style.left = Math.round(lensClientX - stageRect.left) + 'px';
      lensEl.style.top = Math.round(lensClientY - stageRect.top) + 'px';
      lensEl.hidden = false;

      var relX = lensClientX - imgRect.left;
      var relY = lensClientY - imgRect.top;
      var bgW = Math.round(imgRect.width * ZOOM_FACTOR);
      var bgH = Math.round(imgRect.height * ZOOM_FACTOR);
      var bgX = Math.round(-relX * ZOOM_FACTOR);
      var bgY = Math.round(-relY * ZOOM_FACTOR);

      flyoutEl.style.backgroundImage = 'url("' + (img.currentSrc || img.src) + '")';
      flyoutEl.style.backgroundSize = bgW + 'px ' + bgH + 'px';
      flyoutEl.style.backgroundPosition = bgX + 'px ' + bgY + 'px';
      flyoutEl.hidden = false;
      flyoutEl.classList.add('is-open');
      stageEl.classList.add('is-lens-active');
    }

    stageEl.addEventListener('mousemove', function (e) {
      lastEvent = e;
      if (!rafPending) {
        rafPending = true;
        window.requestAnimationFrame(updateLensPosition);
      }
    });
    stageEl.addEventListener('mouseleave', hideAmazonZoom);
    window.addEventListener('scroll', hideAmazonZoom, { passive: true });
    window.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') hideAmazonZoom();
    });
  }

  thumbs.forEach(function (btn, idx) {
    btn.addEventListener('click', function () {
      if (btn.hasAttribute('data-expand-more')) {
        document.querySelectorAll('.vv-pdp-thumb-extra').forEach(function (extra) {
          extra.removeAttribute('hidden');
        });
        var moreBadge = btn.querySelector('.vv-pdp-thumb-more');
        if (moreBadge) moreBadge.hidden = true;
        btn.removeAttribute('data-expand-more');
      }
      var attr = btn.getAttribute('data-slide-idx');
      goToSlide(attr !== null ? parseInt(attr, 10) : idx);
    });
  });

  if (prevBtn) prevBtn.addEventListener('click', function () { goToSlide(activeIdx - 1); });
  if (nextBtn) nextBtn.addEventListener('click', function () { goToSlide(activeIdx + 1); });

  if (zoomBtn) {
    zoomBtn.setAttribute('aria-pressed', 'false');
    zoomBtn.addEventListener('click', function () {
      var img = activeSlideImg();
      if (!img) return;
      hideAmazonZoom();
      zoomed = !zoomed;
      img.style.transform = zoomed ? 'scale(1.65)' : 'scale(1)';
      img.style.cursor = zoomed ? 'zoom-out' : '';
      zoomBtn.setAttribute('aria-pressed', zoomed ? 'true' : 'false');
      var iconEl = zoomBtn.querySelector('.material-symbols-outlined');
      if (iconEl) iconEl.textContent = zoomed ? 'zoom_out' : 'zoom_in';
      var lblEl = zoomBtn.querySelector('span:not(.material-symbols-outlined)');
      if (lblEl) lblEl.textContent = zoomed ? 'Reset' : 'Zoom';
    });
  }

  // Variable pack size selector + Simple product pack quantity tier buttons
  var varInput = document.getElementById('vv-variation-id');
  var priceEl = document.getElementById('product-price');
  var mrpEl = document.getElementById('product-mrp');
  var offEl = document.getElementById('product-discount');
  var qtyInput = document.getElementById('pdp-qty-input');

  document.querySelectorAll('.pack-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var vid = btn.getAttribute('data-variation-id');
      if (varInput && vid) varInput.value = vid;
      if (priceEl && btn.getAttribute('data-price')) priceEl.textContent = btn.getAttribute('data-price');
      if (mrpEl) mrpEl.textContent = btn.getAttribute('data-mrp') || '';
      if (offEl) {
        var offVal = btn.getAttribute('data-off') || '';
        offEl.textContent = offVal;
        offEl.hidden = !offVal;
      }
      document.querySelectorAll('.pack-btn').forEach(function (b) {
        b.classList.toggle('is-selected', b === btn);
        b.setAttribute('aria-pressed', b === btn ? 'true' : 'false');
      });
    });
  });

  document.querySelectorAll('.pack-qty-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var qty = parseInt(btn.getAttribute('data-pack-qty') || '1', 10);
      if (qtyInput && qty >= 1) qtyInput.value = String(qty);
      document.querySelectorAll('.pack-qty-btn').forEach(function (b) {
        b.classList.toggle('is-selected', b === btn);
        b.setAttribute('aria-pressed', b === btn ? 'true' : 'false');
      });
    });
  });

  // Quantity stepper synced back with pack-qty-btn highlights
  var decBtn = document.getElementById('qty-dec');
  var incBtn = document.getElementById('qty-inc');
  function syncPackQtyHighlight() {
    if (!qtyInput) return;
    var val = parseInt(qtyInput.value || '1', 10);
    document.querySelectorAll('.pack-qty-btn').forEach(function (b) {
      var match = parseInt(b.getAttribute('data-pack-qty') || '0', 10) === val;
      b.classList.toggle('is-selected', match);
      b.setAttribute('aria-pressed', match ? 'true' : 'false');
    });
  }
  if (qtyInput && decBtn && incBtn) {
    decBtn.addEventListener('click', function () {
      var cur = parseInt(qtyInput.value || '1', 10);
      if (cur > 1) {
        qtyInput.value = String(cur - 1);
        syncPackQtyHighlight();
      }
    });
    incBtn.addEventListener('click', function () {
      var cur = parseInt(qtyInput.value || '1', 10);
      var max = parseInt(qtyInput.getAttribute('max') || '99', 10);
      if (cur < max) {
        qtyInput.value = String(cur + 1);
        syncPackQtyHighlight();
      }
    });
    qtyInput.addEventListener('change', syncPackQtyHighlight);
  }

  // Collapsible right-column Ayusensia-style Accordions (single open per group)
  document.querySelectorAll('[data-acc-toggle]').forEach(function (trigger) {
    trigger.addEventListener('click', function () {
      var item = trigger.closest('.vv-pdp-acc-item');
      var body = item ? item.querySelector('.vv-pdp-acc-body') : null;
      if (!item || !body) return;
      var willOpen = trigger.getAttribute('aria-expanded') !== 'true';
      if (willOpen) {
        var accGroup = item.closest('.vv-pdp-acc');
        if (accGroup) {
          accGroup.querySelectorAll('.vv-pdp-acc-item.is-open').forEach(function (sib) {
            if (sib === item) return;
            sib.classList.remove('is-open');
            var sibBtn = sib.querySelector('[data-acc-toggle]');
            var sibBody = sib.querySelector('.vv-pdp-acc-body');
            if (sibBtn) sibBtn.setAttribute('aria-expanded', 'false');
            if (sibBody) sibBody.setAttribute('hidden', '');
          });
        }
      }
      trigger.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
      item.classList.toggle('is-open', willOpen);
      if (willOpen) body.removeAttribute('hidden');
      else body.setAttribute('hidden', '');
    });
  });

  // Pincode check AJAX
  var pinBtn = document.getElementById('pincode-check-btn');
  var pinInput = document.getElementById('pincode-input');
  var pinResult = document.getElementById('pincode-result');
  if (pinBtn && pinInput && pinResult && cfg.ajaxUrl) {
    var runPinCheck = function () {
      var pin = pinInput.value.replace(/\D/g, '');
      pinInput.value = pin;
      if (!/^[1-9][0-9]{5}$/.test(pin)) {
        pinResult.hidden = false;
        pinResult.textContent = (cfg.i18n && cfg.i18n.invalidPin) || 'Please enter a valid 6-digit Indian PIN code.';
        pinResult.classList.add('text-error');
        pinResult.classList.remove('text-primary', 'text-on-surface-variant');
        return;
      }
      var fd = new FormData();
      fd.append('action', 'vanaveda_check_pincode');
      fd.append('nonce', cfg.nonce || '');
      fd.append('pincode', pin);
      pinBtn.disabled = true;
      fetch(cfg.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function (r) {
          return r.json().catch(function () { return null; });
        })
        .then(function (res) {
          pinBtn.disabled = false;
          var ok = !!(res && res.success);
          pinResult.hidden = false;
          pinResult.textContent = (res && res.data && res.data.message)
            ? res.data.message
            : ((cfg.i18n && cfg.i18n.errorGeneric) || 'Could not verify PIN code right now.');
          pinResult.classList.toggle('text-error', !ok);
          pinResult.classList.toggle('text-primary', ok);
          pinResult.classList.remove('text-on-surface-variant');
        })
        .catch(function () {
          pinBtn.disabled = false;
          pinResult.hidden = false;
          pinResult.textContent = (cfg.i18n && cfg.i18n.errorGeneric) || 'Could not verify PIN code right now.';
          pinResult.classList.add('text-error');
          pinResult.classList.remove('text-primary', 'text-on-surface-variant');
        });
    };
    pinBtn.addEventListener('click', runPinCheck);
    pinInput.addEventListener('keydown', function (e) {
      if (e.key === 'Enter') {
        e.preventDefault();
        runPinCheck();
      }
    });
  }

  // Ask a Question AJAX
  var qForm = document.getElementById('vv-ask-question-form');
  if (qForm && cfg.ajaxUrl) {
    qForm.addEventListener('submit', function (e) {
      e.preventDefault();
      var qIn = document.getElementById('vv-question-input');
      var qMsg = document.getElementById('vv-question-msg');
      var submitBtn = qForm.querySelector('button[type="submit"]');
      var qText = qIn ? qIn.value.trim() : '';
      if (qText.length < 8) {
        if (qMsg) {
          qMsg.hidden = false;
          qMsg.classList.add('text-error');
          qMsg.classList.remove('text-primary');
          qMsg.textContent = 'Please enter a valid question (minimum 8 characters).';
        }
        return;
      }
      var fd = new FormData();
      fd.append('action', 'vanaveda_submit_question');
      fd.append('nonce', cfg.nonce || '');
      fd.append('product_id', qForm.getAttribute('data-product-id') || '');
      fd.append('question', qText);
      if (submitBtn) submitBtn.disabled = true;
      fetch(cfg.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function (r) {
          return r.json().catch(function () { return null; });
        })
        .then(function (res) {
          if (submitBtn) submitBtn.disabled = false;
          var ok = !!(res && res.success);
          if (qMsg) {
            qMsg.hidden = false;
            qMsg.classList.toggle('text-error', !ok);
            qMsg.classList.toggle('text-primary', ok);
            qMsg.textContent = (res && res.data && res.data.message)
              ? res.data.message
              : ((cfg.i18n && cfg.i18n.errorGeneric) || 'Could not submit your question. Please try again.');
          }
          if (ok && qIn) qIn.value = '';
        })
        .catch(function () {
          if (submitBtn) submitBtn.disabled = false;
          if (qMsg) {
            qMsg.hidden = false;
            qMsg.classList.add('text-error');
            qMsg.classList.remove('text-primary');
            qMsg.textContent = (cfg.i18n && cfg.i18n.errorGeneric) || 'Could not submit your question. Please try again.';
          }
        });
    });
  }

  // Customer Reviews star filter
  var starBtns = document.querySelectorAll('.star-filter-btn');
  var reviewCards = document.querySelectorAll('[data-review-card]');
  if (starBtns.length && reviewCards.length) {
    starBtns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        var filter = btn.getAttribute('data-star');
        starBtns.forEach(function (b) {
          var sel = b === btn;
          b.classList.toggle('bg-primary', sel);
          b.classList.toggle('text-on-primary', sel);
          b.classList.toggle('bg-surface', !sel);
          b.classList.toggle('border', !sel);
          b.classList.toggle('border-outline-variant', !sel);
          b.classList.toggle('text-on-surface', !sel);
        });
        reviewCards.forEach(function (card) {
          var r = parseInt(card.getAttribute('data-rating') || '0', 10);
          var v = card.getAttribute('data-verified') === '1';
          var show = true;
          if (filter === 'verified') show = v;
          else if (filter === '5') show = r === 5;
          else if (filter === '4') show = r === 4;
          else if (filter === '3') show = r <= 3;
          card.hidden = !show;
        });
      });
    });
  }
})();
