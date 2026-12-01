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



});