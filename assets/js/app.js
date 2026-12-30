(function () {
  'use strict';

  var cfg = window.vanavedaConfig || {};

  // Mobile navigation drawer
  var menuOpen = document.getElementById('mobile-menu-open');
  var menuClose = document.getElementById('mobile-menu-close');
  var drawer = document.getElementById('mobile-drawer');

  function closeDrawer() {
    if (!drawer) return;
    drawer.setAttribute('hidden', '');
    if (menuOpen) menuOpen.setAttribute('aria-expanded', 'false');
  }

  if (menuOpen && drawer) {
    menuOpen.addEventListener('click', function () {
      drawer.removeAttribute('hidden');
      menuOpen.setAttribute('aria-expanded', 'true');
    });
    drawer.addEventListener('click', function (e) {
      if (e.target === drawer) closeDrawer();
    });
  }
  if (menuClose) {
    menuClose.addEventListener('click', closeDrawer);
  }

  // Close overlays on Escape
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      closeDrawer();
      var filterDrawer = document.getElementById('mobile-filter-drawer');
      if (filterDrawer) filterDrawer.setAttribute('hidden', '');
    }
  });

  function updateWishlistBadges(count) {
    var n = parseInt(count, 10) || 0;
    var badge = document.getElementById('wishlist-count');
    if (badge) badge.textContent = String(n);
    var mobLabel = document.getElementById('mobile-wishlist-label');
    if (mobLabel) mobLabel.textContent = 'Wishlist (' + n + ')';
  }

  function updateCartBadges(count) {
    var n = parseInt(count, 10) || 0;
    var label = 'Shopping cart (' + n + (n === 1 ? ' item)' : ' items)');
    var dBadge = document.getElementById('cart-count');
    var mBadge = document.getElementById('mobile-cart-count');
    if (dBadge) {
      dBadge.textContent = String(n);
      if (dBadge.parentElement && dBadge.parentElement.tagName === 'A') {
        dBadge.parentElement.setAttribute('aria-label', label);
      }
    }
    if (mBadge) {
      mBadge.textContent = String(n);
      if (mBadge.parentElement && mBadge.parentElement.tagName === 'A') {
        mBadge.parentElement.setAttribute('aria-label', label);
      }
    }
  }

  // Wishlist heart toggles (Product cards, PDP, Cart Save-for-Later)
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('.wishlist-btn');
    if (!btn) return;
    var pid = btn.getAttribute('data-product-id');
    if (!pid || pid === '0' || !cfg.ajaxUrl) return;

    var formData = new FormData();
    formData.append('action', 'vanaveda_wishlist_toggle');
    formData.append('nonce', cfg.nonce || '');
    formData.append('product_id', pid);

    fetch(cfg.ajaxUrl, { method: 'POST', body: formData, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (!res || !res.success) return;
        var added = !!res.data.added;
        btn.setAttribute('data-wishlisted', added ? 'true' : 'false');
        var icon = btn.querySelector('.material-symbols-outlined');
        if (icon) icon.style.fontVariationSettings = added ? "'FILL' 1" : "'FILL' 0";
        btn.classList.toggle('text-primary', added);
        btn.classList.toggle('text-on-surface-variant', !added);
        updateWishlistBadges(res.data.count);
      });
  });

  // Wishlist page actions (remove, clear, move to cart, move all)
  function syncWishlistEmptyState() {
    var remaining = document.querySelectorAll('[data-wishlist-item]:not([hidden])').length;
    var sub = document.getElementById('wishlist-subtitle');
    var gridSec = document.getElementById('wishlist-grid-section');
    var emptySec = document.getElementById('wishlist-empty-state');
    var actions = document.getElementById('wishlist-header-actions');
    if (sub) {
      sub.textContent = remaining === 0
        ? '0 saved items in your wishlist'
        : remaining + ' saved Ayurvedic formulation' + (remaining === 1 ? '' : 's') + ' ready to move to your cart';
    }
    if (remaining === 0) {
      if (gridSec) gridSec.setAttribute('hidden', '');
      if (actions) actions.setAttribute('hidden', '');
      if (emptySec) emptySec.removeAttribute('hidden');
    }
  }

  document.querySelectorAll('.remove-wishlist-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var pid = btn.getAttribute('data-product-id');
      var card = btn.closest('[data-wishlist-item]');
      var fd = new FormData();
      fd.append('action', 'vanaveda_wishlist_toggle');
      fd.append('nonce', cfg.nonce || '');
      fd.append('product_id', pid);
      fd.append('mode', 'remove');
      fetch(cfg.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          if (res && res.success) {
            if (card) card.setAttribute('hidden', '');
            updateWishlistBadges(res.data.count);
            syncWishlistEmptyState();
          }
        });
    });
  });

  document.querySelectorAll('.move-to-cart-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var pid = btn.getAttribute('data-product-id');
      var card = btn.closest('[data-wishlist-item]');
      var fd = new FormData();
      fd.append('action', 'vanaveda_wishlist_move_to_cart');
      fd.append('nonce', cfg.nonce || '');
      fd.append('product_id', pid);
      fetch(cfg.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          if (res && res.success) {
            if (card) card.setAttribute('hidden', '');
            updateWishlistBadges(res.data.wishlistCount);
            updateCartBadges(res.data.cartCount);
            syncWishlistEmptyState();
            if (window.VVCartDrawer && typeof window.VVCartDrawer.refresh === 'function') {
              window.VVCartDrawer.refresh();
              window.VVCartDrawer.open();
            }
          }
        });
    });
  });

  var clearWlBtn = document.getElementById('clear-wishlist-btn');
  if (clearWlBtn) {
    clearWlBtn.addEventListener('click', function () {
      var fd = new FormData();
      fd.append('action', 'vanaveda_wishlist_toggle');
      fd.append('nonce', cfg.nonce || '');
      fd.append('mode', 'clear');
      fetch(cfg.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          if (res && res.success) {
            document.querySelectorAll('[data-wishlist-item]').forEach(function (c) { c.setAttribute('hidden', ''); });
            updateWishlistBadges(0);
            syncWishlistEmptyState();
          }
        });
    });
  }

  var moveAllBtn = document.getElementById('move-all-btn');
  if (moveAllBtn) {
    moveAllBtn.addEventListener('click', function () {
      var fd = new FormData();
      fd.append('action', 'vanaveda_wishlist_move_to_cart');
      fd.append('nonce', cfg.nonce || '');
      fd.append('move_all', '1');
      fetch(cfg.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          if (res && res.success) {
            document.querySelectorAll('[data-wishlist-item]').forEach(function (c) { c.setAttribute('hidden', ''); });
            updateWishlistBadges(0);
            updateCartBadges(res.data.cartCount);
            syncWishlistEmptyState();
            if (window.VVCartDrawer && typeof window.VVCartDrawer.refresh === 'function') {
              window.VVCartDrawer.refresh();
              window.VVCartDrawer.open();
            }
          }
        });
  });
  }

  // AJAX Add to Cart on product cards
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('.vv-ajax-add-to-cart');
    if (!btn) return;
    var pid = btn.getAttribute('data-product-id');
    if (!pid || !cfg.wcCartAjaxUrl) return;

    var labelEl = btn.querySelector('[data-design-text-token]');
    var prev = labelEl ? labelEl.textContent : '';
    if (labelEl && cfg.i18n) labelEl.textContent = cfg.i18n.adding || 'Adding...';
    btn.disabled = true;

    var url = cfg.wcCartAjaxUrl.replace('%%endpoint%%', 'add_to_cart');
    var fd = new FormData();
    fd.append('product_id', pid);
    fd.append('quantity', '1');

    fetch(url, { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        btn.disabled = false;
        if (res && res.error && res.product_url) {
          window.location.href = res.product_url;
          return;
        }
        if (res && res.fragments) {
          if (window.VVCartDrawer && typeof window.VVCartDrawer.applyFragments === 'function') {
            window.VVCartDrawer.applyFragments(res.fragments);
          } else {
            Object.keys(res.fragments).forEach(function (selector) {
              var target = document.querySelector(selector);
              if (target) target.outerHTML = res.fragments[selector];
            });
          }
          var dNow = document.getElementById('cart-count');
          if (dNow) updateCartBadges(dNow.textContent);
        }
        if (btn.hasAttribute('data-buy-now') && cfg.checkoutUrl) {
          window.location.href = cfg.checkoutUrl;
          return;
        }
        if (window.VVCartDrawer && typeof window.VVCartDrawer.open === 'function') {
          window.VVCartDrawer.open();
        }
        if (labelEl && cfg.i18n) {
          labelEl.textContent = cfg.i18n.addedToCart || 'Added to Cart';
          setTimeout(function () { labelEl.textContent = prev; }, 1400);
        }
      })
      .catch(function () {
        btn.disabled = false;
        if (labelEl) labelEl.textContent = prev;
      });
  });

  // Newsletter forms
  document.querySelectorAll('.vv-newsletter-form').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var input = form.querySelector('input[name="email"]');
      var msg = form.parentElement.querySelector('.vv-newsletter-msg') || form.querySelector('.vv-newsletter-msg');
      if (!input || !cfg.ajaxUrl) return;
      var fd = new FormData();
      fd.append('action', 'vanaveda_newsletter_subscribe');
      fd.append('nonce', cfg.nonce || '');
      fd.append('email', input.value.trim());
      fetch(cfg.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          if (msg) {
            msg.classList.remove('hidden');
            msg.textContent = (res && res.data && res.data.message) ? res.data.message : 'Subscribed.';
          }
          if (res && res.success) form.reset();
        });
    });
  });

  // Contact form AJAX
  var contactForm = document.getElementById('vv-contact-form');
  if (contactForm && cfg.ajaxUrl) {
    contactForm.addEventListener('submit', function (e) {
      e.preventDefault();
      var errEl = document.getElementById('contact-error');
      var cName = ((contactForm.querySelector('[name="name"]') || {}).value || '').trim();
      var cPhone = ((contactForm.querySelector('[name="phone"]') || {}).value || '').replace(/\D/g, '');
      var cEmail = ((contactForm.querySelector('[name="email"]') || {}).value || '').trim();
      var cMsg = ((contactForm.querySelector('[name="message"]') || {}).value || '').trim();
      if (errEl) { errEl.hidden = true; errEl.textContent = ''; }
      if (!cName || !/^[A-Za-z\s.]{2,}$/.test(cName)) {
        if (errEl) { errEl.textContent = 'Please enter a valid full name using alphabets only.'; errEl.hidden = false; }
        return;
      }
      if (cPhone && cPhone.length !== 10) {
        if (errEl) { errEl.textContent = 'Please enter a valid 10-digit mobile number.'; errEl.hidden = false; }
        return;
      }
      if (!cEmail || !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(cEmail)) {
        if (errEl) { errEl.textContent = 'Please enter a valid email address.'; errEl.hidden = false; }
        return;
      }
      if (cMsg.length < 5) {
        if (errEl) { errEl.textContent = 'Please write a short message (at least 5 characters).'; errEl.hidden = false; }
        return;
      }
      var fd = new FormData(contactForm);
      var tVal = fd.get('topic');
      if (tVal === '__custom__') {
        var tCust = document.getElementById('contact-topic-custom');
        fd.set('topic', (tCust && tCust.value ? tCust.value.trim() : '') || 'Other Inquiry');
      }
      fd.append('action', 'vanaveda_contact_submit');
      fd.append('nonce', cfg.nonce || '');
      fetch(cfg.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          var box = document.getElementById('contact-success');
          var txt = document.getElementById('contact-success-text');
          if (box && txt && res && res.data) {
            txt.textContent = res.data.message;
            box.removeAttribute('hidden');
          }
          if (res && res.success) {
            contactForm.reset();
            var cnt = document.getElementById('contact-msg-count');
            if (cnt) cnt.textContent = '0/500';
          }
        });
    });
  }

  // Copy link on Blog Article
  document.querySelectorAll('.vv-copy-link').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var link = btn.getAttribute('data-copy-link') || window.location.href;
      if (navigator.clipboard) {
        navigator.clipboard.writeText(link);
        var span = btn.querySelector('span:last-child');
        if (span) {
          var prev = span.textContent;
          span.textContent = 'Copied';
          setTimeout(function () { span.textContent = prev; }, 1500);
        }
      }
    });
  });

  // FAQ live search & category filter
  var faqSearch = document.getElementById('vv-faq-search');
  var faqCatBtns = document.querySelectorAll('.vv-faq-cat-btn');
  var faqItems = document.querySelectorAll('[data-faq-item]');
  if (faqItems.length) {
    var activeFaqCat = 'all';
    var filterFaqs = function () {
      var q = faqSearch ? faqSearch.value.trim().toLowerCase() : '';
      var visible = 0;
      faqItems.forEach(function (item) {
        var cat = item.getAttribute('data-cat') || '';
        var matchCat = activeFaqCat === 'all' || cat === activeFaqCat;
        var matchQ = !q || item.textContent.toLowerCase().indexOf(q) !== -1;
        var show = matchCat && matchQ;
        item.hidden = !show;
        if (show) visible += 1;
      });
      var empty = document.getElementById('faq-empty');
      if (empty) empty.hidden = visible > 0;
    };
    if (faqSearch) faqSearch.addEventListener('input', filterFaqs);
    faqCatBtns.forEach(function (b) {
      b.addEventListener('click', function () {
        activeFaqCat = b.getAttribute('data-faq-cat') || 'all';
        faqCatBtns.forEach(function (x) {
          var sel = x === b;
          x.classList.toggle('bg-primary', sel);
          x.classList.toggle('text-on-primary', sel);
          x.classList.toggle('text-on-surface', !sel);
        });
        filterFaqs();
      });
    });
  }

  // Homepage Dosha / Prakriti Science Tabs (Vata, Pitta, Kapha)
  var doshaBtns = document.querySelectorAll('[data-dosha-tab]');
  var doshaPanels = document.querySelectorAll('[data-dosha-panel]');
  if (doshaBtns.length && doshaPanels.length) {
    doshaBtns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        var key = btn.getAttribute('data-dosha-tab');
        doshaBtns.forEach(function (b) {
          var active = b === btn;
          b.setAttribute('aria-selected', active ? 'true' : 'false');
          b.classList.toggle('bg-terracotta', active);
          b.classList.toggle('text-white', active);
          b.classList.toggle('bg-white/10', !active);
          b.classList.toggle('text-white/80', !active);
        });
        doshaPanels.forEach(function (p) {
          p.hidden = p.getAttribute('data-dosha-panel') !== key;
        });
      });
    });
  }

  // Book Appointment specialty selection & form submission
  var apptSelect = document.getElementById('vv-appt-specialty');
  var apptSection = document.getElementById('vv-appointment-form-section');
  document.querySelectorAll('.vv-select-specialty').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var val = btn.getAttribute('data-select-specialty');
      if (apptSelect && val) {
        apptSelect.value = val;
      }
      if (apptSection) {
        apptSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
    });
  });

  var apptForm = document.getElementById('vv-book-appointment-form');
  var apptFeedback = document.getElementById('vv-appointment-feedback');
  if (apptForm && apptFeedback) {
    apptForm.addEventListener('submit', function (e) {
      e.preventDefault();
      var nameVal = (apptForm.querySelector('[name="patient_name"]') || {}).value || '';
      var phoneVal = (apptForm.querySelector('[name="patient_phone"]') || {}).value || '';
      var digits = phoneVal.replace(/[^0-9]/g, '');
      var specVal = (apptForm.querySelector('[name="specialty"]') || {}).value || '';
      if (specVal === '__custom__') {
        var customSpecEl = document.getElementById('vv-appt-specialty-custom');
        specVal = (customSpecEl && customSpecEl.value ? customSpecEl.value.trim() : '') || 'Custom Concern';
      }
      var dateVal = (apptForm.querySelector('[name="preferred_date"]') || {}).value || '';
      var slotInput = apptForm.querySelector('[name="preferred_time"]:checked');
      var modeInput = apptForm.querySelector('[name="consult_mode"]:checked');
      var slotVal = slotInput ? slotInput.value : '';
      var modeVal = modeInput ? modeInput.value : 'Video Call';

      function showApptMessage(ok, msg, detail, waUrl) {
        apptFeedback.className = 'rounded-md p-4 text-body-md border ' + (ok
          ? 'bg-surface-container border-primary/30 text-on-surface'
          : 'bg-error-container border-error text-on-error-container');
        apptFeedback.textContent = '';
        var p = document.createElement('p');
        p.className = 'font-semibold';
        p.textContent = msg;
        apptFeedback.appendChild(p);
        if (detail) {
          var sub = document.createElement('p');
          sub.className = 'text-label-sm mt-1 text-on-surface-variant';
          sub.textContent = detail;
          apptFeedback.appendChild(sub);
        }
        if (waUrl) {
          var a = document.createElement('a');
          a.href = waUrl;
          a.target = '_blank';
          a.rel = 'noopener';
          a.className = 'inline-flex items-center gap-1 mt-2 font-label text-label-sm text-primary underline';
          a.textContent = 'Continue on WhatsApp';
          apptFeedback.appendChild(a);
        }
      }

      var emailVal = ((apptForm.querySelector('[name="patient_email"]') || {}).value || '').trim();
      if (!nameVal.trim() || !/^[A-Za-z\s.]{2,}$/.test(nameVal.trim())) {
        showApptMessage(false, 'Please enter a valid full name using alphabets only.');
        return;
      }
      if (digits.length !== 10) {
        showApptMessage(false, 'Please enter a valid 10-digit mobile / WhatsApp number.');
        return;
      }
      if (emailVal && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(emailVal)) {
        showApptMessage(false, 'Please enter a valid email address.');
        return;
      }
      if (!dateVal || !slotVal) {
        showApptMessage(false, 'Please select a date and preferred time slot.');
        return;
      }

      if (cfg.ajaxUrl && cfg.ajaxUrl.indexOf('admin-ajax.php') !== -1 && cfg.ajaxUrl.indexOf('example.com') === -1) {
        var fd = new FormData(apptForm);
        fd.set('specialty', specVal);
        fd.append('action', 'vanaveda_book_appointment');
        fd.append('nonce', cfg.nonce || '');
        fetch(cfg.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
          .then(function (r) { return r.json(); })
          .then(function (res) {
            if (res && res.success) {
              showApptMessage(
                true,
                (res.data.message || 'Appointment request saved!') + ' (Ref: ' + res.data.referenceId + ')',
                res.data.summary || '',
                res.data.whatsappUrl || ''
              );
              apptForm.reset();
            } else {
              showApptMessage(false, (res && res.data && res.data.message) || 'Could not submit booking.');
            }
          })
          .catch(function () {
            showApptMessage(false, 'Network error while saving your request. Please retry.');
          });
      } else {
        var demoRef = 'VVD-' + Math.random().toString(36).substring(2, 8).toUpperCase();
        showApptMessage(
          true,
          'Preview Confirmation (' + demoRef + '): Consultation request captured cleanly!',
          specVal + ' · ' + modeVal + ' · ' + dateVal + ' at ' + slotVal
        );
      }
    });
  }

  // Global Slim Top Progress Bar & Image Shimmer Skeleton (no full-page skeleton overlay)
  var progressBar = document.getElementById('vv-page-progress');
  var navTimer = null;

  function resetNavLoader() {
    window.clearTimeout(navTimer);
    if (progressBar) {
      progressBar.style.opacity = '0';
      progressBar.style.transform = 'scaleX(0)';
    }
  }

  function startNavLoader() {
    window.clearTimeout(navTimer);
    if (progressBar) {
      progressBar.style.opacity = '1';
      progressBar.style.transform = 'scaleX(0.38)';
      navTimer = window.setTimeout(function () {
        if (progressBar) progressBar.style.transform = 'scaleX(0.82)';
      }, 320);
    }
  }

  document.addEventListener('click', function (e) {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    var link = e.target && e.target.closest ? e.target.closest('a[href]') : null;
    if (!link) return;
    if (link.hasAttribute('download') || link.getAttribute('target') === '_blank') return;
    if (link.hasAttribute('data-cart-open') || link.hasAttribute('data-auth-open')) return;
    var href = link.getAttribute('href') || '';
    if (!href || href.charAt(0) === '#' || /^(mailto:|tel:|javascript:)/i.test(href)) return;
    try {
      var targetUrl = new URL(link.href, window.location.href);
      if (targetUrl.origin !== window.location.origin) return;
      if (targetUrl.pathname === window.location.pathname && targetUrl.search === window.location.search && targetUrl.hash) return;
    } catch (err) {
      return;
    }
    startNavLoader();
  });

  document.addEventListener('submit', function (e) {
    window.setTimeout(function () {
      if (!e.defaultPrevented) {
        startNavLoader();
      }
    }, 0);
  });

  window.addEventListener('pageshow', resetNavLoader);
  window.addEventListener('online', resetNavLoader);

  function markImgLoaded(img) {
    if (img && img.classList) img.classList.add('is-loaded');
  }

  document.querySelectorAll('main img, .vv-card-media img, .vv-combo-img img, .vv-pdp-stage img').forEach(function (img) {
    if (img.complete && img.naturalWidth > 0) {
      markImgLoaded(img);
      return;
    }
    window.setTimeout(function () { markImgLoaded(img); }, 6000);
  });

  document.addEventListener('load', function (e) {
    if (e.target && e.target.tagName === 'IMG') markImgLoaded(e.target);
  }, true);
  document.addEventListener('error', function (e) {
    if (e.target && e.target.tagName === 'IMG') markImgLoaded(e.target);
  }, true);

  // Behavioral Personalization Engine (Dwell-Time + Interest Prediction)
  (function initPersonaEngine() {
    var PKEY = 'vv_persona_v1';
    function loadP() {
      try {
        var d = JSON.parse(localStorage.getItem(PKEY) || '{}');
        if (!d || typeof d !== 'object') d = {};
        if (!d.scores) d.scores = { pain: 0, digest: 0, women: 0, combo: 0 };
        if (!Array.isArray(d.viewed)) d.viewed = [];
        return d;
      } catch (e) {
        return { scores: { pain: 0, digest: 0, women: 0, combo: 0 }, viewed: [] };
      }
    }
    function saveP(d) {
      try {
        d.lastUpdated = Date.now();
        localStorage.setItem(PKEY, JSON.stringify(d));
      } catch (e) {}
    }
    function detectConcern(txt) {
      var s = String(txt || '').toLowerCase();
      if (/(pain|joint|knee|dard|ghutn|kamar|zero-pain|zero pain)/.test(s)) return 'pain';
      if (/(digest|gas|acid|kabj|churn|kabjkaatu|pet|stomach)/.test(s)) return 'digest';
      if (/(women|she-feel|she feel|period|hormon|pcos|hair-free)/.test(s)) return 'women';
      if (/(combo|kit|balina|awaji|immun|energy|offer)/.test(s)) return 'combo';
      return '';
    }
    function track(concern, pts, prodTitle) {
      var d = loadP();
      if (concern && typeof d.scores[concern] === 'number') {
        d.scores[concern] = Math.min(100, d.scores[concern] + (pts || 1));
      }
      if (prodTitle) {
        var clean = String(prodTitle).trim();
        if (clean) {
          d.viewed = [clean].concat(d.viewed.filter(function (x) { return x !== clean; })).slice(0, 6);
        }
      }
      saveP(d);
    }
    function getTopConcern(minScore) {
      var d = loadP();
      var best = '';
      var bestVal = minScore || 2;
      Object.keys(d.scores).forEach(function (k) {
        if (d.scores[k] >= bestVal) {
          bestVal = d.scores[k];
          best = k;
        }
      });
      return best;
    }

    window.VVPersona = {
      track: track,
      detectConcern: detectConcern,
      getTopConcern: getTopConcern,
      getSummary: function () {
        var d = loadP();
        return { topConcern: getTopConcern(2), scores: d.scores, viewed: d.viewed };
      }
    };

    // Track current Product Page or URL keywords
    var pathSlug = window.location.pathname || '';
    var pageTitle = document.title || '';
    var pageC = detectConcern(pathSlug + ' ' + pageTitle);
    if (document.body && document.body.classList.contains('single-product')) {
      var h1 = document.querySelector('h1');
      track(pageC, 4, h1 ? h1.textContent : '');
    } else if (pageC) {
      track(pageC, 2, '');
    }

    // Track clicks on product cards / add-to-cart buttons
    document.addEventListener('click', function (e) {
      var addBtn = e.target.closest ? e.target.closest('.vv-add-to-cart, .single_add_to_cart_button, .vv-cd-upsell-btn') : null;
      var card = e.target.closest ? e.target.closest('article, .vv-product-card, .vv-combo-card, a[href*="/product/"]') : null;
      if (addBtn && card) {
        var c1 = detectConcern(card.textContent || '');
        var t1 = card.querySelector('h2, h3, .vv-card-title, .vv-combo-title');
        track(c1, 5, t1 ? t1.textContent : '');
      } else if (card) {
        var c2 = detectConcern((card.textContent || '') + ' ' + (card.getAttribute('href') || ''));
        if (c2) track(c2, 2, '');
      }
    });

    // Dwell-time tracking (>= 3 seconds viewing a product card or combo section)
    if ('IntersectionObserver' in window) {
      var dwellTimers = new WeakMap();
      var obs = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          var el = entry.target;
          if (entry.isIntersecting) {
            if (!dwellTimers.has(el)) {
              var tid = window.setTimeout(function () {
                var c = detectConcern(el.textContent || '');
                if (c) track(c, 1, '');
                obs.unobserve(el);
              }, 3000);
              dwellTimers.set(el, tid);
            }
          } else if (dwellTimers.has(el)) {
            window.clearTimeout(dwellTimers.get(el));
            dwellTimers.delete(el);
          }
        });
      }, { threshold: 0.6 });
      document.querySelectorAll('.vv-product-card, .vv-combo-card').forEach(function (el) { obs.observe(el); });
    }

    // Auto-personalize #shop-by-concern tab when returning with strong interest (score >= 4)
    var topC = getTopConcern(4);
    var concernWrap = document.getElementById('shop-by-concern');
    if (topC && concernWrap) {
      var tabs = concernWrap.querySelectorAll('[data-concern-filter]');
      var matchedTab = null;
      tabs.forEach(function (t) {
        var f = (t.getAttribute('data-concern-filter') || '').toLowerCase();
        if (topC === 'pain' && f.indexOf('pain') !== -1) matchedTab = t;
        else if (topC === 'digest' && f.indexOf('digest') !== -1) matchedTab = t;
        else if (topC === 'women' && f.indexOf('women') !== -1) matchedTab = t;
        else if (topC === 'combo' && f.indexOf('combo') !== -1) matchedTab = t;
      });
      if (matchedTab && !matchedTab.classList.contains('is-active')) {
        matchedTab.click();
      }
    }
  })();
})();
