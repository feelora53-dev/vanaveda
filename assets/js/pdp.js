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

  function bindSwipe(el, onNext, onPrev) {
    if (!el) return;
    var sx = 0, sy = 0;
    el.style.touchAction = 'pan-y';
    el.addEventListener('touchstart', function (e) {
      if (!e.touches || !e.touches.length) return;
      sx = e.touches[0].clientX;
      sy = e.touches[0].clientY;
    }, { passive: true });
    el.addEventListener('touchend', function (e) {
      if (!e.changedTouches || !e.changedTouches.length) return;
      var dx = e.changedTouches[0].clientX - sx;
      var dy = e.changedTouches[0].clientY - sy;
      if (Math.abs(dx) >= 35 && Math.abs(dx) > Math.abs(dy)) {
        if (dx < 0) onNext();
        else onPrev();
      }
    }, { passive: true });
  }

  // Clean Click-to-Open Gallery Lightbox Modal (replaces aggressive hover magnifier)
  if (stageEl && slides.length) {
    hideAmazonZoom();
    stageEl.style.cursor = 'zoom-in';
    bindSwipe(stageEl, function () { goToSlide(activeIdx + 1); }, function () { goToSlide(activeIdx - 1); });

    var lbEl = null;
    var lbImgEl = null;
    var lbCountEl = null;
    var lbThumbs = [];
    var lbIdx = 0;

    function buildLightbox() {
      if (lbEl) return;
      lbEl = document.createElement('div');
      lbEl.className = 'vv-pdp-lightbox';
      lbEl.setAttribute('role', 'dialog');
      lbEl.setAttribute('aria-modal', 'true');
      lbEl.setAttribute('aria-label', 'Product image gallery');
      lbEl.hidden = true;

      var thumbHtml = '';
      slides.forEach(function (s, i) {
        var im = s.querySelector('.pdp-slide-img');
        var src = im ? (im.currentSrc || im.src) : '';
        var alt = im ? (im.alt || '') : '';
        thumbHtml += '<button type="button" class="vv-lb-thumb" data-lb-thumb="' + i + '" aria-label="View image ' + (i + 1) + '"><img src="' + src.replace(/"/g, '&quot;') + '" alt="' + alt.replace(/"/g, '&quot;') + '"></button>';
      });

      lbEl.innerHTML =
        '<div class="vv-lb-backdrop" data-lb-close></div>' +
        '<div class="vv-lb-dialog">' +
          '<button type="button" class="vv-lb-close" data-lb-close aria-label="Close gallery">&times;</button>' +
          '<div class="vv-lb-stage">' +
            '<button type="button" class="vv-lb-nav vv-lb-prev" data-lb-prev aria-label="Previous image">&#8249;</button>' +
            '<img class="vv-lb-img" src="" alt="">' +
            '<button type="button" class="vv-lb-nav vv-lb-next" data-lb-next aria-label="Next image">&#8250;</button>' +
          '</div>' +
          '<div class="vv-lb-footer">' +
            '<span class="vv-lb-count"></span>' +
            '<div class="vv-lb-thumbs">' + thumbHtml + '</div>' +
          '</div>' +
        '</div>';

      document.body.appendChild(lbEl);
      lbImgEl = lbEl.querySelector('.vv-lb-img');
      lbCountEl = lbEl.querySelector('.vv-lb-count');
      lbThumbs = Array.prototype.slice.call(lbEl.querySelectorAll('[data-lb-thumb]'));

      lbEl.querySelectorAll('[data-lb-close]').forEach(function (el) {
        el.addEventListener('click', closeLightbox);
      });
      var lbPrev = lbEl.querySelector('[data-lb-prev]');
      var lbNext = lbEl.querySelector('[data-lb-next]');
      if (lbPrev) lbPrev.addEventListener('click', function () { showLightboxSlide(lbIdx - 1); });
      if (lbNext) lbNext.addEventListener('click', function () { showLightboxSlide(lbIdx + 1); });
      lbThumbs.forEach(function (tb, i) {
        tb.addEventListener('click', function () { showLightboxSlide(i); });
      });
      bindSwipe(lbEl.querySelector('.vv-lb-stage'), function () { showLightboxSlide(lbIdx + 1); }, function () { showLightboxSlide(lbIdx - 1); });
    }

    function showLightboxSlide(idx) {
      if (!slides.length) return;
      lbIdx = (idx + slides.length) % slides.length;
      var slide = slides[lbIdx];
      var im = slide ? slide.querySelector('.pdp-slide-img') : null;
      if (lbImgEl && im) {
        lbImgEl.src = im.currentSrc || im.src;
        lbImgEl.alt = im.alt || '';
      }
      if (lbCountEl) lbCountEl.textContent = String(lbIdx + 1) + ' / ' + String(slides.length);
      lbThumbs.forEach(function (tb, i) { tb.classList.toggle('is-active', i === lbIdx); });
      goToSlide(lbIdx);
    }

    function openLightbox(idx) {
      buildLightbox();
      showLightboxSlide(typeof idx === 'number' ? idx : activeIdx);
      lbEl.hidden = false;
      document.documentElement.style.overflow = 'hidden';
    }

    function closeLightbox() {
      if (!lbEl || lbEl.hidden) return;
      lbEl.hidden = true;
      document.documentElement.style.overflow = '';
    }

    stageEl.addEventListener('click', function (e) {
      if (e.target && e.target.closest('button')) return;
      openLightbox(activeIdx);
    });

    window.addEventListener('keydown', function (e) {
      if (!lbEl || lbEl.hidden) return;
      if (e.key === 'Escape') closeLightbox();
      else if (e.key === 'ArrowLeft') showLightboxSlide(lbIdx - 1);
      else if (e.key === 'ArrowRight') showLightboxSlide(lbIdx + 1);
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
        var accGroup = item.closest('.vv-pdp-acc, .vv-pdp-faq-list');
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
