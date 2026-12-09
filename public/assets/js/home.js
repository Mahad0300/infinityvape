/**
 * HOME PAGE JAVASCRIPT
 * Handles home page interactions, hero animations, and product showcase handlers.
 */

document.addEventListener('DOMContentLoaded', () => {
  // 1. Add To Cart Button Interactive Feedback & Cart Drawer Trigger
  const addToCartButtons = document.querySelectorAll('.btn-add-to-cart');
  addToCartButtons.forEach((btn) => {
    btn.addEventListener('click', (e) => {
      e.preventDefault();
      e.stopPropagation();

      const card = btn.closest('.product-card');
      const cartInstance = window.InfinityCart || window.NewVapeCart;
      if (card && cartInstance) {
        const titleEl = card.querySelector('.product-title a, .product-title');
        const priceEl = card.querySelector('.current-price');
        const imgEl = card.querySelector('.product-img');

        const title = titleEl ? titleEl.textContent.trim() : 'Vape Device';
        const priceStr = priceEl ? priceEl.textContent.replace(/[^0-9.]/g, '') : '19.99';
        const price = parseFloat(priceStr) || 19.99;
        const image = imgEl ? imgEl.getAttribute('src') : 'assets/images/no-image.svg';
        const id = btn.getAttribute('data-id') || title.toLowerCase().replace(/[^a-z0-9]+/g, '-');

        cartInstance.add({
          id: id,
          title: title,
          price: price,
          quantity: 1,
          flavor: '',
          image: image
        });
      }

      const originalText = btn.textContent;
      btn.textContent = 'ADDED!';
      btn.style.backgroundColor = '#10b981';
      btn.style.boxShadow = '0 4px 14px rgba(16, 185, 129, 0.4)';

      setTimeout(() => {
        btn.textContent = originalText;
        btn.style.backgroundColor = '';
        btn.style.boxShadow = '';
      }, 1500);
    });
  });

  // 3. Products Slider Arrow Navigation (Supports all showcases on page)
  const showcaseSections = document.querySelectorAll('.products-showcase-section');
  showcaseSections.forEach((section) => {
    const productsGrid = section.querySelector('.products-grid');
    const prevBtn = section.querySelector('.slider-arrow-btn.prev-btn');
    const nextBtn = section.querySelector('.slider-arrow-btn.next-btn');

    if (productsGrid && prevBtn && nextBtn) {
      const getScrollStep = () => {
        const firstCard = productsGrid.querySelector('.product-card');
        if (firstCard) {
          return firstCard.offsetWidth + 16;
        }
        return 250;
      };

      nextBtn.addEventListener('click', (e) => {
        e.preventDefault();
        const step = getScrollStep();
        const maxScroll = productsGrid.scrollWidth - productsGrid.clientWidth;

        if (productsGrid.scrollLeft >= maxScroll - 15) {
          productsGrid.scrollTo({ left: 0, behavior: 'smooth' });
        } else {
          productsGrid.scrollBy({ left: step * 2, behavior: 'smooth' });
        }
      });

      prevBtn.addEventListener('click', (e) => {
        e.preventDefault();
        const step = getScrollStep();

        if (productsGrid.scrollLeft <= 15) {
          productsGrid.scrollTo({ left: productsGrid.scrollWidth, behavior: 'smooth' });
        } else {
          productsGrid.scrollBy({ left: -step * 2, behavior: 'smooth' });
        }
      });
    }
  });

  // 4. Pass clicked home showcase section category ID for accurate product breadcrumbs (keeps /product/{slug} clean)
  const setHomeBreadcrumbCookie = (target) => {
    if (!target || typeof target.closest !== 'function') return;
    const link = target.closest('.product-card[data-breadcrumb-cid] a');
    if (!link) return;
    const card = link.closest('.product-card[data-breadcrumb-cid]');
    const cid = card ? parseInt(card.getAttribute('data-breadcrumb-cid'), 10) : 0;
    if (cid > 0) {
      document.cookie = 'iv_bc_cid=' + encodeURIComponent(String(cid)) + '; path=/; max-age=20; SameSite=Lax';
    }
  };
  document.addEventListener('pointerdown', (e) => setHomeBreadcrumbCookie(e.target), true);
  document.addEventListener('click', (e) => setHomeBreadcrumbCookie(e.target), true);

  // 5. Mobile Hero Bento Slider (<= 640px)
  const heroGrid = document.querySelector('.hero-bento-grid');
  const heroDots = document.querySelectorAll('#heroMobileDots .hero-mobile-dot');
  const heroPrev = document.getElementById('heroMobilePrev');
  const heroNext = document.getElementById('heroMobileNext');

  if (heroGrid && heroDots.length > 0) {
    const slides = heroGrid.querySelectorAll('.hero-bento-card');
    let currentSlide = 0;
    let autoTimer = null;

    const updateDots = (idx) => {
      currentSlide = idx;
      heroDots.forEach((dot, i) => {
        dot.classList.toggle('is-active', i === idx);
      });
    };

    const goToSlide = (idx) => {
      if (!slides.length) return;
      const targetIdx = (idx + slides.length) % slides.length;
      const slideEl = slides[targetIdx];
      if (slideEl) {
        heroGrid.scrollTo({ left: slideEl.offsetLeft - heroGrid.offsetLeft, behavior: 'smooth' });
        updateDots(targetIdx);
      }
    };

    const startAuto = () => {
      if (autoTimer) clearInterval(autoTimer);
      autoTimer = setInterval(() => {
        if (window.innerWidth <= 640) {
          goToSlide(currentSlide + 1);
        }
      }, 4000);
    };

    heroDots.forEach((dot, i) => {
      dot.addEventListener('click', () => {
        goToSlide(i);
        startAuto();
      });
    });

    if (heroPrev) {
      heroPrev.addEventListener('click', () => {
        goToSlide(currentSlide - 1);
        startAuto();
      });
    }

    if (heroNext) {
      heroNext.addEventListener('click', () => {
        goToSlide(currentSlide + 1);
        startAuto();
      });
    }

    let scrollDebounce = null;
    heroGrid.addEventListener('scroll', () => {
      if (window.innerWidth > 640) return;
      clearTimeout(scrollDebounce);
      scrollDebounce = setTimeout(() => {
        const w = heroGrid.clientWidth || 1;
        const idx = Math.round(heroGrid.scrollLeft / w);
        updateDots(Math.max(0, Math.min(slides.length - 1, idx)));
      }, 60);
    }, { passive: true });

    heroGrid.addEventListener('touchstart', () => {
      if (autoTimer) clearInterval(autoTimer);
    }, { passive: true });

    heroGrid.addEventListener('touchend', startAuto, { passive: true });
    startAuto();
  }

});