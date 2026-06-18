/**
* Template Name: ZenBlog
* Template URL: https://bootstrapmade.com/zenblog-bootstrap-blog-template/
* Updated: Aug 08 2024 with Bootstrap v5.3.3
* Author: BootstrapMade.com
* License: https://bootstrapmade.com/license/
*/

(function() {
  "use strict";

  /**
   * Apply .scrolled class to the body as the page is scrolled down
   */
  function toggleScrolled() {
    const selectBody = document.querySelector('body');
    const selectHeader = document.querySelector('#header');
    if (!selectBody || !selectHeader) return;
    if (!selectHeader.classList.contains('scroll-up-sticky') && !selectHeader.classList.contains('sticky-top') && !selectHeader.classList.contains('fixed-top')) return;
    window.scrollY > 100 ? selectBody.classList.add('scrolled') : selectBody.classList.remove('scrolled');
  }

  document.addEventListener('scroll', toggleScrolled);
  window.addEventListener('load', toggleScrolled);

  /**
   * Mobile nav toggle
   */
  const mobileNavToggleBtn = document.querySelector('.mobile-nav-toggle');

  function mobileNavToogle() {
    if (!mobileNavToggleBtn) return;
    document.querySelector('body').classList.toggle('mobile-nav-active');
    mobileNavToggleBtn.classList.toggle('bi-list');
    mobileNavToggleBtn.classList.toggle('bi-x');
  }
  if (mobileNavToggleBtn) {
    mobileNavToggleBtn.addEventListener('click', mobileNavToogle);
  }

  /**
   * Hide mobile nav on same-page/hash links
   */
  document.querySelectorAll('#navmenu a').forEach(navmenu => {
    navmenu.addEventListener('click', () => {
      if (document.querySelector('.mobile-nav-active')) {
        mobileNavToogle();
      }
    });

  });

  /**
   * Toggle mobile nav dropdowns
   */
  document.querySelectorAll('.navmenu .toggle-dropdown').forEach(navmenu => {
    navmenu.addEventListener('click', function(e) {
      e.preventDefault();
      this.parentNode.classList.toggle('active');
      if (this.parentNode.nextElementSibling) {
        this.parentNode.nextElementSibling.classList.toggle('dropdown-active');
      }
      e.stopImmediatePropagation();
    });
  });

  /**
 * Preloader Management with Safety Timeout Override
 */
const preloader = document.querySelector('#preloader');
if (preloader) {
  // 1. Suppression normale dès que la page est prête
  window.addEventListener('load', () => {
    setTimeout(() => {
      preloader.remove();
    }, 50); // Petit délai de 50ms pour une transition fluide
  });

  // 2. SÉCURITÉ CRUCIALE : Si après 1.2 seconde le site n'a pas fini de tout charger,
  // on force la destruction du preloader pour afficher le site immédiatement au client.
  setTimeout(() => {
    if (document.body.contains(preloader)) {
      preloader.remove();
      console.log("Preloader forced down by safety timeout for better performance.");
    }
  }, 1200); // 1200 millisecondes (1.2s) d'attente maximum tolérée
}

  /**
   * Scroll top button
   */
  let scrollTop = document.querySelector('.scroll-top');

  function toggleScrollTop() {
    if (scrollTop) {
      window.scrollY > 100 ? scrollTop.classList.add('active') : scrollTop.classList.remove('active');
    }
  }
  if (scrollTop) {
    scrollTop.addEventListener('click', (e) => {
      e.preventDefault();
      window.scrollTo({
        top: 0,
        behavior: 'smooth'
      });
    });
  }

  window.addEventListener('load', toggleScrollTop);
  document.addEventListener('scroll', toggleScrollTop);

  /**
   * Animation on scroll function and init
   */
  function aosInit() {
    if (typeof AOS === 'undefined') return;
    AOS.init({
      duration: 600,
      easing: 'ease-in-out',
      once: true,
      mirror: false
    });
  }
  window.addEventListener('load', aosInit);

  /**
   * Init swiper sliders
   */
  function initSwiper() {
    if (typeof Swiper === 'undefined') return;
    document.querySelectorAll(".init-swiper").forEach(function(swiperElement) {
      const configElement = swiperElement.querySelector(".swiper-config");
      if (!configElement) return;

      let config = {};

      try {
        config = JSON.parse(configElement.innerHTML.trim());
      } catch (error) {
        console.warn("Invalid Swiper config skipped.", error);
        return;
      }

      if (swiperElement.classList.contains("swiper-tab") && typeof initSwiperWithCustomPagination === 'function') {
        initSwiperWithCustomPagination(swiperElement, config);
      } else {
        new Swiper(swiperElement, config);
      }
    });
  }

  window.addEventListener("load", initSwiper);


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
  


  // 6. Asynchronous Card Filtering Engine Matrix
const filterButtons = document.querySelectorAll('.filter-btn');
const credentialCards = document.querySelectorAll('.cert-card');

if (filterButtons.length > 0 && credentialCards.length > 0) {
    filterButtons.forEach(button => {
        button.addEventListener('click', () => {
            // Remove active indicator markers from other running keys
            filterButtons.forEach(btn => btn.classList.remove('active'));
            button.classList.add('active');

            const selectedCategory = button.getAttribute('data-filter');

            credentialCards.forEach(card => {
                const cardCategory = card.getAttribute('data-category');

                // Perform smooth animation transitions out/in during filtering
                if (selectedCategory === 'all' || cardCategory === selectedCategory) {
                    card.style.display = 'flex';
                    // Trigger native browser reflow processing to reset transitions
                    setTimeout(() => {
                        card.style.opacity = '1';
                        card.style.transform = 'scale(1) translateY(0)';
                    }, 50);
                } else {
                    card.style.opacity = '0';
                    card.style.transform = 'scale(0.95) translateY(10px)';
                    // Prevent element layout tracking conflict problems
                    setTimeout(() => {
                        card.style.display = 'none';
                    }, 300); // Syncs with CSS fade speeds
                }
            });
        });
    });
}

})();




