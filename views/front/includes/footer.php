<?php
/**
 * INFINITY VAPE SHOP - GLOBAL FOOTER
 * Included on all pages. Closes main tag and loads scripts.
 */

// Fetch dynamic Footer Menu tree from database (handle: 'footer_menu' or menu id 2)
$footerMenuTree = [];
$footerPoliciesTree = [];
if (class_exists('\\App\\Models\\Menu')) {
    $footerMenuTree = \App\Models\Menu::getTreeByLocation('footer_menu');
    if (empty($footerMenuTree)) {
        // Fallback to menu id 2 if location wasn't matched
        $menu2 = \App\Models\Menu::find(2);
        if ($menu2 && !empty($menu2['location'])) {
            $footerMenuTree = \App\Models\Menu::getTreeByLocation($menu2['location']);
        }
    }

    $footerPoliciesTree = \App\Models\Menu::getTreeByLocation('footer_policies');
    if (empty($footerPoliciesTree)) {
        $menu3 = \App\Models\Menu::find(3);
        if ($menu3 && !empty($menu3['location'])) {
            $footerPoliciesTree = \App\Models\Menu::getTreeByLocation($menu3['location']);
        }
    }
}

// Helper to format footer navigation links cleanly
$formatFooterUrl = function($link) {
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
?>
  </main>
  <!-- Main Content Wrapper Ends -->

  <!-- ==========================================
       GLOBAL SITE FOOTER
       ========================================== -->
  <footer class="site-footer-modern">

    <!-- 1. Top Bar: Help & Socials -->
    <div class="footer-top-bar">
      <div class="container">
        <div class="footer-top-inner">
          
          <!-- Left: Need Help Info -->
          <div class="footer-help-wrap">
            <div class="footer-help-icon">
              <svg viewBox="0 0 24 24" width="32" height="32" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"></path>
              </svg>
            </div>
            <div class="footer-help-text">
              <h3 class="footer-help-title">Need help? We're here for you</h3>
              <p class="footer-help-desc">Check our <a href="<?= url('page/faqs') ?>">FAQs</a>, <a href="<?= url('page/track-order') ?>">track your order</a> or <a href="<?= url('page/contact-us') ?>">contact us</a>. We're happy to help!</p>
            </div>
          </div>

          <!-- Right: Follow Us & Social Icons -->
          <div class="footer-social-wrap">
            <span class="footer-social-label">Follow us</span>
            <div class="footer-social-icons">
              <a href="https://www.instagram.com/infinityvape.shop/" target="_blank" rel="noopener noreferrer" class="footer-social-btn" aria-label="Instagram">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="2" width="20" height="20" rx="5" ry="5"></rect><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"></path><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"></line></svg>
              </a>
              <a href="https://www.pinterest.com/infinityvapeshop/" target="_blank" rel="noopener noreferrer" class="footer-social-btn" aria-label="Pinterest">
                <svg viewBox="0 0 24 24" width="15" height="15" fill="currentColor"><path d="M12 0a12 12 0 0 0-4.37 23.18c-.05-.98-.1-2.48.02-3.55l1.04-4.42s-.26-.52-.26-1.3c0-1.22.7-2.13 1.59-2.13.75 0 1.11.56 1.11 1.24 0 .76-.48 1.89-.73 2.94-.21.88.44 1.6 1.3 1.6 1.57 0 2.78-1.65 2.78-4.04 0-2.11-1.52-3.59-3.69-3.59-2.51 0-3.99 1.89-3.99 3.84 0 .76.29 1.58.66 2.02.07.09.08.17.06.26l-.25 1.02c-.04.16-.14.2-.32.12-1.18-.55-1.92-2.27-1.92-3.65 0-2.98 2.16-5.71 6.24-5.71 3.28 0 5.82 2.34 5.82 5.46 0 3.26-2.05 5.88-4.9 5.88-.96 0-1.86-.5-2.17-1.09l-.59 2.26c-.22.84-.8 1.89-1.2 2.52A12 12 0 1 0 12 0z"></path></svg>
              </a>
              <a href="https://x.com/infinityvapes" target="_blank" rel="noopener noreferrer" class="footer-social-btn" aria-label="X">
                <svg viewBox="0 0 24 24" width="14" height="14" fill="currentColor"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"></path></svg>
              </a>
              <a href="https://youtube.com/@infinityvapeshop" target="_blank" rel="noopener noreferrer" class="footer-social-btn" aria-label="YouTube">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><path d="M22.54 6.42a2.78 2.78 0 0 0-1.94-2C18.88 4 12 4 12 4s-6.88 0-8.6.46a2.78 2.78 0 0 0-1.94 2A29 29 0 0 0 1 11.75a29 29 0 0 0 .46 5.33A2.78 2.78 0 0 0 3.4 19c1.72.46 8.6.46 8.6.46s6.88 0 8.6-.46a2.78 2.78 0 0 0 1.94-2 29 29 0 0 0 .46-5.25 29 29 0 0 0-.46-5.33zM9.75 15.02V8.48l5.75 3.27-5.75 3.27z"></path></svg>
              </a>
              <a href="https://www.facebook.com/infinityvapeshopusa/" target="_blank" rel="noopener noreferrer" class="footer-social-btn" aria-label="Facebook">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"></path></svg>
              </a>
            </div>
          </div>

        </div>
      </div>
    </div>

    <!-- 2. Newsletter Section with Logo on Left and Centered Subscription -->
    <div class="footer-newsletter-section">
      <div class="container">
        <div class="footer-newsletter-grid">
          
          <!-- Left: Brand Logo (Aligned with Left Column) -->
          <div class="footer-newsletter-logo-col">
            <a href="<?= url() ?>" class="footer-brand-logo-link" aria-label="Homepage">
              <img src="infinityvapeshoplogo.jpg" alt="Infinity Vape Shop" class="footer-brand-logo-img">
            </a>
          </div>

          <!-- Center: Newsletter Content & Form (Strictly Centered) -->
          <div class="footer-newsletter-content-col">
            <h3 class="footer-newsletter-title">Be the first to know</h3>
            <p class="footer-newsletter-desc">Get exclusive deals, new product alerts &amp; vape news.</p>
            <form class="footer-newsletter-form" id="footerNewsletterForm" action="<?= url('newsletter/subscribe') ?>" method="POST">
              <?= csrf_field() ?>
              <input type="email" name="email" id="footerNewsletterEmail" placeholder="Enter your email address" class="newsletter-input" required>
              <button type="submit" id="footerNewsletterBtn" class="newsletter-btn">Subscribe</button>
            </form>
            <div id="footerNewsletterMsg" role="status" aria-live="polite" style="display: none; margin-top: 10px; font-size: 13px; font-weight: 600;"></div>
          </div>
          <script>
            (function () {
              var form = document.getElementById('footerNewsletterForm');
              if (!form) return;
              var emailInput = document.getElementById('footerNewsletterEmail');
              var btn = document.getElementById('footerNewsletterBtn');
              var msgBox = document.getElementById('footerNewsletterMsg');

              function showMsg(text, color) {
                if (!msgBox) return;
                msgBox.textContent = text;
                msgBox.style.color = color;
                msgBox.style.display = 'block';
              }

              form.addEventListener('submit', function (e) {
                e.preventDefault();
                var email = emailInput ? emailInput.value.trim() : '';
                if (!email) {
                  showMsg('Please enter a valid email address.', '#ff0000');
                  return;
                }
                var tokenInput = form.querySelector('input[name="_token"]');
                var csrf = tokenInput ? tokenInput.value : '';
                var origText = btn ? btn.textContent : 'Subscribe';
                if (btn) {
                  btn.disabled = true;
                  btn.textContent = 'Subscribing...';
                }

                fetch(form.getAttribute('action'), {
                  method: 'POST',
                  headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrf
                  },
                  body: JSON.stringify({ email: email, _token: csrf })
                })
                  .then(function (res) { return res.json(); })
                  .then(function (data) {
                    if (btn) {
                      btn.disabled = false;
                      btn.textContent = origText;
                    }
                    if (data && data.success) {
                      showMsg(data.message || 'Thank you for subscribing!', data.already ? '#ff0000' : '#f25c27');
                      if (!data.already && emailInput) emailInput.value = '';
                    } else {
                      showMsg((data && data.message) || 'Failed to subscribe. Please try again.', '#ff0000');
                    }
                  })
                  .catch(function () {
                    if (btn) {
                      btn.disabled = false;
                      btn.textContent = origText;
                    }
                    showMsg('Network error. Please try again.', '#ff0000');
                  });
              });
            })();
          </script>

          <!-- Right: Spacer (Ensures Center stays mathematically centered) -->
          <div class="footer-newsletter-spacer" aria-hidden="true"></div>

        </div>
      </div>
    </div>

    <!-- 3. Navigation Links Columns -->
    <div class="footer-links-section">
      <div class="container">
        <div class="footer-columns-grid">
          
          <?php if (!empty($footerMenuTree)): ?>
            <?php foreach ($footerMenuTree as $col): ?>
              <div class="footer-col">
                <h4 class="footer-col-title"><?= htmlspecialchars($col['title']) ?></h4>
                <?php if (!empty($col['children'])): ?>
                  <ul class="footer-col-list">
                    <?php foreach ($col['children'] as $link): ?>
                      <li>
                        <a href="<?= htmlspecialchars($formatFooterUrl($link['link_value'] ?? '#')) ?>">
                          <?= htmlspecialchars($link['title']) ?>
                        </a>
                      </li>
                    <?php endforeach; ?>
                  </ul>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>

        </div>

        <!-- 4. Trust Badges Row -->
        <div class="footer-trust-badges">
          <div class="footer-trust-item">
            <svg class="trust-check-icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
              <polyline points="20 6 9 17 4 12"></polyline>
            </svg>
            <span>Authentic Products</span>
          </div>
          <div class="footer-trust-item">
            <svg class="trust-check-icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
              <polyline points="20 6 9 17 4 12"></polyline>
            </svg>
            <span>Fast Shipping</span>
          </div>
          <div class="footer-trust-item">
            <svg class="trust-check-icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
              <polyline points="20 6 9 17 4 12"></polyline>
            </svg>
            <span>Secure Payment</span>
          </div>
          <div class="footer-trust-item">
            <svg class="trust-check-icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
              <polyline points="20 6 9 17 4 12"></polyline>
            </svg>
            <span>21+ Age Verified</span>
          </div>
        </div>

        <!-- 5. Payment Methods Row -->
        <div class="footer-payment-methods">
          <!-- Visa -->
          <div class="payment-card-badge" title="Visa">
            <span class="visa-badge-text">VISA</span>
          </div>
          <!-- AMEX -->
          <div class="payment-card-badge amex-badge" title="American Express">
            <span class="amex-badge-text">AMERICAN<br>EXPRESS</span>
          </div>
          <!-- Discover -->
          <div class="payment-card-badge discover-badge" title="Discover">
            <span class="discover-badge-text">DISCOVER</span>
          </div>
        </div>

      </div>
    </div>

    <!-- 6. Bottom Copyright & Legal Links -->
    <div class="footer-bottom-bar">
      <div class="container">
        <div class="footer-bottom-inner">
          <p class="footer-copy-text">&copy; <?php echo date('Y'); ?> Infinity Vape Shop. All rights reserved.</p>
          <div class="footer-legal-links">
            <?php if (!empty($footerPoliciesTree)): ?>
              <?php foreach ($footerPoliciesTree as $policy): ?>
                <a href="<?= htmlspecialchars($formatFooterUrl($policy['link_value'] ?? '#')) ?>">
                  <?= htmlspecialchars($policy['title']) ?>
                </a>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>

  </footer>

  <!-- Hardcoded FDA & Nixodine Disclaimer Section -->
  <section class="footer-disclaimer-section" style="background: #ffffff; color: #374151; padding: 38px 20px 46px; border-top: 1px solid #e5e7eb; text-align: center;">
    <div class="container" style="max-width: 1120px; margin: 0 auto;">
      <h2 style="font-size: 22px; font-weight: 700; color: #111827; margin: 0 0 14px; letter-spacing: -0.2px;">FDA: Disclaimer</h2>
      <p style="font-size: 14px; line-height: 1.75; color: #1f2937; margin: 0 0 22px;">
        The statements made regarding these products have not been evaluated by the Food and Drug Administration. The efficacy of these products and the testimonials made have not been confirmed by FDA- approved research. These products are not intended to diagnose, treat, cure or prevent any disease. All information presented here is not meant as a substitute for or alternative to information from health care practitioners. Please consult your healthcare professional about potential interactions or other possible complications before using any product. The Federal Food, Drug, and Cosmetic Act requires this notice. Infinity Vape Shop shall not be held liable for the medical claims made by customer testimonials.These statements have not been evaluated by the Food and Drug Administration. These products are not intended to diagnose, treat, cure or prevent any disease or ailment. Infinity Vape Shop assumes no responsibility for the improper use of these products. We recommend consulting with a qualified medical doctor or physician when preparing a treatment plan for any and all diseases or ailments. Infinity Vape Shop does not make any health claims about our products and recommend consulting with a qualified medical doctor or physician prior to consuming our products or preparing a treatment plan. It is especially important for those who are pregnant, nursing, chronically ill, elderly or under the age of (21+) to discuss the use of these products with a physician prior to consuming. You must be (21+) years or older to visit this website and/or purchase Infinity Vape Shop products. The information on our website is intended to provide general information regarding our products and is not to be construed as medical advice or instruction. All products ship in accordance with the PACT Act.
      </p>

      <h3 style="font-size: 22px; font-weight: 700; color: #111827; margin: 0 0 12px; letter-spacing: 0.5px; text-transform: uppercase;">NIXODINE DISCLAIMER</h3>
      <p style="font-size: 14px; line-height: 1.75; color: #1f2937; margin: 0;">
        Nixodine is for use by adult (21+) vapor consumers. Underage sale is prohibited. Not Intended for use by minors or pregnant women. Keep out of reach of children and pets. Nixodine is not intended for use in the diagnosis, cure, mitigation, treatment, or prevention of disease. It is intended only as a satisfying alternative for adult vapor consumers. This is a finished product and should not be mixed with nicotine containing e-liquid. *Warning: Nixodine Could Be Habit Forming*
      </p>
    </div>
  </section>

  <!-- Global Slide-Out Cart Drawer Component -->
  <?php include __DIR__ . '/cart-drawer.php'; ?>

  <!-- Global Cart Drawer JavaScript -->
  <script src="assets/js/cart-drawer.js?v=<?= file_exists(dirname(dirname(dirname(__DIR__))) . '/public/assets/js/cart-drawer.js') ? filemtime(dirname(dirname(dirname(__DIR__))) . '/public/assets/js/cart-drawer.js') : time() ?>"></script>

  <!-- Customer Telemetry & E-Commerce Tracker -->
  <script src="<?= asset('assets/js/tracker.js') ?>"></script>

  <!-- Global JavaScript -->
  <script src="assets/js/main.js?v=<?= file_exists(dirname(dirname(dirname(__DIR__))) . '/public/assets/js/main.js') ? filemtime(dirname(dirname(dirname(__DIR__))) . '/public/assets/js/main.js') : time() ?>"></script>

  <!-- Page Specific JavaScript (if defined) -->
  <?php if (!empty($page_js)): ?>
    <script src="assets/js/<?php echo htmlspecialchars($page_js); ?>.js?v=<?= file_exists(dirname(dirname(dirname(__DIR__))) . '/public/assets/js/' . $page_js . '.js') ? filemtime(dirname(dirname(dirname(__DIR__))) . '/public/assets/js/' . $page_js . '.js') : time() ?>"></script>
  <?php endif; ?>

  <!-- 21+ Age Verification Popup -->
  <div class="age-gate-overlay" id="ageGateOverlay" role="dialog" aria-modal="true" aria-labelledby="ageGateTitle" aria-hidden="true">
    <div class="age-gate-modal">
      <h2 class="age-gate-title" id="ageGateTitle">Are you 21+?</h2>
      <p class="age-gate-desc">
        You must be 21 years of age or older to enter this website. Infinity Vape Shop sells nicotine products that are intended for adult use only.
      </p>
      <div class="age-gate-warning">
        <strong>WARNING:</strong> This product contains nicotine.<br>
        Nicotine is an addictive chemical.
      </div>
      <div class="age-gate-actions">
        <button type="button" class="age-gate-btn-yes" id="ageGateYesBtn">Yes, I'm 21+</button>
        <button type="button" class="age-gate-btn-no" id="ageGateNoBtn">No, exit</button>
      </div>
    </div>
  </div>
  <script>
    (function () {
      var overlay = document.getElementById('ageGateOverlay');
      if (!overlay) return;

      var isVerified = false;
      try {
        isVerified = localStorage.getItem('ivs_age_verified') === '1';
      } catch (e) {}
      if (!isVerified && document.cookie.indexOf('ivs_age_verified=1') !== -1) {
        isVerified = true;
      }
      if (isVerified) return;

      overlay.classList.add('is-open');
      overlay.setAttribute('aria-hidden', 'false');
      document.body.style.overflow = 'hidden';

      var yesBtn = document.getElementById('ageGateYesBtn');
      var noBtn = document.getElementById('ageGateNoBtn');

      if (yesBtn) {
        yesBtn.addEventListener('click', function () {
          try {
            localStorage.setItem('ivs_age_verified', '1');
          } catch (e) {}
          document.cookie = 'ivs_age_verified=1; path=/; max-age=' + (30 * 86400) + '; SameSite=Lax';
          overlay.classList.remove('is-open');
          overlay.setAttribute('aria-hidden', 'true');
          document.body.style.overflow = '';
        });
      }

      if (noBtn) {
        noBtn.addEventListener('click', function () {
          window.location.href = 'https://www.google.com';
        });
      }
    })();
  </script>

</body>
</html>
