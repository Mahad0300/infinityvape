<?php
/** HOMEPAGE (index.php) */
$page_title = 'Infinity Vape Shop | Every Flavor. In Stock.';
$page_js = 'home';

$page_schema = <<<'SCHEMA'
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@graph": [
    {
      "@type": "Organization",
      "@id": "https://infinityvapeshop.com/#organization",
      "name": "Infinity Vape Shop",
      "url": "https://infinityvapeshop.com/",
      "logo": {
        "@type": "ImageObject",
        "url": "https://infinityvapeshop.com/infinityvapeshoplogo.jpg"
      },
      "description": "Infinity Vape Shop is an online store offering disposable vapes, e-liquids, nicotine pouches, vape kits, and vaping accessories.",
      "sameAs": [
        "https://www.facebook.com/infinityvapeshopusa/",
        "https://www.instagram.com/infinityvape.shop/",
        "https://www.pinterest.com/infinityvapeshop/",
        "https://youtube.com/@infinityvapeshop",
        "https://x.com/infinityvapes"
      ]
    },
    {
      "@type": "WebSite",
      "@id": "https://infinityvapeshop.com/#website",
      "name": "Infinity Vape Shop",
      "url": "https://infinityvapeshop.com/",
      "description": "Infinity Vape Shop online store.",
      "publisher": {
        "@id": "https://infinityvapeshop.com/#organization"
      },
      "inLanguage": "en-US"
    },
    {
      "@type": "WebPage",
      "@id": "https://infinityvapeshop.com/#webpage",
      "url": "https://infinityvapeshop.com/",
      "name": "Infinity Vape Shop",
      "description": "Explore disposable vapes, e-liquids, nicotine pouches, vape kits, and accessories at Infinity Vape Shop.",
      "isPartOf": {
        "@id": "https://infinityvapeshop.com/#website"
      },
      "about": {
        "@id": "https://infinityvapeshop.com/#organization"
      },
      "inLanguage": "en-US"
    }
  ]
}
</script>
SCHEMA;

include dirname(__DIR__) . '/includes/header.php';
?>

<!-- ==========================================
     HERO BENTO BANNER SECTION (Dynamic from Admin Theme Sections)
     ========================================== -->
<?php
$rawHeroSlides = $heroSlides ?? \App\Models\ThemeSection::getHeroSlides();
$activeHeroSlides = array_values(array_filter($rawHeroSlides, function ($s) {
  return !empty($s['is_active']) && !empty(trim((string) ($s['image_url'] ?? '')));
}));

if (empty($activeHeroSlides)) {
  $activeHeroSlides = [
    ['image_url' => 'assets/images/new-arrival-banners.webp', 'button_text' => 'Shop Now', 'button_url' => 'new-arrivals', 'alt_text' => 'New Arrival Banners'],
    ['image_url' => 'assets/images/e-liquid-banner.webp', 'button_text' => 'Shop Now', 'button_url' => 'e-liquids', 'alt_text' => 'E Liquid Banner'],
    ['image_url' => 'assets/images/vape-kit-banners.webp', 'button_text' => 'Shop Now', 'button_url' => 'vape-kits', 'alt_text' => 'Vape Kit Banners'],
  ];
}

$resolveBannerImg = static function ($path) {
  $path = trim((string) $path);
  if ($path === '') return url('assets/images/no-image.svg');
  return preg_match('~^(https?://|//|data:)~i', $path) ? $path : url(ltrim($path, '/'));
};

$resolveBannerUrl = static function ($link) {
  $link = trim((string) $link);
  if ($link === '' || $link === '#') return url('collections');
  return preg_match('~^(https?://|//|#|mailto:|tel:)~i', $link) ? $link : url(ltrim($link, '/'));
};

$mainSlide = $activeHeroSlides[0];
$sideSlides = array_slice($activeHeroSlides, 1, 2);
$extraMainSlides = array_slice($activeHeroSlides, 3);
$totalBannerCards = 1 + count($sideSlides);
?>
<section class="hero-bento-section">
  <div class="container">
    <div class="hero-bento-grid">

      <!-- Left: Large Main Featured Banner (auto-rotates if 4+ active banners exist) -->
      <div class="hero-bento-card hero-bento-main" id="heroMainBentoCard">
        <?php
        $mainSlidesList = array_merge([$mainSlide], $extraMainSlides);
        foreach ($mainSlidesList as $mIdx => $mSlide):
          $mImg = $resolveBannerImg($mSlide['image_url'] ?? '');
          $mAlt = function_exists('image_alt_from_path')
            ? image_alt_from_path($mImg, $mSlide['alt_text'] ?? ($mSlide['title'] ?? 'Infinity Vape Shop'))
            : ($mSlide['alt_text'] ?? 'Infinity Vape Shop');
          $mHref = $resolveBannerUrl($mSlide['button_url'] ?? 'collections');
          $mBtnText = !empty($mSlide['button_text']) ? $mSlide['button_text'] : 'Shop Now';
          $isFirstMain = ($mIdx === 0);
        ?>
        <div class="hero-main-slide-item<?= $isFirstMain ? ' is-active' : '' ?>" style="<?= count($mainSlidesList) > 1 ? ('position:' . ($isFirstMain ? 'relative' : 'absolute') . ';inset:0;width:100%;height:100%;transition:opacity 0.45s ease;opacity:' . ($isFirstMain ? '1' : '0') . ';pointer-events:' . ($isFirstMain ? 'auto' : 'none') . ';') : 'width:100%;height:100%;position:relative;' ?>">
          <img
            src="<?= htmlspecialchars($mImg) ?>"
            alt="<?= htmlspecialchars($mAlt) ?>"
            class="hero-bento-bg"
            onerror="this.onerror=null;this.src='<?= url('assets/images/no-image.svg') ?>';"
          >
          <div class="hero-bento-overlay">
            <a href="<?= htmlspecialchars($mHref) ?>" class="hero-bento-btn">
              <span><?= htmlspecialchars($mBtnText) ?></span>
              <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="5" y1="12" x2="19" y2="12"></line>
                <polyline points="13 6 19 12 13 18"></polyline>
              </svg>
            </a>
          </div>
        </div>
        <?php endforeach; ?>
      </div>

      <!-- Right: 2 Stacked Promo Banners -->
      <?php if (!empty($sideSlides)): ?>
      <div class="hero-bento-side-col">
        <?php foreach ($sideSlides as $sSlide):
          $sImg = $resolveBannerImg($sSlide['image_url'] ?? '');
          $sAlt = function_exists('image_alt_from_path')
            ? image_alt_from_path($sImg, $sSlide['alt_text'] ?? ($sSlide['title'] ?? 'Infinity Vape Shop'))
            : ($sSlide['alt_text'] ?? 'Infinity Vape Shop');
          $sHref = $resolveBannerUrl($sSlide['button_url'] ?? 'collections');
          $sBtnText = !empty($sSlide['button_text']) ? $sSlide['button_text'] : 'Shop Now';
        ?>
        <div class="hero-bento-card hero-bento-side">
          <img
            src="<?= htmlspecialchars($sImg) ?>"
            alt="<?= htmlspecialchars($sAlt) ?>"
            class="hero-bento-bg"
            onerror="this.onerror=null;this.src='<?= url('assets/images/no-image.svg') ?>';"
          >
          <div class="hero-bento-overlay">
            <a href="<?= htmlspecialchars($sHref) ?>" class="hero-bento-btn">
              <span><?= htmlspecialchars($sBtnText) ?></span>
              <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="5" y1="12" x2="19" y2="12"></line>
                <polyline points="13 6 19 12 13 18"></polyline>
              </svg>
            </a>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

    </div>

    <!-- Mobile Hero Slider Controls (Visible only <= 640px) -->
    <div class="hero-mobile-controls" id="heroMobileControls" aria-label="Hero banner slider controls">
      <button type="button" class="hero-mobile-arrow prev" id="heroMobilePrev" aria-label="Previous banner">
        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg>
      </button>
      <div class="hero-mobile-dots" id="heroMobileDots">
        <?php for ($d = 0; $d < $totalBannerCards; $d++): ?>
          <button type="button" class="hero-mobile-dot<?= $d === 0 ? ' is-active' : '' ?>" data-slide="<?= $d ?>" aria-label="Slide <?= $d + 1 ?>"></button>
        <?php endfor; ?>
      </div>
      <button type="button" class="hero-mobile-arrow next" id="heroMobileNext" aria-label="Next banner">
        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg>
      </button>
    </div>
  </div>
</section>
<?php if (count($mainSlidesList) > 1): ?>
<script>
  (function () {
    var mainCard = document.getElementById('heroMainBentoCard');
    if (!mainCard) return;
    var items = mainCard.querySelectorAll('.hero-main-slide-item');
    if (items.length <= 1) return;
    var idx = 0;
    setInterval(function () {
      items[idx].style.opacity = '0';
      items[idx].style.pointerEvents = 'none';
      items[idx].style.position = 'absolute';
      idx = (idx + 1) % items.length;
      items[idx].style.position = 'relative';
      items[idx].style.opacity = '1';
      items[idx].style.pointerEvents = 'auto';
    }, 5000);
  })();
</script>
<?php endif; ?>

<!-- ==========================================
     BROWSE CATEGORIES SECTION
     ========================================== -->
<section class="browse-categories-section">
  <div class="container">
    
    <!-- Section Header -->
    <div class="section-header">
      <h1 class="section-title">Browse Our Vape Categories</h1>
    </div>

    <!-- Category Cards Grid -->
    <div class="categories-grid">
      <?php $categories = $categories ?? []; ?>
      <?php if (!empty($categories)): ?>
        <?php
        foreach ($categories as $cat):
          $catUrl = url(urlencode($cat['slug']));
          $imgUrl = !empty($cat['header_image_url']) ? $cat['header_image_url'] : 'assets/images/no-image.svg';
          if (!preg_match('~^(https?://|//|#)~i', $imgUrl)) {
            $imgUrl = url($imgUrl);
          }
          ?>
          <a href="<?= htmlspecialchars($catUrl) ?>" class="category-card">
            <div class="category-card-media">
              <img src="<?= htmlspecialchars($imgUrl) ?>" alt="<?= htmlspecialchars(image_alt_from_path($imgUrl, $cat['name'])) ?>" class="category-card-img" onerror="this.onerror=null;this.src='<?= url('assets/images/no-image.svg') ?>';">
            </div>
            <div class="category-card-info">
              <h3 class="category-card-title"><?= htmlspecialchars($cat['name']) ?></h3>
              <?php if (!empty($cat['short_description'])): ?>
                <p class="category-card-desc"><?= htmlspecialchars($cat['short_description']) ?></p>
              <?php endif; ?>
              <span class="category-card-cta">Shop Now</span>
            </div>
          </a>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

  </div>
</section>

<!-- ==========================================
     NEW ARRIVALS: LATEST PRODUCTS SECTION
     ========================================== -->
<section class="products-showcase-section">
  <div class="container">
    
    <!-- Section Header with Title & Navigation Controls -->
    <div class="products-section-header home-centered-header">
      <div class="products-header-left">
        <h2 class="products-section-title">New Arrivals</h2>
      </div>
      <div class="products-header-right">
        <a href="<?= url('new-arrivals') ?>" class="view-all-link">
          View All
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="9 18 15 12 9 6"></polyline>
          </svg>
        </a>
        <div class="slider-nav-arrows">
          <button type="button" class="slider-arrow-btn prev-btn" aria-label="Previous">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <polyline points="15 18 9 12 15 6"></polyline>
            </svg>
          </button>
          <button type="button" class="slider-arrow-btn next-btn" aria-label="Next">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <polyline points="9 18 15 12 9 6"></polyline>
            </svg>
          </button>
        </div>
      </div>
    </div>

            <!-- Products Grid (6 Columns) -->
    <div class="products-grid">
      <?php $newArrivals = $newArrivals ?? []; ?>
      <?php if (!empty($newArrivals)): ?>
        <?php foreach ($newArrivals as $prod): ?>
          <?php
          $pId = $prod['id'];
          $pSlug = !empty($prod['slug']) ? $prod['slug'] : $pId;
          $pTitle = $prod['title'] ?? $prod['name'] ?? '';
          $pPrice = (float) ($prod['base_price'] ?? 0);
          $pCompare = !empty($prod['compare_price']) ? (float) $prod['compare_price'] : 0;
          $pImg = !empty($prod['featured_image']) && $prod['featured_image'] !== 'assets/images/vape-image.webp' ? $prod['featured_image'] : 'assets/images/no-image.svg';
          if (!preg_match('~^(https?://|//|#)~i', $pImg)) {
            $pImg = url($pImg);
          }
          $brandName = !empty($prod['brand']) ? $prod['brand'] : (!empty($prod['brand_name']) ? $prod['brand_name'] : '');
          $cardRevCount = isset($prod['reviews_count']) ? (int) $prod['reviews_count'] : 0;
          $cardRating = !empty($prod['rating_avg']) ? (int) round($prod['rating_avg']) : ($cardRevCount > 0 ? 5 : 0);
          $cardStars = ($cardRevCount > 0)
            ? (str_repeat('★', $cardRating) . str_repeat('☆', max(0, 5 - $cardRating)))
            : '☆☆☆☆☆';
          ?>
          <div class="product-card" data-breadcrumb-cid="<?= (int) ($prod['collection_id'] ?? 0) ?>">
            <div class="product-card-media">
              <?php
              if ($pCompare > $pPrice):
                $pDiscPct = round((($pCompare - $pPrice) / $pCompare) * 100);
                ?>
                <div class="product-badges">
                  <span class="badge badge-discount">-<?= $pDiscPct ?>%</span>
                </div>
              <?php endif; ?>
              <a href="<?= url('product/' . urlencode($pSlug)) ?>" class="product-img-wrap">
                <img src="<?= htmlspecialchars($pImg) ?>" alt="<?= htmlspecialchars(image_alt_from_path($pImg, $pTitle)) ?>" class="product-img" onerror="this.onerror=null;this.src='<?= url('assets/images/no-image.svg') ?>';">
              </a>
              <div class="product-action-wrap">
                <button type="button" class="btn-add-to-cart" data-id="<?= $pId ?>" data-title="<?= htmlspecialchars($pTitle) ?>" data-price="<?= number_format($pPrice, 2, '.', '') ?>" data-image="<?= htmlspecialchars($pImg) ?>">ADD TO CART</button>
              </div>
            </div>
            <div class="product-card-info">
              <?php if (!empty($brandName)): ?>
                <div class="card-brand-tag"><?= htmlspecialchars($brandName) ?></div>
              <?php endif; ?>
              <h3 class="product-title">
                <a href="<?= url('product/' . urlencode($pSlug)) ?>"><?= htmlspecialchars($pTitle) ?></a>
              </h3>
              <div class="card-rating-row">
                <span class="card-stars" style="<?= ($cardRevCount === 0) ? 'color: #cbd5e1;' : '' ?>"><?= $cardStars ?></span>
                <span class="card-reviews-count">(<?= $cardRevCount > 0 ? $cardRevCount : 'no reviews' ?>)</span>
              </div>
              <div class="product-price-row">
                <span class="current-price">$<?= number_format($pPrice, 2) ?></span>
                <?php if ($pCompare > $pPrice): ?>
                  <span class="old-price">$<?= number_format($pCompare, 2) ?></span>
                <?php endif; ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- ==========================================
     BEST SELLING VAPES & E-LIQUIDS SECTION
     ========================================== -->
<section class="products-showcase-section">
  <div class="container">
    
    <!-- Section Header with Title & Navigation Controls -->
    <div class="products-section-header home-centered-header">
      <div class="products-header-left">
        <h2 class="products-section-title">Best Selling</h2>
      </div>
      <div class="products-header-right">
        <a href="<?= url('best-selling') ?>" class="view-all-link">
          View All
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="9 18 15 12 9 6"></polyline>
          </svg>
        </a>
        <div class="slider-nav-arrows">
          <button type="button" class="slider-arrow-btn prev-btn" aria-label="Previous">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <polyline points="15 18 9 12 15 6"></polyline>
            </svg>
          </button>
          <button type="button" class="slider-arrow-btn next-btn" aria-label="Next">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <polyline points="9 18 15 12 9 6"></polyline>
            </svg>
          </button>
        </div>
      </div>
    </div>

            <!-- Products Carousel Track (10 Products) -->
    <div class="products-grid">
      <?php $bestSellers = $bestSellers ?? []; ?>
      <?php if (!empty($bestSellers)): ?>
        <?php foreach ($bestSellers as $prod): ?>
          <?php
          $pId = $prod['id'];
          $pSlug = !empty($prod['slug']) ? $prod['slug'] : $pId;
          $pTitle = $prod['title'] ?? $prod['name'] ?? '';
          $pPrice = (float) ($prod['base_price'] ?? 0);
          $pCompare = !empty($prod['compare_price']) ? (float) $prod['compare_price'] : 0;
          $pImg = !empty($prod['featured_image']) && $prod['featured_image'] !== 'assets/images/vape-image.webp' ? $prod['featured_image'] : 'assets/images/no-image.svg';
          if (!preg_match('~^(https?://|//|#)~i', $pImg)) {
            $pImg = url($pImg);
          }
          $brandName = !empty($prod['brand']) ? $prod['brand'] : (!empty($prod['brand_name']) ? $prod['brand_name'] : '');
          $cardRevCount = isset($prod['reviews_count']) ? (int) $prod['reviews_count'] : 0;
          $cardRating = !empty($prod['rating_avg']) ? (int) round($prod['rating_avg']) : ($cardRevCount > 0 ? 5 : 0);
          $cardStars = ($cardRevCount > 0)
            ? (str_repeat('★', $cardRating) . str_repeat('☆', max(0, 5 - $cardRating)))
            : '☆☆☆☆☆';
          ?>
          <div class="product-card" data-breadcrumb-cid="<?= (int) ($prod['collection_id'] ?? 0) ?>">
            <div class="product-card-media">
              <?php
              if ($pCompare > $pPrice):
                $pDiscPct = round((($pCompare - $pPrice) / $pCompare) * 100);
                ?>
                <div class="product-badges">
                  <span class="badge badge-discount">-<?= $pDiscPct ?>%</span>
                </div>
              <?php endif; ?>
              <a href="<?= url('product/' . urlencode($pSlug)) ?>" class="product-img-wrap">
                <img src="<?= htmlspecialchars($pImg) ?>" alt="<?= htmlspecialchars(image_alt_from_path($pImg, $pTitle)) ?>" class="product-img" onerror="this.onerror=null;this.src='<?= url('assets/images/no-image.svg') ?>';">
              </a>
              <div class="product-action-wrap">
                <button type="button" class="btn-add-to-cart" data-id="<?= $pId ?>" data-title="<?= htmlspecialchars($pTitle) ?>" data-price="<?= number_format($pPrice, 2, '.', '') ?>" data-image="<?= htmlspecialchars($pImg) ?>">ADD TO CART</button>
              </div>
            </div>
            <div class="product-card-info">
              <?php if (!empty($brandName)): ?>
                <div class="card-brand-tag"><?= htmlspecialchars($brandName) ?></div>
              <?php endif; ?>
              <h3 class="product-title">
                <a href="<?= url('product/' . urlencode($pSlug)) ?>"><?= htmlspecialchars($pTitle) ?></a>
              </h3>
              <div class="card-rating-row">
                <span class="card-stars" style="<?= ($cardRevCount === 0) ? 'color: #cbd5e1;' : '' ?>"><?= $cardStars ?></span>
                <span class="card-reviews-count">(<?= $cardRevCount > 0 ? $cardRevCount : 'no reviews' ?>)</span>
              </div>
              <div class="product-price-row">
                <span class="current-price">$<?= number_format($pPrice, 2) ?></span>
                <?php if ($pCompare > $pPrice): ?>
                  <span class="old-price">$<?= number_format($pCompare, 2) ?></span>
                <?php endif; ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- ==========================================
     TRUST / FEATURES & PROMO BANNER SECTION
     ========================================== -->
<section class="features-bar-section">
  <div class="container">
    <div class="features-trust-card">
      
      <!-- Top Row: 5 Features (Horizontal Layout) -->
      <div class="features-row">
        
        <!-- Feature 1: Fast Shipping -->
        <div class="feature-item">
          <div class="feature-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <rect x="2" y="4" width="13" height="12" rx="1.5"></rect>
              <path d="M15 8h4.5l3.5 4v4h-8V8z"></path>
              <circle cx="6" cy="18.5" r="2.5"></circle>
              <circle cx="18" cy="18.5" r="2.5"></circle>
              <line x1="-1" y1="8" x2="2" y2="8"></line>
              <line x1="-2" y1="11" x2="1" y2="11"></line>
              <line x1="-1" y1="14" x2="2" y2="14"></line>
            </svg>
          </div>
          <div class="feature-text">
            <h4 class="feature-title">Fast Shipping</h4>
            <p class="feature-desc">We ship fastest delivery</p>
          </div>
        </div>

        <div class="feature-divider"></div>

        <!-- Feature 2: Secure Checkout -->
        <div class="feature-item">
          <div class="feature-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
              <polyline points="9 12 11 14 15 10"></polyline>
            </svg>
          </div>
          <div class="feature-text">
            <h4 class="feature-title">Secure Checkout</h4>
            <p class="feature-desc">SSL encrypted payments</p>
          </div>
        </div>

        <div class="feature-divider"></div>

        <!-- Feature 3: Lower Prices -->
        <div class="feature-item">
          <div class="feature-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path>
              <circle cx="7" cy="7" r="1.5"></circle>
            </svg>
          </div>
          <div class="feature-text">
            <h4 class="feature-title">Lower Prices</h4>
            <p class="feature-desc">Price match guarantee</p>
          </div>
        </div>

        <div class="feature-divider"></div>

        <!-- Feature 4: Authentic Products -->
        <div class="feature-item">
          <div class="feature-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <path d="M3.85 8.62a4 4 0 0 1 4.78-4.77 4 4 0 0 1 6.74 0 4 4 0 0 1 4.78 4.78 4 4 0 0 1 0 6.74 4 4 0 0 1-4.77 4.78 4 4 0 0 1-6.75 0 4 4 0 0 1-4.78-4.77 4 4 0 0 1 0-6.76z"></path>
              <polyline points="9 12 11 14 15 10"></polyline>
            </svg>
          </div>
          <div class="feature-text">
            <h4 class="feature-title">Authentic Products</h4>
            <p class="feature-desc">100% genuine brands</p>
          </div>
        </div>

        <div class="feature-divider"></div>

        <!-- Feature 5: Great Customer Service -->
        <div class="feature-item">
          <div class="feature-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <path d="M3 18v-6a9 9 0 0 1 18 0v6"></path>
              <path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"></path>
            </svg>
          </div>
          <div class="feature-text">
            <h4 class="feature-title">Great Customer Service</h4>
            <p class="feature-desc">Support when you need it</p>
          </div>
        </div>

      </div>

      <!-- Center Divider Line with Dark Pill Indicator -->
      <div class="features-trust-divider">
        <span class="divider-notch"></span>
      </div>

      <!-- Bottom Area: Trust CTA Banner -->
      <div class="features-trust-banner">
        <h3 class="trust-banner-title">Your Trusted Vape Store for Premium Brands & Best Deals</h3>
        <p class="trust-banner-desc">Shop top vape brands, authentic products, and unbeatable prices — all in one place at Infinity Vape Shop.</p>
        <a href="<?= url('shop') ?>" class="trust-banner-btn">Shop Now &rarr;</a>
      </div>

    </div>
  </div>
</section>

<!-- ==========================================
     SHOP BY BRAND SECTION
     ========================================== -->
<section class="shop-by-brand-section">
  <div class="container">
    <div class="brand-showcase-card">
      
      <!-- Section Header -->
      <div class="section-header">
        <h2 class="section-title">Shop by Brand</h2>
      </div>

      <?php
      $brands = $brands ?? [];
      $brandRows = [[], [], []];
      foreach ($brands as $brandIndex => $brandRowItem) {
        $brandRows[$brandIndex % 3][] = $brandRowItem;
      }
      ?>
      <?php if (!empty($brands)): ?>
      <div class="brand-marquee-list">
        <?php foreach ($brandRows as $rowIndex => $rowBrands): ?>
          <?php
          if (empty($rowBrands)) {
            continue;
          }
          $loopBrands = $rowBrands;
          while (count($loopBrands) < 8) {
            $loopBrands = array_merge($loopBrands, $rowBrands);
          }
          $marqueeDuration = max(100, count($loopBrands) * 8);
          ?>
          <div class="brand-marquee<?= $rowIndex === 1 ? ' is-reverse' : '' ?>">
            <div class="brand-marquee-track" style="animation-duration: <?= $marqueeDuration ?>s;">
              <?php for ($copy = 0; $copy < 2; $copy++): ?>
                <div class="brand-marquee-group"<?= $copy === 1 ? ' aria-hidden="true"' : '' ?>>
                  <?php foreach ($loopBrands as $b): ?>
                    <?php
                    $bSlug = $b['slug'] ?? '';
                    $bName = $b['name'] ?? '';
                    $bDesc = $b['description'] ?? 'Official Verified Vendor';
                    $bLogo = !empty($b['logo_url']) ? $b['logo_url'] : 'assets/images/no-image.svg';
                    if (!preg_match('~^(https?://|//|#)~i', $bLogo)) {
                      $bLogo = url($bLogo);
                    }
                    ?>
                    <a href="<?= \App\Models\Brand::getUrl($b) ?>" class="brand-item-card"<?= $copy === 1 ? ' tabindex="-1"' : '' ?>>
                      <div class="brand-logo-wrap">
                        <img src="<?= htmlspecialchars($bLogo) ?>" alt="<?= htmlspecialchars(image_alt_from_path($bLogo, $bName)) ?>" class="brand-logo-img" onerror="this.onerror=null;this.src='<?= url('assets/images/no-image.svg') ?>';">
                      </div>
                      <div class="brand-item-info">
                        <h3 class="brand-item-name"><?= htmlspecialchars($bName) ?></h3>
                        <p class="brand-item-desc"><?= htmlspecialchars($bDesc) ?></p>
                      </div>
                    </a>
                  <?php endforeach; ?>
                </div>
              <?php endfor; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

    </div>
  </div>
</section>

<!-- ==========================================
     SHOP VAPE JUICES (SLIDER - 6 CARDS PER ROW)
     ========================================== -->
<section class="products-showcase-section vape-juices-section">
  <div class="container">
    
    <!-- Section Header with Title & Navigation Controls -->
    <div class="products-section-header home-centered-header">
      <div class="products-header-left">
        <h2 class="products-section-title">E-Liquids</h2>
      </div>
      <div class="products-header-right">
        <a href="<?= url('e-liquids') ?>" class="view-all-link">
          View All
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="9 18 15 12 9 6"></polyline>
          </svg>
        </a>
        <div class="slider-nav-arrows">
          <button type="button" class="slider-arrow-btn prev-btn" aria-label="Previous">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <polyline points="15 18 9 12 15 6"></polyline>
            </svg>
          </button>
          <button type="button" class="slider-arrow-btn next-btn" aria-label="Next">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <polyline points="9 18 15 12 9 6"></polyline>
            </svg>
          </button>
        </div>
      </div>
    </div>

    <!-- Wrapper: Fixed Promo Card + Sliding Products Track -->
    <div class="showcase-slider-wrapper">
      
      <!-- Fixed Promo Banner Card (Stays in its place while products slide) -->
      <div class="showcase-promo-card salt-nic-promo-card">
        <div class="promo-card-content">
          <h3 class="promo-card-title">Top Selling Salt Nicotine</h3>
          <p class="promo-card-desc">Smooth nicotine salt e-liquids for pod systems and low-wattage devices.</p>
        </div>
        <a href="<?= url('collection/nicotine-salt') ?>" class="promo-card-btn">
          Shop Salt Nic E-Liquid
          <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
            <line x1="5" y1="12" x2="19" y2="12"></line>
            <polyline points="12 5 19 12 12 19"></polyline>
          </svg>
        </a>
      </div>

      <!-- Products Carousel Track (Slider) -->
      <div class="products-grid">
        <?php $vapeJuices = $vapeJuices ?? []; ?>
        <?php if (!empty($vapeJuices)): ?>
          <?php foreach ($vapeJuices as $prod): ?>
            <?php
            $pId = $prod['id'];
            $pSlug = !empty($prod['slug']) ? $prod['slug'] : $pId;
            $pTitle = $prod['title'] ?? $prod['name'] ?? '';
            $pPrice = (float) ($prod['base_price'] ?? 0);
            $pCompare = !empty($prod['compare_price']) ? (float) $prod['compare_price'] : 0;
            $pImg = !empty($prod['featured_image']) && $prod['featured_image'] !== 'assets/images/vape-image.webp' ? $prod['featured_image'] : 'assets/images/no-image.svg';
            if (!preg_match('~^(https?://|//|#)~i', $pImg)) {
              $pImg = url($pImg);
            }
            $brandName = !empty($prod['brand']) ? $prod['brand'] : (!empty($prod['brand_name']) ? $prod['brand_name'] : '');
            $cardRevCount = isset($prod['reviews_count']) ? (int) $prod['reviews_count'] : 0;
            $cardRating = !empty($prod['rating_avg']) ? (int) round($prod['rating_avg']) : ($cardRevCount > 0 ? 5 : 0);
            $cardStars = ($cardRevCount > 0)
              ? (str_repeat('★', $cardRating) . str_repeat('☆', max(0, 5 - $cardRating)))
              : '☆☆☆☆☆';
            ?>
            <div class="product-card" data-breadcrumb-cid="<?= (int) ($prod['collection_id'] ?? 0) ?>">
              <div class="product-card-media">
                <?php
                if ($pCompare > $pPrice):
                  $pDiscPct = round((($pCompare - $pPrice) / $pCompare) * 100);
                  ?>
                  <div class="product-badges">
                    <span class="badge badge-discount">-<?= $pDiscPct ?>%</span>
                  </div>
                <?php endif; ?>
                <a href="<?= url('product/' . urlencode($pSlug)) ?>" class="product-img-wrap">
                  <img src="<?= htmlspecialchars($pImg) ?>" alt="<?= htmlspecialchars(image_alt_from_path($pImg, $pTitle)) ?>" class="product-img juice-product-img" onerror="this.onerror=null;this.src='<?= url('assets/images/no-image.svg') ?>';">
                </a>
                <div class="product-action-wrap">
                  <button type="button" class="btn-add-to-cart" data-id="<?= $pId ?>" data-title="<?= htmlspecialchars($pTitle) ?>" data-price="<?= number_format($pPrice, 2, '.', '') ?>" data-image="<?= htmlspecialchars($pImg) ?>">ADD TO CART</button>
                </div>
              </div>
              <div class="product-card-info">
                <?php if (!empty($brandName)): ?>
                  <div class="card-brand-tag"><?= htmlspecialchars($brandName) ?></div>
                <?php endif; ?>
                <h3 class="product-title">
                  <a href="<?= url('product/' . urlencode($pSlug)) ?>"><?= htmlspecialchars($pTitle) ?></a>
                </h3>
                <div class="card-rating-row">
                  <span class="card-stars" style="<?= ($cardRevCount === 0) ? 'color: #cbd5e1;' : '' ?>"><?= $cardStars ?></span>
                  <span class="card-reviews-count">(<?= $cardRevCount > 0 ? $cardRevCount : 'no reviews' ?>)</span>
                </div>
                <div class="product-price-row">
                  <span class="current-price">$<?= number_format($pPrice, 2) ?></span>
                  <?php if ($pCompare > $pPrice): ?>
                    <span class="old-price">$<?= number_format($pCompare, 2) ?></span>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div> <!-- end .showcase-slider-wrapper -->
  </div>
</section>

<!-- ==========================================
     SHOP DISPOSABLE VAPES SECTION (SLIDER - 6 CARDS PER ROW)
     ========================================== -->
<section class="products-showcase-section disposables-showcase-section">
  <div class="container">
    
    <!-- Section Header with Title & Navigation Controls -->
    <div class="products-section-header home-centered-header">
      <div class="products-header-left">
        <h2 class="products-section-title">Disposable Vapes</h2>
      </div>
      <div class="products-header-right">
        <a href="<?= url('disposable-vapes') ?>" class="view-all-link">
          View All
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="9 18 15 12 9 6"></polyline>
          </svg>
        </a>
        <div class="slider-nav-arrows">
          <button type="button" class="slider-arrow-btn prev-btn" aria-label="Previous">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <polyline points="15 18 9 12 15 6"></polyline>
            </svg>
          </button>
          <button type="button" class="slider-arrow-btn next-btn" aria-label="Next">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <polyline points="9 18 15 12 9 6"></polyline>
            </svg>
          </button>
        </div>
      </div>
    </div>

    <!-- Wrapper: Fixed Promo Card + Sliding Products Track -->
    <div class="showcase-slider-wrapper">
      
      <!-- Fixed Promo Banner Card (Stays in its place while products slide) -->
      <div class="showcase-promo-card disposables-promo-card">
        <div class="promo-card-content">
          <h3 class="promo-card-title">Top Selling Disposables</h3>
          <p class="promo-card-desc">Long-lasting puffs, rich flavor, and the biggest names in disposables.</p>
        </div>
        <a href="<?= url('disposable-vapes') ?>" class="promo-card-btn">
          Shop Disposable Vapes
          <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
            <line x1="5" y1="12" x2="19" y2="12"></line>
            <polyline points="12 5 19 12 12 19"></polyline>
          </svg>
        </a>
      </div>

      <!-- Products Carousel Track (Slider) -->
      <div class="products-grid">
      <?php $disposableVapes = $disposableVapes ?? []; ?>
      <?php if (!empty($disposableVapes)): ?>
        <?php foreach ($disposableVapes as $prod): ?>
          <?php
          $pId = $prod['id'];
          $pSlug = !empty($prod['slug']) ? $prod['slug'] : $pId;
          $pTitle = $prod['title'] ?? $prod['name'] ?? '';
          $pPrice = (float) ($prod['base_price'] ?? 0);
          $pCompare = !empty($prod['compare_price']) ? (float) $prod['compare_price'] : 0;
          $pImg = !empty($prod['featured_image']) && $prod['featured_image'] !== 'assets/images/vape-image.webp' ? $prod['featured_image'] : 'assets/images/no-image.svg';
          if (!preg_match('~^(https?://|//|#)~i', $pImg)) {
            $pImg = url($pImg);
          }
          $brandName = !empty($prod['brand']) ? $prod['brand'] : (!empty($prod['brand_name']) ? $prod['brand_name'] : '');
          $cardRevCount = isset($prod['reviews_count']) ? (int) $prod['reviews_count'] : 0;
          $cardRating = !empty($prod['rating_avg']) ? (int) round($prod['rating_avg']) : ($cardRevCount > 0 ? 5 : 0);
          $cardStars = ($cardRevCount > 0)
            ? (str_repeat('★', $cardRating) . str_repeat('☆', max(0, 5 - $cardRating)))
            : '☆☆☆☆☆';
          $isUsa = (!empty($prod['tags']) && stripos($prod['tags'], 'USA') !== false);
          ?>
          <div class="product-card" data-breadcrumb-cid="<?= (int) ($prod['collection_id'] ?? 0) ?>">
            <div class="product-card-media">
              <?php
              if ($pCompare > $pPrice):
                $pDiscPct = round((($pCompare - $pPrice) / $pCompare) * 100);
                ?>
                <div class="product-badges">
                  <span class="badge badge-discount">-<?= $pDiscPct ?>%</span>
                </div>
              <?php elseif ($isUsa): ?>
                <div class="product-badges">
                  <span class="badge badge-usa">
                    <svg viewBox="0 0 16 12" width="12" height="9" style="border-radius:1px;"><rect width="16" height="12" fill="#b22234"/><rect y="1.85" width="16" height="1.85" fill="#fff"/><rect y="5.54" width="16" height="1.85" fill="#fff"/><rect y="9.23" width="16" height="1.85" fill="#fff"/><rect width="6.4" height="6.46" fill="#3c3b6e"/></svg>
                    USA
                  </span>
                </div>
              <?php endif; ?>
              <a href="<?= url('product/' . urlencode($pSlug)) ?>" class="product-img-wrap">
                <img src="<?= htmlspecialchars($pImg) ?>" alt="<?= htmlspecialchars(image_alt_from_path($pImg, $pTitle)) ?>" class="product-img" onerror="this.onerror=null;this.src='<?= url('assets/images/no-image.svg') ?>';">
              </a>
              <div class="product-action-wrap">
                <button type="button" class="btn-add-to-cart" data-id="<?= $pId ?>" data-title="<?= htmlspecialchars($pTitle) ?>" data-price="<?= number_format($pPrice, 2, '.', '') ?>" data-image="<?= htmlspecialchars($pImg) ?>">ADD TO CART</button>
              </div>
            </div>
            <div class="product-card-info">
              <?php if (!empty($brandName)): ?>
                <div class="card-brand-tag"><?= htmlspecialchars($brandName) ?></div>
              <?php endif; ?>
              <h3 class="product-title">
                <a href="<?= url('product/' . urlencode($pSlug)) ?>"><?= htmlspecialchars($pTitle) ?></a>
              </h3>
              <div class="card-rating-row">
                <span class="card-stars" style="<?= ($cardRevCount === 0) ? 'color: #cbd5e1;' : '' ?>"><?= $cardStars ?></span>
                <span class="card-reviews-count">(<?= $cardRevCount > 0 ? $cardRevCount : 'no reviews' ?>)</span>
              </div>
              <div class="product-price-row">
                <span class="current-price">$<?= number_format($pPrice, 2) ?></span>
                <?php if ($pCompare > $pPrice): ?>
                  <span class="old-price">$<?= number_format($pCompare, 2) ?></span>
                <?php endif; ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
    </div> <!-- end .showcase-slider-wrapper -->
  </div>
</section>


<!-- ==========================================
     SHOP NICOTINE POUCHES (SLIDER - 6 CARDS PER ROW)
     ========================================== -->
<section class="products-showcase-section pouches-section">
  <div class="container">
    
    <!-- Section Header with Title & Navigation Controls -->
    <div class="products-section-header home-centered-header">
      <div class="products-header-left">
        <h2 class="products-section-title">Nicotine Pouches</h2>
      </div>
      <div class="products-header-right">
        <a href="<?= url('nicotine-pouches') ?>" class="view-all-link">
          View All
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="9 18 15 12 9 6"></polyline>
          </svg>
        </a>
        <div class="slider-nav-arrows">
          <button type="button" class="slider-arrow-btn prev-btn" aria-label="Previous">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <polyline points="15 18 9 12 15 6"></polyline>
            </svg>
          </button>
          <button type="button" class="slider-arrow-btn next-btn" aria-label="Next">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <polyline points="9 18 15 12 9 6"></polyline>
            </svg>
          </button>
        </div>
      </div>
    </div>

    <!-- Wrapper: Fixed Promo Card + Sliding Products Track -->
    <div class="showcase-slider-wrapper">
      
      <!-- Fixed Promo Banner Card (Stays in its place while products slide) -->
      <div class="showcase-promo-card pouches-promo-card">
        <div class="promo-card-content">
          <h3 class="promo-card-title">Top Selling Nicotine Pouches</h3>
          <p class="promo-card-desc">Smoke-free, spit-free nicotine satisfaction in a variety of strengths & flavors.</p>
        </div>
        <a href="<?= url('nicotine-pouches') ?>" class="promo-card-btn">
          Shop Nicotine Pouches
          <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
            <line x1="5" y1="12" x2="19" y2="12"></line>
            <polyline points="12 5 19 12 12 19"></polyline>
          </svg>
        </a>
      </div>

      <!-- Products Carousel Track (Slider) -->
      <div class="products-grid">
      <?php $nicotinePouches = $nicotinePouches ?? []; ?>
      <?php if (!empty($nicotinePouches)): ?>
        <?php foreach ($nicotinePouches as $prod): ?>
          <?php
          $pId = $prod['id'];
          $pSlug = !empty($prod['slug']) ? $prod['slug'] : $pId;
          $pTitle = $prod['title'] ?? $prod['name'] ?? '';
          $pPrice = (float) ($prod['base_price'] ?? 0);
          $pCompare = !empty($prod['compare_price']) ? (float) $prod['compare_price'] : 0;
          $pImg = !empty($prod['featured_image']) && $prod['featured_image'] !== 'assets/images/vape-image.webp' ? $prod['featured_image'] : 'assets/images/no-image.svg';
          if (!preg_match('~^(https?://|//|#)~i', $pImg)) {
            $pImg = url($pImg);
          }
          $brandName = !empty($prod['brand']) ? $prod['brand'] : (!empty($prod['brand_name']) ? $prod['brand_name'] : '');
          $cardRevCount = isset($prod['reviews_count']) ? (int) $prod['reviews_count'] : 0;
          $cardRating = !empty($prod['rating_avg']) ? (int) round($prod['rating_avg']) : ($cardRevCount > 0 ? 5 : 0);
          $cardStars = ($cardRevCount > 0)
            ? (str_repeat('★', $cardRating) . str_repeat('☆', max(0, 5 - $cardRating)))
            : '☆☆☆☆☆';
          ?>
          <div class="product-card" data-breadcrumb-cid="<?= (int) ($prod['collection_id'] ?? 0) ?>">
            <div class="product-card-media">
              <?php
              if ($pCompare > $pPrice):
                $pDiscPct = round((($pCompare - $pPrice) / $pCompare) * 100);
                ?>
                <div class="product-badges">
                  <span class="badge badge-discount">-<?= $pDiscPct ?>%</span>
                </div>
              <?php endif; ?>
              <a href="<?= url('product/' . urlencode($pSlug)) ?>" class="product-img-wrap">
                <img src="<?= htmlspecialchars($pImg) ?>" alt="<?= htmlspecialchars(image_alt_from_path($pImg, $pTitle)) ?>" class="product-img pouch-product-img" onerror="this.onerror=null;this.src='<?= url('assets/images/no-image.svg') ?>';">
              </a>
              <div class="product-action-wrap">
                <button type="button" class="btn-add-to-cart" data-id="<?= $pId ?>" data-title="<?= htmlspecialchars($pTitle) ?>" data-price="<?= number_format($pPrice, 2, '.', '') ?>" data-image="<?= htmlspecialchars($pImg) ?>">ADD TO CART</button>
              </div>
            </div>
            <div class="product-card-info">
              <?php if (!empty($brandName)): ?>
                <div class="card-brand-tag"><?= htmlspecialchars($brandName) ?></div>
              <?php endif; ?>
              <h3 class="product-title">
                <a href="<?= url('product/' . urlencode($pSlug)) ?>"><?= htmlspecialchars($pTitle) ?></a>
              </h3>
              <div class="card-rating-row">
                <span class="card-stars" style="<?= ($cardRevCount === 0) ? 'color: #cbd5e1;' : '' ?>"><?= $cardStars ?></span>
                <span class="card-reviews-count">(<?= $cardRevCount > 0 ? $cardRevCount : 'no reviews' ?>)</span>
              </div>
              <div class="product-price-row">
                <span class="current-price">$<?= number_format($pPrice, 2) ?></span>
                <?php if ($pCompare > $pPrice): ?>
                  <span class="old-price">$<?= number_format($pCompare, 2) ?></span>
                <?php endif; ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
    </div> <!-- end .showcase-slider-wrapper -->
  </div>
</section>

<!-- ==========================================
     SEO TRUSTED VAPE STORE CONTENT SECTION
     ========================================== -->
<!--<?php if (!isset($seoContent['is_active']) || !empty($seoContent['is_active'])): ?>-->
<!--<section class="store-seo-content-section">-->
<!--  <div class="container">-->
<!--    <div class="seo-content-wrapper">-->
<!--      <?php if (!empty($seoContent['title'])): ?>-->
<!--      <h2 class="seo-content-title"><?= htmlspecialchars($seoContent['title']) ?></h2>-->
<!--      <?php endif; ?>-->

<!--      <div class="seo-content-body">-->
<!--        <?= $seoContent['content'] ?? '' ?>-->
<!--      </div>-->
<!--    </div>-->
<!--  </div>-->
<!--</section>-->
<!--<?php endif; ?>-->

<!-- ==========================================
     TOP SELLING BRANDS SECTION
     ========================================== -->
<section class="top-selling-brands-section">
  <div class="container">
    <div class="top-brands-header">
      <h2 class="top-brands-title">Top Selling Brands</h2>
    </div>
    <div class="top-brands-grid">
      <?php
      $topSellingBrands = [
        [
          'name' => 'Adjust',
          'slug' => 'adjust-vape',
          'logo' => 'assets/images/brands/adjust.png',
        ],
        [
          'name' => 'Bad Drip',
          'slug' => 'bad-drip',
          'logo' => 'assets/images/brands/bad-drip.png',
        ],
        [
          'name' => 'Freemax',
          'slug' => 'freemax',
          'logo' => 'assets/images/brands/freemax.png',
        ],
        [
          'name' => 'Flum',
          'slug' => 'flum-vapes',
          'logo' => 'assets/images/brands/flum-top.png',
        ],
        [
          'name' => 'Pod Juice',
          'slug' => 'pod-juice',
          'logo' => 'assets/images/brands/pod-juice-top.png',
        ],
      ];
      ?>
      <?php foreach ($topSellingBrands as $tb): ?>
        <?php
        $tbUrl = \App\Models\Brand::getUrl($tb['slug']);
        $tbLogo = url($tb['logo']);
        ?>
        <a href="<?= htmlspecialchars($tbUrl) ?>" class="top-brand-card" title="<?= htmlspecialchars($tb['name']) ?>">
          <div class="top-brand-logo-wrap">
            <img src="<?= htmlspecialchars($tbLogo) ?>" alt="<?= htmlspecialchars($tb['name']) ?>" class="top-brand-logo" onerror="this.onerror=null;this.src='<?= url('assets/images/no-image.svg') ?>';">
          </div>
          <span class="top-brand-name"><?= htmlspecialchars($tb['name']) ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ==========================================
     CUSTOMER REVIEWS / TRUST SECTION
     ========================================== -->
<?php
$topMiniReviews = [
  ['name' => 'Daniel Wilson', 'time' => '3 days ago', 'text' => 'Fast and Reliable Service'],
  ['name' => 'Emily Carter', 'time' => '5 days ago', 'text' => 'Great Shopping Experience'],
  ['name' => 'James Mitchell', 'time' => '5 days ago', 'text' => 'Excellent Customer Support'],
  ['name' => 'Olivia Bennett', 'time' => '6 days ago', 'text' => 'Smooth Ordering Process'],
];
$featuredReviews = [
  [
    'title' => 'Good Overall Experience',
    'body' => 'Everything went smoothly with my order. Communication was clear.',
    'name' => 'Ryan Thompson',
    'time' => '4 days ago',
  ],
  [
    'title' => 'Quick Delivery',
    'body' => 'My package arrived within the expected timeframe and was properly packed.',
    'name' => 'Sophia Anderson',
    'time' => '1 week ago',
  ],
];
$starSvg = '<svg class="review-star-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 1.75l3.09 6.26 6.91 1-5 4.87 1.18 6.88L12 17.52l-6.18 3.24 1.18-6.88-5-4.87 6.91-1L12 1.75z"/></svg>';
?>
<section class="home-reviews-section display-none" id="customer-reviews">
  <div class="container">
    <div class="home-reviews-inner">

      <!-- Top Row: 4 Compact Verified Review Cards -->
      <div class="reviews-top-grid">
        <?php foreach ($topMiniReviews as $rev): ?>
          <article class="review-mini-card">
            <div class="review-mini-head">
              <div class="review-stars-row" aria-label="5 out of 5 stars">
                <?= str_repeat($starSvg, 5) ?>
              </div>
              <span class="review-verified-label">Verified</span>
            </div>
            <h3 class="review-mini-author"><?= htmlspecialchars($rev['name']) ?></h3>
            <span class="review-mini-time"><?= htmlspecialchars($rev['time']) ?></span>
            <p class="review-mini-text"><?= htmlspecialchars($rev['text']) ?></p>
          </article>
        <?php endforeach; ?>
      </div>

      <!-- Center Note -->
      <p class="reviews-filter-note">Showing our 4 &amp; 5 star reviews</p>

      <!-- Bottom Row: 1 Summary Rating Card + 2 Featured Review Cards -->
      <div class="reviews-bottom-grid">

        <!-- Summary Rating Card -->
        <div class="review-summary-card">
          <div class="review-summary-inner">
            <h2 class="review-summary-heading">Excellent</h2>
            <div class="review-rating-boxes" aria-label="5 out of 5 rating">
              <?php for ($i = 0; $i < 5; $i++): ?>
                <span class="review-rating-box">
                  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 1.75l3.09 6.26 6.91 1-5 4.87 1.18 6.88L12 17.52l-6.18 3.24 1.18-6.88-5-4.87 6.91-1L12 1.75z"/></svg>
                </span>
              <?php endfor; ?>
            </div>
            <p class="review-summary-count">Based on <strong>8,554 reviews</strong></p>
            <div class="review-trust-brand">
              <span class="review-brand-mark">INFINITY</span>
              <span class="review-brand-divider" aria-hidden="true"></span>
              <span class="review-brand-platform">Trustpilot</span>
            </div>
            <a href="#customer-reviews" class="review-summary-link">
              See all reviews on Trustpilot
              <span class="review-link-arrow" aria-hidden="true">&rarr;</span>
            </a>
          </div>
        </div>

        <!-- 2 Featured Detailed Review Cards -->
        <?php foreach ($featuredReviews as $fRev): ?>
          <article class="review-featured-card">
            <div class="review-featured-body">
              <div class="review-stars-row review-stars-lg" aria-label="5 out of 5 stars">
                <?= str_repeat($starSvg, 5) ?>
              </div>
              <h3 class="review-featured-title"><?= htmlspecialchars($fRev['title']) ?></h3>
              <p class="review-featured-text"><?= htmlspecialchars($fRev['body']) ?></p>
            </div>
            <div class="review-featured-footer">
              <span class="review-featured-author"><?= htmlspecialchars($fRev['name']) ?></span>
              <span class="review-featured-time"><?= htmlspecialchars($fRev['time']) ?></span>
            </div>
          </article>
        <?php endforeach; ?>

      </div>

    </div>
  </div>
</section>

<!-- ==========================================
     REWARDS PROGRAM & FREE SHIPPING CARDS
     ========================================== -->
<?php
$rewardsCards = [
  [
    'title_prefix' => 'Join The ',
    'title_accent' => 'Infinity',
    'title_suffix' => ' Rewards Program',
    'desc' => 'Join for free and earn up to 8% cash back on every order with exclusive discounts and birthday rewards.',
    'btn_label' => 'JOIN NOW',
    'icon' => 'gift',
  ],
  [
    'title_prefix' => 'Redeem Points for ',
    'title_accent' => 'Free Shipping',
    'title_suffix' => '',
    'desc' => 'Use 1,000 Infinity Rewards points to get free shipping and waive the Adult Signature fee on your next order.',
    'btn_label' => 'REDEEM POINTS',
    'icon' => 'truck',
  ],
];
?>
<section class="rewards-promo-section">
  <div class="container">
    <div class="rewards-promo-grid">
      <?php foreach ($rewardsCards as $rCard): ?>
      <div class="rewards-promo-card">
        <div class="rewards-card-icon-wrap" aria-hidden="true">
          <?php if ($rCard['icon'] === 'gift'): ?>
            <svg class="rewards-card-svg" viewBox="0 0 64 64" fill="none">
              <rect x="13" y="29" width="32" height="23" rx="2.5" stroke="#0b2546" stroke-width="2.6"/>
              <rect x="10" y="21" width="38" height="8" rx="2" stroke="#0b2546" stroke-width="2.6"/>
              <line x1="29" y1="21" x2="29" y2="52" stroke="#0b2546" stroke-width="2.6"/>
              <path d="M29 21C29 21 22 12 18 15C14.5 17.5 21 21 29 21Z" stroke="#0b2546" stroke-width="2.5" stroke-linejoin="round"/>
              <path d="M29 21C29 21 36 12 40 15C43.5 17.5 37 21 29 21Z" stroke="#0b2546" stroke-width="2.5" stroke-linejoin="round"/>
              <line x1="49" y1="15" x2="54" y2="9" stroke="#077cfc" stroke-width="2.6" stroke-linecap="round"/>
              <line x1="51" y1="21" x2="57" y2="19" stroke="#077cfc" stroke-width="2.6" stroke-linecap="round"/>
              <line x1="44" y1="12" x2="45" y2="6" stroke="#077cfc" stroke-width="2.6" stroke-linecap="round"/>
            </svg>
          <?php else: ?>
            <svg class="rewards-card-svg" viewBox="0 0 64 64" fill="none">
              <path d="M21 20H40V42H21V20Z" stroke="#0b2546" stroke-width="2.6" stroke-linejoin="round"/>
              <path d="M40 26H49.5L55 32.5V42H40V26Z" stroke="#0b2546" stroke-width="2.6" stroke-linejoin="round"/>
              <path d="M44 29.5H49L52.5 33.5H44V29.5Z" stroke="#0b2546" stroke-width="2" stroke-linejoin="round"/>
              <circle cx="28" cy="43.5" r="4.2" fill="#ffffff" stroke="#0b2546" stroke-width="2.6"/>
              <circle cx="47.5" cy="43.5" r="4.2" fill="#ffffff" stroke="#0b2546" stroke-width="2.6"/>
              <line x1="7" y1="26" x2="16" y2="26" stroke="#077cfc" stroke-width="2.6" stroke-linecap="round"/>
              <line x1="5" y1="32" x2="16" y2="32" stroke="#077cfc" stroke-width="2.6" stroke-linecap="round"/>
              <line x1="9" y1="38" x2="16" y2="38" stroke="#077cfc" stroke-width="2.6" stroke-linecap="round"/>
            </svg>
          <?php endif; ?>
        </div>
        <div class="rewards-card-body">
          <h3 class="rewards-card-title"><?= htmlspecialchars($rCard['title_prefix']) ?><span class="rewards-card-accent"><?= htmlspecialchars($rCard['title_accent']) ?></span><?= htmlspecialchars($rCard['title_suffix']) ?></h3>
          <p class="rewards-card-desc"><?= htmlspecialchars($rCard['desc']) ?></p>
          <a href="javascript:void(0);" class="rewards-card-btn">
            <span><?= htmlspecialchars($rCard['btn_label']) ?></span>
            <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <line x1="5" y1="12" x2="19" y2="12"></line>
              <polyline points="13 6 19 12 13 18"></polyline>
            </svg>
          </a>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>



<!-- ==========================================
     FROM OUR BLOG SECTION
     ========================================== -->
<section class="blog-showcase-section">
  <div class="container">
    
    <!-- Section Header with Title & Navigation Controls -->
    <div class="products-section-header home-centered-header">
      <div class="products-header-left">
        <h2 class="products-section-title">From Our Blog</h2>
      </div>
      <div class="products-header-right">
        <a href="<?= url('blog') ?>" class="view-all-link">
          View All
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="9 18 15 12 9 6"></polyline>
          </svg>
        </a>
      </div>
    </div>

    <!-- Blog Cards Grid (4 Columns) -->
    <div class="blog-cards-grid">
      <?php $latestBlogs = $latestBlogs ?? []; ?>
      <?php if (!empty($latestBlogs)): ?>
        <?php
        foreach ($latestBlogs as $blog):
          $blogSlug = !empty($blog['slug']) ? $blog['slug'] : $blog['id'];
          $blogUrl = url('blog-detail?slug=' . urlencode($blogSlug));
          $blogImg = !empty($blog['featured_image_url']) ? $blog['featured_image_url'] : 'assets/images/no-image.svg';
          if (!preg_match('~^(https?://|//|#)~i', $blogImg)) {
            $blogImg = url($blogImg);
          }
          $blogDate = blog_time_display($blog['published_at'] ?? '');
          $blogCat = !empty($blog['category_name']) ? $blog['category_name'] : 'Guide';
          ?>
          <article class="blog-card">
            <a href="<?= htmlspecialchars($blogUrl) ?>" class="blog-card-thumb-link">
              <div class="blog-card-media">
                <img src="<?= htmlspecialchars($blogImg) ?>" alt="<?= htmlspecialchars(image_alt_from_path($blogImg, $blog['title'])) ?>" class="blog-card-img" onerror="this.onerror=null;this.src='<?= url('assets/images/no-image.svg') ?>';">
              </div>
            </a>
            <div class="blog-card-content">
              <span class="blog-card-date"><?= htmlspecialchars($blogDate) ?></span>
              <h3 class="blog-card-title">
                <a href="<?= htmlspecialchars($blogUrl) ?>"><?= htmlspecialchars($blog['title']) ?></a>
              </h3>
              <p class="blog-card-excerpt"><?= htmlspecialchars(mb_strimwidth($blog['excerpt'] ?? '', 0, 125, '...')) ?></p>
            </div>
          </article>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

  </div>
</section>

<?php
include dirname(__DIR__) . '/includes/footer.php';
?>
