/**
 * MAHE'S SERVICES — public website behaviour (header, mobile menu, services
 * menu, reveal on scroll). The EN / FR switch stays in assets/js/i18n.js.
 */
(function () {
  'use strict';
  document.documentElement.classList.add('js');

  var header = document.querySelector('.site-header');
  if (header) {
    var onScroll = function () { header.classList.toggle('is-scrolled', window.scrollY > 8); };
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });

    var menuBtn = header.querySelector('.menu-btn');
    if (menuBtn) {
      menuBtn.addEventListener('click', function () {
        var open = header.classList.toggle('is-open');
        menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        document.body.style.overflow = open ? 'hidden' : '';
      });
    }

    header.querySelectorAll('.nav__group > button').forEach(function (btn) {
      btn.addEventListener('click', function (e) {
        e.stopPropagation();
        var group = btn.parentElement;
        var open = group.classList.toggle('is-open');
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
      });
    });
    document.addEventListener('click', function (e) {
      header.querySelectorAll('.nav__group.is-open').forEach(function (g) {
        if (!g.contains(e.target)) { g.classList.remove('is-open'); g.querySelector('button').setAttribute('aria-expanded', 'false'); }
      });
    });
    document.addEventListener('keydown', function (e) {
      if (e.key !== 'Escape') return;
      header.querySelectorAll('.nav__group.is-open').forEach(function (g) { g.classList.remove('is-open'); });
      if (header.classList.contains('is-open')) { header.classList.remove('is-open'); document.body.style.overflow = ''; menuBtn && menuBtn.focus(); }
    });
  }

  // Reveal on scroll
  var items = document.querySelectorAll('.reveal');
  if ('IntersectionObserver' in window && items.length) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) { en.target.classList.add('is-in'); io.unobserve(en.target); }
      });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
    items.forEach(function (el) { io.observe(el); });
  } else {
    items.forEach(function (el) { el.classList.add('is-in'); });
  }
})();
