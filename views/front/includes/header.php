<?php
/**
 * INFINITY VAPE SHOP - GLOBAL HEADER
 * Included on all pages. Supports dynamic $page_title, $page_css, and $active_page.
 */
if (!isset($page_title)) {
    $page_title = 'Infinity Vape Shop | Online Vape Store | Premium Vapes, E-Liquids & Disposables';
}

// Fallback logic for $meta_description so it is NEVER missing anywhere across the website
if (empty($meta_description)) {
    if (!empty($meta_desc)) {
        $meta_description = $meta_desc;
    } elseif (!empty($collection['seo_description'])) {
        $meta_description = $collection['seo_description'];
    } elseif (!empty($collection['meta_desc'])) {
        $meta_description = $collection['meta_desc'];
    } elseif (!empty($collection['short_description'])) {
        $meta_description = $collection['short_description'];
    } elseif (!empty($product['seo_description'])) {
        $meta_description = $product['seo_description'];
    } elseif (!empty($product['short_desc'])) {
        $meta_description = $product['short_desc'];
    } elseif (!empty($product['long_desc'])) {
        $meta_description = $product['long_desc'];
    } elseif (!empty($product['meta_desc'])) {
        $meta_description = $product['meta_desc'];
    } elseif (!empty($product['short_description'])) {
        $meta_description = $product['short_description'];
    } elseif (!empty($page_description)) {
        $meta_description = $page_description;
    } elseif (!isset($product)) {
        $meta_description = 'Shop authentic disposable vapes, premium e-liquids, nicotine pouches, and vaping accessories at Infinity Vape Shop. Fast shipping & best online prices.';
    } else {
        $meta_description = '';
    }
}
$meta_description = trim(preg_replace('/\s+/', ' ', strip_tags($meta_description)));

// Fetch dynamic Main Menu tree with Mega Menus and Promotional Banners
$mainMenuTree = [];
if (class_exists('\\App\\Models\\Menu')) {
    $mainMenuTree = \App\Models\Menu::getTreeByLocation('main_menu');
}

// Fetch dynamic Header Announcement & Warning Bars
$themeAnnouncements = \App\Models\ThemeSection::getAnnouncementBars();

// Helper to format storefront navigation links cleanly
$formatNavUrl = function($link) {
    if (empty($link) || $link === '#') return '#';
    if (preg_match('~^(https?://|//|#|mailto:|tel:)~i', $link)) {
        return $link;
    }
    // Normalize any legacy category?cat= or category?c= URLs to clean /collection/
    if (preg_match('#^/?category\?(?:cat|c)=([^&]+)(.*)$#i', $link, $m)) {
        $slug = $m[1];
        $rest = $m[2];
        if (!empty($rest) && strpos($rest, '&') === 0) {
            $rest = '?' . substr($rest, 1);
        }
        $link = 'collection/' . $slug . $rest;
    }
    // Normalize any legacy category?b= URLs to clean /brand/
    if (preg_match('#^/?category\?b=([^&]+)(.*)$#i', $link, $m)) {
        $slug = $m[1];
        $rest = $m[2];
        if (!empty($rest) && strpos($rest, '&') === 0) {
            $rest = '?' . substr($rest, 1);
        }
        $link = 'brand/' . $slug . $rest;
    }
    $clean = trim($link, '/');
    if ($clean === 'terms-and-condition' || $clean === 'page/terms-and-condition' || $clean === 'terms-of-service' || $clean === 'page/terms-of-service') {
        $clean = 'terms-and-conditions';
    }
    if ($clean === 'faq' || $clean === 'page/faq') {
        $clean = 'faqs';
    }

    // Convert any collection links (e.g. collection/{slug} or clean slug) to canonical hierarchical SEO URLs
    $cSlug = $clean;
    if (preg_match('#^collections?/(.+)$#i', $clean, $colMatch)) {
        $cSlug = $colMatch[1];
    }
    if ($cSlug === 'all' || $cSlug === 'shop') {
        return function_exists('url') ? url('collections') : 'collections';
    }
    if (class_exists('\\App\\Models\\Collection') && !in_array($clean, [
        'shipping-policy', 'refund-policy', 'fda-disclaimer', 
        'terms-and-conditions', 'privacy-policy', 'terms-of-service', 
        'age-verification', 'terms', 'privacy', 'shipping', 'returns',
        'faqs', 'faq', 'about-us', 'contact-us', 'track-order', 'blog', 'brands'
    ]) && !preg_match('#^(page|pages|admin|account|blog|tag|product|cart|checkout)/#i', $clean)) {
        $colObj = \App\Models\Collection::findBySlug($cSlug);
        if ($colObj) {
            return \App\Models\Collection::getUrl($colObj);
        }
    }
    $pageSlugs = [
        'shipping-policy', 'refund-policy', 'fda-disclaimer', 
        'terms-and-conditions', 'privacy-policy', 'terms-of-service', 
        'age-verification', 'terms', 'privacy', 'shipping', 'returns',
        'faqs', 'faq', 'about-us', 'contact-us', 'track-order'
    ];
    if (in_array($clean, $pageSlugs) || preg_match('#^pages?/#', $clean)) {
        $link = 'page/' . preg_replace('#^pages?/#', '', $clean);
    } else {
        $link = ltrim($link, '/');
    }
    return function_exists('url') ? url($link) : $link;
};

$renderDesktopNavItem = function ($item) use ($formatNavUrl) {
          $hasChildren = !empty($item['children']);
          $columns = $hasChildren ? array_values(array_filter($item['children'], fn($c) => $c['link_type'] === 'mega_menu_column')) : [];
          $promos = $hasChildren ? array_values(array_filter($item['children'], fn($c) => $c['link_type'] === 'promo_banner')) : [];
          $otherLinks = $hasChildren ? array_values(array_filter($item['children'], fn($c) => $c['link_type'] !== 'mega_menu_column' && $c['link_type'] !== 'promo_banner')) : [];
          $isMegaMenu = !empty($columns) || !empty($promos);
          $isDropdown = $hasChildren && !$isMegaMenu;
        ?>
          <?php if ($isMegaMenu): 
            $colCount = count($columns);
            $gridClass = 'megamenu-grid';
            if ($colCount === 2 && empty($promos)) {
              $gridClass = 'megamenu-grid megamenu-grid-2';
            } elseif ($colCount >= 4) {
              $gridClass = strtolower(trim($item['title'])) === 'brands' ? 'megamenu-grid megamenu-grid-brands' : 'megamenu-grid megamenu-grid-4';
            } elseif (strtolower(trim($item['title'])) === 'e-liquids') {
              $gridClass = 'megamenu-grid megamenu-grid-eliquid';
            }
          ?>
            <li class="nav-menu-item has-megamenu">
              <a href="<?= htmlspecialchars($formatNavUrl($item['link_value'] ?? '#')) ?>" class="nav-menu-link">
                <?= htmlspecialchars($item['title']) ?>
                <svg class="nav-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                  <polyline points="6 9 12 15 18 9"></polyline>
                </svg>
              </a>
              <div class="megamenu-panel">
                <div class="megamenu-inner">
                  <div class="<?= $gridClass ?>">
                    <?php foreach ($columns as $col): ?>
                      <div class="megamenu-col">
                        <h4 class="megamenu-title"><?= htmlspecialchars($col['title']) ?></h4>
                        <?php if (!empty($col['children'])): ?>
                          <ul class="megamenu-links">
                            <?php foreach ($col['children'] as $link): 
                              $isHl = (!empty($link['subtitle']) && stripos($link['subtitle'], 'highlight') !== false) || 
                                      (stripos($link['title'], 'shop all') !== false) || 
                                      (stripos($link['title'], 'view all') !== false);
                            ?>
                              <li>
                                <a href="<?= htmlspecialchars($formatNavUrl($link['link_value'] ?? '#')) ?>" class="<?= $isHl ? 'megamenu-highlight-link' : '' ?>">
                                  <?= htmlspecialchars($link['title']) ?>
                                </a>
                              </li>
                            <?php endforeach; ?>
                          </ul>
                        <?php endif; ?>
                      </div>
                    <?php endforeach; ?>

                    <?php foreach ($promos as $promo): ?>
                      <div class="megamenu-promo-col">
                        <a href="<?= htmlspecialchars($formatNavUrl($promo['link_value'] ?? '#')) ?>" class="megamenu-promo-link" style="position: relative; display: block; overflow: hidden; border-radius: var(--radius-md);">
                          <?php if (!empty($promo['image_url'])): ?>
                            <img src="<?= htmlspecialchars($formatNavUrl($promo['image_url'])) ?>" alt="<?= htmlspecialchars(image_alt_from_path($promo['image_url'], $promo['title'])) ?>" class="megamenu-promo-img">
                          <?php endif; ?>
                          <?php if (!empty($promo['subtitle'])): ?>
                            <div class="megamenu-promo-overlay" style="position: absolute; bottom: 0; left: 0; right: 0; padding: 14px 16px; background: linear-gradient(to top, rgba(15, 23, 42, 0.92) 0%, rgba(15, 23, 42, 0.55) 60%, transparent 100%); color: #fff;">
                              <span style="display: inline-block; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; background: #5c56e8; color: #fff; padding: 2px 7px; border-radius: 4px; margin-bottom: 4px;">Featured Offer</span>
                              <div style="font-weight: 700; font-size: 14px; color: #fff; line-height: 1.25;"><?= htmlspecialchars($promo['title']) ?></div>
                              <div style="font-size: 11.5px; color: #cbd5e1; margin-top: 3px; font-weight: 400;"><?= htmlspecialchars($promo['subtitle']) ?></div>
                            </div>
                          <?php endif; ?>
                        </a>
                      </div>
                    <?php endforeach; ?>
                  </div>
                </div>
              </div>
            </li>
          <?php elseif ($isDropdown): ?>
            <li class="nav-menu-item has-dropdown">
              <a href="<?= htmlspecialchars($formatNavUrl($item['link_value'] ?? '#')) ?>" class="nav-menu-link">
                <?= htmlspecialchars($item['title']) ?>
                <svg class="nav-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                  <polyline points="6 9 12 15 18 9"></polyline>
                </svg>
              </a>
              <ul class="nav-dropdown">
                <?php foreach ($otherLinks as $child): 
                  $isHl = (!empty($child['subtitle']) && stripos($child['subtitle'], 'highlight') !== false) || 
                          (stripos($child['title'], 'shop all') !== false);
                ?>
                  <li>
                    <a href="<?= htmlspecialchars($formatNavUrl($child['link_value'] ?? '#')) ?>" class="nav-dropdown-link <?= $isHl ? 'dropdown-highlight-link' : '' ?>">
                      <?= htmlspecialchars($child['title']) ?>
                    </a>
                  </li>
                <?php endforeach; ?>
              </ul>
            </li>
          <?php else: ?>
            <li class="nav-menu-item">
              <a href="<?= htmlspecialchars($formatNavUrl($item['link_value'] ?? '#')) ?>" class="nav-menu-link">
                <?= htmlspecialchars($item['title']) ?>
              </a>
            </li>
          <?php endif; ?>
    <?php
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title><?php echo htmlspecialchars($page_title); ?></title>
  <link rel="icon" type="image/jpeg" href="<?= function_exists('url') ? url('favicon.jpg') : 'favicon.jpg' ?>">
  <?php if (!empty($meta_description)): ?>
  <meta name="description" content="<?php echo htmlspecialchars($meta_description); ?>">
  <?php endif; ?>
  <?php if (!empty($canonical_url)): ?>
  <link rel="canonical" href="<?php echo htmlspecialchars($canonical_url); ?>">
  <?php endif; ?>

  <!-- Open Graph Meta Tags for Social & SEO Extensions -->
  <meta property="og:title" content="<?php echo htmlspecialchars($page_title); ?>">
  <?php if (!empty($meta_description)): ?>
  <meta property="og:description" content="<?php echo htmlspecialchars($meta_description); ?>">
  <?php endif; ?>
  <meta property="og:type" content="website">
  <?php if (!empty($canonical_url)): ?>
  <meta property="og:url" content="<?php echo htmlspecialchars($canonical_url); ?>">
  <?php endif; ?>
  <meta property="og:site_name" content="Infinity Vape Shop">
  <base href="<?php echo function_exists('base_url') ? rtrim(base_url(), '/') . '/' : ''; ?>">
  <meta name="csrf-token" content="<?php echo function_exists('csrf_token') ? e(csrf_token()) : ''; ?>">
  <script>
    window.APP_BASE_URL = "<?php echo function_exists('base_url') ? rtrim(base_url(), '/') : ''; ?>";
    window.APP_CSRF_TOKEN = "<?php echo function_exists('csrf_token') ? e(csrf_token()) : ''; ?>";
  </script>
  
  <?php if (!empty($page_schema)): ?>
  <?php echo $page_schema; ?>
  <?php endif; ?>
  
  <!-- Google Fonts (Montserrat) -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  
  <!-- Global Single CSS (All styles organized in style.css) -->
  <link rel="stylesheet" href="assets/css/style.css?v=<?= file_exists(dirname(dirname(dirname(__DIR__))) . '/public/assets/css/style.css') ? filemtime(dirname(dirname(dirname(__DIR__))) . '/public/assets/css/style.css') : '1.0.2' ?>">
</head>
<body>

  <!-- ==========================================
       TOP BAR 1: FDA NICOTINE WARNING
       ========================================== -->
  <?php if (!empty($themeAnnouncements['fda_warning_active']) && !empty($themeAnnouncements['fda_warning_text'])): ?>
  <div class="nicotine-warning-bar">
    <div class="container">
      <p class="nicotine-warning-text">
        <?= $themeAnnouncements['fda_warning_text'] ?>
      </p>
    </div>
  </div>
  <?php endif; ?>

  <!-- ==========================================
       TOP BAR 2: CHRISTMAS SALE COUNTDOWN (Replaces Free Shipping Promo temporarily)
       Set $showChristmasPromoBar = false to restore the normal promo bar.
       ========================================== -->
  <?php
  $showChristmasPromoBar = true;
  $christmasTargetTs = strtotime('2026-12-25 23:59:59');
  if ($showChristmasPromoBar && time() < $christmasTargetTs):
  ?>
  <div class="xmas-promo-bar" id="xmasPromoBar" data-target-ms="<?= $christmasTargetTs * 1000 ?>">
    <div class="container">
      <div class="xmas-promo-inner">
        <div class="xmas-promo-copy">
          <div class="xmas-headline-wrap">
            <svg class="xmas-santa-hat" viewBox="0 0 80 64" width="42" height="34" aria-hidden="true">
              <defs>
                <linearGradient id="xmasHatRed" x1="0%" y1="0%" x2="100%" y2="100%">
                  <stop offset="0%" stop-color="#ef4444"/>
                  <stop offset="55%" stop-color="#dc2626"/>
                  <stop offset="100%" stop-color="#991b1b"/>
                </linearGradient>
                <linearGradient id="xmasHatFur" x1="0%" y1="0%" x2="0%" y2="100%">
                  <stop offset="0%" stop-color="#ffffff"/>
                  <stop offset="100%" stop-color="#e2e8f0"/>
                </linearGradient>
              </defs>
              <!-- Hat body draping left -->
              <path d="M22 36 C24 16, 44 6, 62 12 C68 15, 70 22, 69 30 L28 38 C24 38, 22 37, 22 36 Z" fill="url(#xmasHatRed)" transform="matrix(-1 0 0 1 88 0)"/>
              <!-- Soft velvet fold highlight -->
              <path d="M28 32 C30 19, 44 11, 58 14 C46 14, 34 21, 31 32 Z" fill="#fca5a5" opacity="0.35" transform="matrix(-1 0 0 1 88 0)"/>
              <!-- Fluffy white pom-pom on bottom-left -->
              <circle cx="15" cy="34" r="6.5" fill="url(#xmasHatFur)"/>
              <circle cx="13.5" cy="32.5" r="2.5" fill="#ffffff" opacity="0.85"/>
              <!-- Fluffy white fur trim over C -->
              <path d="M26 34 C34 31, 52 30, 66 35 C70 37, 70 44, 65 45 C52 42, 35 42, 26 44 C22 44, 21 36, 26 34 Z" fill="url(#xmasHatFur)"/>
            </svg>
            <span class="xmas-headline-text">CHRISTMAS SALE LIVE IN</span>
          </div>
        </div>

        <div class="xmas-countdown-wrap" aria-label="Christmas sale countdown">
          <div class="xmas-unit-group">
            <div class="xmas-time-box" id="xmasDays">00</div>
            <span class="xmas-time-label">DAYS</span>
          </div>
          <span class="xmas-colon">:</span>
          <div class="xmas-unit-group">
            <div class="xmas-time-box" id="xmasHours">00</div>
            <span class="xmas-time-label">HRS</span>
          </div>
          <span class="xmas-colon">:</span>
          <div class="xmas-unit-group">
            <div class="xmas-time-box" id="xmasMins">00</div>
            <span class="xmas-time-label">MIN</span>
          </div>
          <span class="xmas-colon">:</span>
          <div class="xmas-unit-group">
            <div class="xmas-time-box" id="xmasSecs">00</div>
            <span class="xmas-time-label">SEC</span>
          </div>
        </div>
      </div>
    </div>
  </div>
  <script>
    (function () {
      var bar = document.getElementById('xmasPromoBar');
      if (!bar) return;
      var targetMs = parseInt(bar.getAttribute('data-target-ms'), 10) || 0;
      var dEl = document.getElementById('xmasDays');
      var hEl = document.getElementById('xmasHours');
      var mEl = document.getElementById('xmasMins');
      var sEl = document.getElementById('xmasSecs');
      function pad(n) { return String(Math.max(0, n)).padStart(2, '0'); }
      function tick() {
        var diff = targetMs - Date.now();
        if (diff <= 0) {
          dEl.textContent = hEl.textContent = mEl.textContent = sEl.textContent = '00';
          return;
        }
        var total = Math.floor(diff / 1000);
        dEl.textContent = pad(Math.floor(total / 86400));
        hEl.textContent = pad(Math.floor((total % 86400) / 3600));
        mEl.textContent = pad(Math.floor((total % 3600) / 60));
        sEl.textContent = pad(total % 60);
      }
      tick();
      setInterval(tick, 1000);
    })();
  </script>
  <?php elseif (!empty($themeAnnouncements['promo_bar_active']) && !empty($themeAnnouncements['promo_bar_text'])): ?>
  <div class="promo-announcement-bar">
    <div class="container">
      <?php if (!empty($themeAnnouncements['promo_bar_link'])): ?>
        <a href="<?= htmlspecialchars($themeAnnouncements['promo_bar_link']) ?>" class="promo-announcement-link" style="color: inherit; text-decoration: none;">
          <p class="promo-announcement-text"><?= htmlspecialchars($themeAnnouncements['promo_bar_text']) ?></p>
        </a>
      <?php else: ?>
        <p class="promo-announcement-text"><?= htmlspecialchars($themeAnnouncements['promo_bar_text']) ?></p>
      <?php endif; ?>
    </div>
  </div>
  <?php endif; ?>

  <!-- ==========================================
       MAIN HEADER (LOGO, SEARCH, USER ACTIONS)
       ========================================== -->
  <div class="site-header-shell" id="siteHeaderShell">
  <header class="site-header-main">
    <div class="container">
      <div class="header-main-inner">
        
        <!-- Mobile Menu Toggle Button -->
        <button class="mobile-nav-toggle" id="mobileNavToggle" aria-label="Open navigation menu">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="3" y1="12" x2="21" y2="12"></line>
            <line x1="3" y1="6" x2="21" y2="6"></line>
            <line x1="3" y1="18" x2="21" y2="18"></line>
          </svg>
        </button>

        <!-- Brand Logo -->
        <a href="<?= url() ?>" class="site-logo-link" aria-label="Homepage">
          <img src="infinityvapeshoplogo.jpg" alt="Infinity Vape Shop" class="site-logo-img">
        </a>

        <nav class="header-inline-nav" aria-label="Main Navigation">
          <ul class="nav-menu-list">
            <?php foreach ($mainMenuTree as $navItem) { $renderDesktopNavItem($navItem); } ?>
          </ul>
        </nav>

        <!-- Search Bar -->
        <div class="header-search-wrapper">
          <form class="header-search-form" id="headerSearchForm" action="<?= url('search') ?>" method="GET" data-suggest-url="<?= e(url('search/suggest')) ?>">
            <input 
              type="text" 
              name="q" 
              class="header-search-input" 
              id="headerSearchInput" 
              placeholder="Search products and categories..." 
              value="<?= e($_GET['q'] ?? '') ?>"
              autocomplete="off"
              role="combobox"
              aria-autocomplete="list"
              aria-expanded="false"
              aria-controls="headerSearchSuggest"
            >
            <button type="submit" class="header-search-btn" aria-label="Search">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
              </svg>
            </button>
          </form>
          <div class="header-search-suggest" id="headerSearchSuggest" hidden></div>
        </div>

        <!-- Right Side Icons (Account, Cart) -->
        <div class="header-user-actions">
          <!-- Account Icon -->
          <?php 
            $isCustLoggedIn = class_exists('\\App\\Core\\CustomerAuth') && \App\Core\CustomerAuth::check();
            $custUser = $isCustLoggedIn ? \App\Core\CustomerAuth::user() : null;
          ?>
          <a href="<?= url('my-account') ?>" class="header-action-btn <?= $isCustLoggedIn ? 'logged-in' : '' ?>" aria-label="My Account" title="<?= $isCustLoggedIn ? ('Account: ' . htmlspecialchars($custUser['name'] ?? 'Dashboard')) : 'My Account (Login / Register)' ?>" style="position: relative;">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
              <circle cx="12" cy="7" r="4"></circle>
            </svg>
            <?php if ($isCustLoggedIn): ?>
              <span class="user-active-dot" style="position: absolute; bottom: 2px; right: 2px; width: 9px; height: 9px; background-color: #10b981; border: 2px solid #ffffff; border-radius: 50%;" title="Logged in"></span>
            <?php endif; ?>
          </a>

          <!-- Cart Icon with Badge -->
          <a href="cart.php" class="header-action-btn" id="headerCartBtn" aria-label="Shopping Cart" title="Shopping Cart">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="9" cy="21" r="1"></circle>
              <circle cx="20" cy="21" r="1"></circle>
              <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
            </svg>
            <span class="header-cart-badge" style="display: none;" data-count="0"></span>
          </a>

          <!-- Search icon. On desktop it opens the bar between the logo and these icons. -->
          <button type="button" class="header-action-btn header-search-toggle" id="headerSearchToggle" aria-label="Open search" aria-expanded="false" aria-controls="headerSearchForm">
            <svg class="header-search-toggle-icon header-search-toggle-icon-search" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="11" cy="11" r="8"></circle>
              <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
            </svg>
            <svg class="header-search-toggle-icon header-search-toggle-icon-close" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <line x1="18" y1="6" x2="6" y2="18"></line>
              <line x1="6" y1="6" x2="18" y2="18"></line>
            </svg>
          </button>
        </div>

      </div>
    </div>
  </header>

  <!-- ==========================================
       CATEGORY NAVIGATION MENU
       ========================================== -->
  <nav class="site-nav-bar" aria-label="Main Navigation">
    <div class="container nav-container">
      <ul class="nav-menu-list">
        <?php foreach ($mainMenuTree as $navItem) { $renderDesktopNavItem($navItem); } ?>
      </ul>
    </div>
  </nav>
  </div>
  <div class="site-header-spacer" id="siteHeaderSpacer" aria-hidden="true"></div>

  <!-- ==========================================
       MOBILE NAVIGATION DRAWER & BACKDROP
       ========================================== -->
  <div class="mobile-nav-backdrop" id="mobileNavBackdrop"></div>
  <aside class="mobile-nav-drawer" id="mobileNavDrawer">
    <div class="mobile-drawer-header">
      <img src="infinityvapeshoplogo.jpg" alt="Logo" style="height: 55px;">
      <button class="mobile-drawer-close" id="mobileNavClose" aria-label="Close menu">
        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2">
          <line x1="18" y1="6" x2="6" y2="18"></line>
          <line x1="6" y1="6" x2="18" y2="18"></line>
        </svg>
      </button>
    </div>
    <div class="mobile-drawer-body">
      <ul class="mobile-drawer-list">
        <?php foreach ($mainMenuTree as $item): 
          $hasChildren = !empty($item['children']);
          $columns = $hasChildren ? array_values(array_filter($item['children'], fn($c) => $c['link_type'] === 'mega_menu_column')) : [];
          $promos = $hasChildren ? array_values(array_filter($item['children'], fn($c) => $c['link_type'] === 'promo_banner')) : [];
          $otherLinks = $hasChildren ? array_values(array_filter($item['children'], fn($c) => $c['link_type'] !== 'mega_menu_column' && $c['link_type'] !== 'promo_banner')) : [];
        ?>
          <?php if ($hasChildren): ?>
            <li class="mobile-nav-item has-dropdown">
              <button type="button" class="mobile-dropdown-btn" aria-expanded="false">
                <span><?= htmlspecialchars($item['title']) ?></span>
                <svg class="mobile-chevron-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                  <polyline points="6 9 12 15 18 9"></polyline>
                </svg>
              </button>
              <div class="mobile-submenu-collapse">
                <div class="mobile-submenu-inner">
                  <!-- Columns with Sub-links -->
                  <?php foreach ($columns as $col): ?>
                    <div class="mobile-subgroup">
                      <h4 class="mobile-subgroup-title"><?= htmlspecialchars($col['title']) ?></h4>
                      <?php if (!empty($col['children'])): ?>
                        <ul class="mobile-subgroup-list">
                          <?php foreach ($col['children'] as $sub): 
                            $isHl = (!empty($sub['subtitle']) && stripos($sub['subtitle'], 'highlight') !== false) || 
                                    (stripos($sub['title'], 'shop all') !== false) || 
                                    (stripos($sub['title'], 'view all') !== false);
                          ?>
                            <li>
                              <a href="<?= htmlspecialchars($formatNavUrl($sub['link_value'] ?? '#')) ?>" class="mobile-submenu-link <?= $isHl ? 'highlight' : '' ?>">
                                <?= htmlspecialchars($sub['title']) ?>
                              </a>
                            </li>
                          <?php endforeach; ?>
                        </ul>
                      <?php endif; ?>
                    </div>
                  <?php endforeach; ?>

                  <!-- Direct Sub-links (Dropdown items like Pouches, Hemp) -->
                  <?php if (!empty($otherLinks)): ?>
                    <div class="mobile-subgroup">
                      <ul class="mobile-subgroup-list">
                        <?php foreach ($otherLinks as $child): 
                          $isHl = (!empty($child['subtitle']) && stripos($child['subtitle'], 'highlight') !== false) || 
                                  (stripos($child['title'], 'shop all') !== false);
                        ?>
                          <li>
                            <a href="<?= htmlspecialchars($formatNavUrl($child['link_value'] ?? '#')) ?>" class="mobile-submenu-link <?= $isHl ? 'highlight' : '' ?>">
                              <?= htmlspecialchars($child['title']) ?>
                            </a>
                          </li>
                        <?php endforeach; ?>
                      </ul>
                    </div>
                  <?php endif; ?>

                  <!-- Promotional Banners in Mobile Drawer -->
                  <?php foreach ($promos as $promo): ?>
                    <div class="mobile-promo-banner-wrap" style="margin: 12px 0 6px; border-radius: 8px; overflow: hidden; border: 1px solid #e2e8f0; background: #fff; box-shadow: 0 2px 6px rgba(0,0,0,0.04);">
                      <a href="<?= htmlspecialchars($formatNavUrl($promo['link_value'] ?? '#')) ?>" style="display: block; text-decoration: none;">
                        <?php if (!empty($promo['image_url'])): ?>
                          <img src="<?= htmlspecialchars($formatNavUrl($promo['image_url'])) ?>" alt="<?= htmlspecialchars(image_alt_from_path($promo['image_url'], $promo['title'])) ?>" style="width: 100%; height: 110px; object-fit: cover; display: block;">
                        <?php endif; ?>
                        <div style="padding: 10px 12px; background: #f8fafc;">
                          <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px;">
                            <span style="font-weight: 700; font-size: 13px; color: #1e293b;"><?= htmlspecialchars($promo['title']) ?></span>
                            <span style="font-size: 10px; font-weight: 700; text-transform: uppercase; background: #5c56e8; color: #fff; padding: 2px 6px; border-radius: 4px;">Offer</span>
                          </div>
                          <?php if (!empty($promo['subtitle'])): ?>
                            <div style="font-size: 11px; color: #64748b; margin-top: 3px;"><?= htmlspecialchars($promo['subtitle']) ?></div>
                          <?php endif; ?>
                        </div>
                      </a>
                    </div>
                  <?php endforeach; ?>
                </div>
              </div>
            </li>
          <?php else: ?>
            <li class="mobile-nav-item">
              <a href="<?= htmlspecialchars($formatNavUrl($item['link_value'] ?? '#')) ?>" class="mobile-direct-link">
                <?= htmlspecialchars($item['title']) ?>
              </a>
            </li>
          <?php endif; ?>
        <?php endforeach; ?>
      </ul>
    </div>
  </aside>

  <!-- Main Content Wrapper Starts -->
  <main class="site-main-content">
