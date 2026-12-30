(function () {
  'use strict';

  // Mobile navigation
  var toggle = document.querySelector('.nav-toggle');
  if (toggle) {
    toggle.addEventListener('click', function () {
      var open = document.body.classList.toggle('nav-open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  // Header state on scroll
  var onScroll = function () { document.body.classList.toggle('is-scrolled', window.scrollY > 10); };
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  // Pointer spotlight on cards
  document.addEventListener('pointermove', function (ev) {
    var card = ev.target.closest && ev.target.closest('.card');
    if (!card) return;
    var r = card.getBoundingClientRect();
    card.style.setProperty('--mx', (ev.clientX - r.left) + 'px');
    card.style.setProperty('--my', (ev.clientY - r.top) + 'px');
  }, { passive: true });

  // Tabs: <div data-tabs> with .tab[data-tab="id"] and .tab-panel[id]
  document.querySelectorAll('[data-tabs]').forEach(function (root) {
    var tabs = root.querySelectorAll('.tab');
    tabs.forEach(function (tab) {
      tab.addEventListener('click', function () {
        tabs.forEach(function (t) {
          t.classList.toggle('is-active', t === tab);
          t.setAttribute('aria-selected', t === tab ? 'true' : 'false');
        });
        root.querySelectorAll('.tab-panel').forEach(function (p) {
          p.classList.toggle('is-active', p.id === tab.dataset.tab);
        });
      });
    });
  });

  // Reveal on scroll
  var items = document.querySelectorAll('.reveal');
  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) { en.target.classList.add('is-in'); io.unobserve(en.target); }
      });
    }, { threshold: 0.12 });
    items.forEach(function (el) { io.observe(el); });
  } else {
    items.forEach(function (el) { el.classList.add('is-in'); });
  }

  // Live reference prices (Digital Assets site). Fails quietly if offline.
  var priceEls = document.querySelectorAll('[data-price]');
  if (priceEls.length && window.fetch) {
    var url = 'https://api.coingecko.com/api/v3/simple/price?ids=bitcoin,ripple,stellar,tether&vs_currencies=usd&include_24hr_change=true';
    fetch(url).then(function (r) { return r.ok ? r.json() : Promise.reject(); }).then(function (data) {
      priceEls.forEach(function (el) {
        var d = data[el.dataset.price];
        if (!d) return;
        var p = d.usd;
        var dp = p >= 100 ? 0 : (p >= 1 ? 2 : 4);
        el.querySelector('strong').textContent = '$' + p.toLocaleString('en-US', { minimumFractionDigits: dp, maximumFractionDigits: dp });
        var ch = d.usd_24h_change;
        var span = el.querySelector(':scope > span:last-child');
        if (typeof ch === 'number') {
          span.textContent = (ch >= 0 ? '+' : '') + ch.toFixed(2) + '% 24h';
          span.className = ch >= 0 ? 'up' : 'down';
        }
      });
      var stamp = document.querySelector('[data-price-stamp]');
      if (stamp) stamp.textContent = 'Reference prices via CoinGecko · updated ' + new Date().toLocaleTimeString();
    }).catch(function () { /* keep placeholders */ });
  }
})();
