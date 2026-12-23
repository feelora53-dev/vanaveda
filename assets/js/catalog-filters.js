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
