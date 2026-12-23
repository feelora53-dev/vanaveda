(function () {
  'use strict';

  // Mobile filter drawer
  var openBtn = document.getElementById('vv-mobile-filter-open');
  var closeBtn = document.getElementById('vv-mobile-filter-close');
  var drawer = document.getElementById('mobile-filter-drawer');
  if (openBtn && drawer) {
    openBtn.addEventListener('click', function () { drawer.removeAttribute('hidden'); });
    drawer.addEventListener('click', function (e) {
      if (e.target === drawer) drawer.setAttribute('hidden', '');
    });
  }
  if (closeBtn && drawer) {
    closeBtn.addEventListener('click', function () { drawer.setAttribute('hidden', ''); });
  }

  // Smooth AJAX Shop Filtering & Sorting with In-Place Skeleton Grid
  var resultsBox = document.getElementById('vv-shop-results');
  var countBadge = document.getElementById('vv-shop-count');
  var sortSelect = document.getElementById('vv-sort-select');
  var filterForms = document.querySelectorAll('[data-vv-filter-form]');
  var activeReq = null;

  function renderResultsSkeleton() {
    if (!resultsBox) return;
    var cardsHtml = '';
    for (var i = 0; i < 6; i++) {
      cardsHtml +=
        '<div class="vv-skel-card">' +
          '<div class="vv-skel-thumb vv-skel-shimmer"></div>' +
          '<div class="vv-skel-line vv-skel-shimmer"></div>' +
          '<div class="vv-skel-line is-sm vv-skel-shimmer"></div>' +
        '</div>';
    }
    resultsBox.innerHTML = '<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 lg:gap-8 items-stretch">' + cardsHtml + '</div>';
  }

  function buildFilterUrl(formEl) {
    var action = (formEl && formEl.getAttribute('action')) || window.location.pathname;
    var url = new URL(action, window.location.origin);
    if (formEl) {
      var fd = new FormData(formEl);
      fd.forEach(function (val, key) {
        if (val !== '') url.searchParams.append(key, val);
      });
    }
    if (sortSelect && sortSelect.value) {
      url.searchParams.set('orderby', sortSelect.value);
    }
    return url.toString();
  }

  function fetchShopResults(targetUrl, pushHist) {
    if (!resultsBox) {
      window.location.href = targetUrl;
      return;
    }
    if (activeReq && typeof activeReq.abort === 'function') {
      activeReq.abort();
    }
    renderResultsSkeleton();
    if (drawer && !drawer.hasAttribute('hidden')) {
      drawer.setAttribute('hidden', '');
    }

    var ctrl = typeof AbortController !== 'undefined' ? new AbortController() : null;
    activeReq = ctrl;

    fetch(targetUrl, {
      credentials: 'same-origin',
      signal: ctrl ? ctrl.signal : undefined,
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
      .then(function (r) { return r.text(); })
      .then(function (html) {
        var doc = new DOMParser().parseFromString(html, 'text/html');
        var nextResults = doc.getElementById('vv-shop-results');
        var nextCount = doc.getElementById('vv-shop-count');
        if (nextResults) {
          resultsBox.innerHTML = nextResults.innerHTML;
          resultsBox.querySelectorAll('img').forEach(function (img) {
            if (img.complete) img.classList.add('is-loaded');
            else img.addEventListener('load', function () { img.classList.add('is-loaded'); }, { once: true });
          });
        }
        if (countBadge && nextCount) {
          countBadge.textContent = nextCount.textContent;
        }
        if (pushHist && window.history && window.history.pushState) {
          window.history.pushState({}, '', targetUrl);
        }
      })
      .catch(function (err) {
        if (err && err.name === 'AbortError') return;
        window.location.href = targetUrl;
      });
  }

  if (resultsBox && filterForms.length) {
    filterForms.forEach(function (formEl) {
      formEl.addEventListener('submit', function (e) {
        e.preventDefault();
        fetchShopResults(buildFilterUrl(formEl), true);
      });
      formEl.addEventListener('pointerdown', function (e) {
        var lbl = e.target && e.target.closest ? e.target.closest('label') : null;
        var radio = (e.target && e.target.type === 'radio') ? e.target : (lbl ? lbl.querySelector('input[type="radio"]') : null);
        if (radio) {
          radio.dataset.wasChecked = radio.checked ? '1' : '0';
        }
      });
      formEl.addEventListener('click', function (e) {
        var lbl = e.target && e.target.closest ? e.target.closest('label') : null;
        var radio = (e.target && e.target.type === 'radio') ? e.target : (lbl ? lbl.querySelector('input[type="radio"]') : null);
        if (radio && radio.dataset.wasChecked === '1') {
          e.preventDefault();
          radio.dataset.wasChecked = '0';
          radio.checked = false;
          filterForms.forEach(function (other) {
            if (other === formEl) return;
            var match = other.querySelector('[name="' + radio.name + '"][value="' + radio.value + '"]');
            if (match) match.checked = false;
          });
          fetchShopResults(buildFilterUrl(formEl), true);
        }
      });
      formEl.addEventListener('change', function (e) {
        var t = e.target;
        if (!t || (t.type !== 'checkbox' && t.type !== 'radio')) return;
        // Sync matching inputs across desktop & mobile filter forms
        filterForms.forEach(function (other) {
          if (other === formEl) return;
          var match = other.querySelector('[name="' + t.name + '"][value="' + t.value + '"]');
          if (match) match.checked = t.checked;
        });
        fetchShopResults(buildFilterUrl(formEl), true);
      });
    });

    document.querySelectorAll('[data-vv-filter-clear]').forEach(function (clr) {
      clr.addEventListener('click', function (e) {
        e.preventDefault();
        filterForms.forEach(function (f) { f.reset(); });
        fetchShopResults(clr.getAttribute('href') || window.location.pathname, true);
      });
    });

    if (sortSelect) {
      sortSelect.addEventListener('change', function () {
        fetchShopResults(buildFilterUrl(filterForms[0]), true);
      });
    }

    resultsBox.addEventListener('click', function (e) {
      var pageLink = e.target && e.target.closest ? e.target.closest('nav[aria-label="Product pagination"] a') : null;
      if (!pageLink) return;
      e.preventDefault();
      fetchShopResults(pageLink.href, true);
      resultsBox.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });

    window.addEventListener('popstate', function () {
      fetchShopResults(window.location.href, false);
    });
  }

  // All Brands Directory live filtering
  var searchInput = document.getElementById('brand-search-input');
  var catBtns = document.querySelectorAll('.brand-cat-btn');
  var alphaBtns = document.querySelectorAll('.alpha-btn');
  var cards = document.querySelectorAll('[data-brand-card]');
  var countEl = document.getElementById('brand-result-count');

  if (cards.length && (searchInput || catBtns.length || alphaBtns.length)) {
    var activeCat = 'all';
    var activeLetter = 'all';

    var filterBrands = function () {
      var q = searchInput ? searchInput.value.trim().toLowerCase() : '';
      var visible = 0;
      cards.forEach(function (card) {
        var letter = card.getAttribute('data-letter') || '';
        var cats = (card.getAttribute('data-cats') || '').split(' ');
        var text = card.textContent.toLowerCase();
        var matchCat = activeCat === 'all' || cats.indexOf(activeCat) !== -1;
        var matchLetter = activeLetter === 'all' || letter === activeLetter;
        var matchSearch = !q || text.indexOf(q) !== -1;
        var show = matchCat && matchLetter && matchSearch;
        card.hidden = !show;
        if (show) visible += 1;
      });
      if (countEl) {
        countEl.textContent = 'Showing ' + visible + ' matching brand' + (visible === 1 ? '' : 's');
      }
    };

    catBtns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        activeCat = btn.getAttribute('data-cat') || 'all';
        catBtns.forEach(function (b) {
          var isSel = b === btn;
          b.classList.toggle('bg-primary', isSel);
          b.classList.toggle('text-on-primary', isSel);
          b.classList.toggle('bg-surface-container-low', !isSel);
          b.classList.toggle('border', !isSel);
          b.classList.toggle('border-outline-variant', !isSel);
          b.classList.toggle('text-on-surface', !isSel);
        });
        filterBrands();
      });
    });

    alphaBtns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        activeLetter = btn.getAttribute('data-letter') || 'all';
        alphaBtns.forEach(function (b) {
          var isSel = b === btn;
          b.classList.toggle('bg-primary', isSel);
          b.classList.toggle('text-on-primary', isSel);
          b.classList.toggle('text-on-surface', !isSel);
        });
        filterBrands();
      });
    });

    if (searchInput) {
      searchInput.addEventListener('input', filterBrands);
    }
  }
})();
