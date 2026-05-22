(function() {
  "use strict";

  // Moteur d'activation Global de Thème (Light & Dark Section Overrides)
  const themeToggleBtn = document.querySelector('#theme-toggle');
  const themeIconDark = document.querySelector('.theme-icon-dark');
  const themeIconLight = document.querySelector('.theme-icon-light');
  
  // Lecture de la mémoire locale du navigateur (LocalStorage)
  const currentTheme = localStorage.getItem('theme') || 'light';
  document.documentElement.setAttribute('data-theme', currentTheme);
  
  if (currentTheme === 'dark' && themeIconDark && themeIconLight) {
    themeIconDark.classList.add('d-none');
    themeIconLight.classList.remove('d-none');
  }

  if (themeToggleBtn) {
    themeToggleBtn.addEventListener('click', function() {
      let theme = document.documentElement.getAttribute('data-theme');
      if (theme === 'light') {
        document.documentElement.setAttribute('data-theme', 'dark');
        themeIconDark.classList.add('d-none');
        themeIconLight.classList.remove('d-none');
        localStorage.setItem('theme', 'dark');
      } else {
        document.documentElement.setAttribute('data-theme', 'light');
        themeIconLight.classList.add('d-none');
        themeIconDark.classList.remove('d-none');
        localStorage.setItem('theme', 'light');
      }
    });
  }

  // Calculateur d'estimation Dynamique Interactif
  const serviceType = document.querySelector('#serviceType');
  const serviceVolume = document.querySelector('#serviceVolume');
  const totalEstimate = document.querySelector('#totalEstimate');

  function calculateEstimate() {
    if (serviceType && serviceVolume && totalEstimate) {
      const cost = parseFloat(serviceType.value) * parseInt(serviceVolume.value);
      totalEstimate.textContent = `$${cost.toFixed(2)}`;
    }
  }

  if (serviceType && serviceVolume) {
    serviceType.addEventListener('change', calculateEstimate);
    serviceVolume.addEventListener('input', calculateEstimate);
  }

  // Gestion de la classe Scrolled lors des mouvements verticaux
  function toggleScrolled() {
    const selectBody = document.querySelector('body');
    const selectHeader = document.querySelector('#header');
    if (!selectHeader) return;
    window.scrollY > 100 ? selectBody.classList.add('scrolled') : selectBody.classList.remove('scrolled');
  }
  document.addEventListener('scroll', toggleScrolled);
  window.addEventListener('load', toggleScrolled);

  // Menu Mobile Toggle Navigation
  const mobileNavToggleBtn = document.querySelector('.mobile-nav-toggle');
  if (mobileNavToggleBtn) {
    mobileNavToggleBtn.addEventListener('click', function() {
      document.querySelector('body').classList.toggle('mobile-nav-active');
      this.classList.toggle('bi-list');
      this.classList.toggle('bi-x');
    });
  }

  // Gestion du Preloader
  const preloader = document.querySelector('#preloader');
  if (preloader) {
    window.addEventListener('load', () => preloader.remove());
  }

  // Initialisation automatique des sliders Swiper
  function initSwiper() {
    document.querySelectorAll(".init-swiper").forEach(function(swiperElement) {
      let config = JSON.parse(swiperElement.querySelector(".swiper-config").innerHTML.trim());
      new Swiper(swiperElement, config);
    });
  }
  window.addEventListener("load", initSwiper);

  // Initialisation AOS Animation on Scroll Engine
  function aosInit() {
    AOS.init({ duration: 600, easing: 'ease-in-out', once: true });
  }
  window.addEventListener('load', aosInit);

})();