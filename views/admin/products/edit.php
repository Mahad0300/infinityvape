<?php
$page_title = 'Edit Product';
$current_admin_page = 'products';
$page_script = 'edit-product.js';
$product_id = isset($_GET['id']) ? (int) $_GET['id'] : 1;
include dirname(__DIR__) . '/includes/header.php';

// Reuse Brands & Collections passed by controller (no duplicate DB queries)
$allBrands = (!empty($brands) && is_array($brands) && is_array(reset($brands))) ? $brands : \App\Models\Brand::allForSelect();
$brands = !empty($allBrands) ? array_column($allBrands, 'name') : ['LOST MARY', 'GEEK BAR', 'RAZ', 'JUICE HEAD', 'VOOPOO'];
$allCols = (!empty($collections) && is_array($collections) && is_array(reset($collections))) ? $collections : \App\Models\Collection::allForSelect();
$collections = !empty($allCols) ? array_column($allCols, 'name') : ['E-Liquids', 'Disposable', 'Kits', 'Mods', 'Tanks'];

// Dynamic Product Data from Database
$prodId = (int) ($product['id'] ?? $product_id ?? 1);
$initialSpecsHtml = $product['specifications_content'] ?? '';
if (empty(trim(strip_tags($initialSpecsHtml))) && !empty($specs)) {
  $legacySpecRows = '';
  foreach ($specs as $sp) {
    $legacySpecRows .= '<tr><th>' . htmlspecialchars($sp['spec_key'] ?? '') . '</th><td>' . htmlspecialchars($sp['spec_value'] ?? '') . '</td></tr>';
  }
  $initialSpecsHtml = '<table><tbody>' . $legacySpecRows . '</tbody></table>';
}
$product_data = [
  'id' => $prodId,
  'title' => $product['title'] ?? $product['name'] ?? '',
  'short_desc' => $product['short_desc'] ?? '',
  'description' => $product['long_desc'] ?? $product['description'] ?? '',
  'specifications_content' => $initialSpecsHtml,
  'related_posts_content' => $product['related_posts_content'] ?? '',
  'price' => (string) ($product['base_price'] ?? $product['price'] ?? '0.00'),
  'compare_price' => (string) ($product['compare_price'] ?? ''),
  'sku' => $product['sku'] ?? '',
  'stock' => (string) ($product['stock_quantity'] ?? $product['stock'] ?? 0),
  'brand' => $product['brand'] ?? '',
  'collection' => $product['category'] ?? '',
  'status' => $product['status'] ?? 'published',
  'tags' => !empty($product['tags']) ? (is_array($product['tags']) ? $product['tags'] : array_map('trim', explode(',', $product['tags']))) : [],
  'seo_title' => $product['seo_title'] ?? '',
  'seo_desc' => $product['seo_description'] ?? '',
  'slug' => $product['slug'] ?? '',
  'image' => $product['featured_image'] ?? $product['img'] ?? '',
  'bundle_banner_active' => (int) ($product['bundle_banner_active'] ?? 0),
  'bundle_banner_img' => $product['bundle_banner_img'] ?? '',
  'bundle_banner_link' => $product['bundle_banner_link'] ?? ''
];

$prodFaqs = !empty($faqs) && is_array($faqs) ? $faqs : [];
?>

<style>
.rte-toolbar {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 6px;
  background: #f8fafc;
  padding: 8px 10px;
  border-bottom: 1px solid #cbd5e1;
  border-top-left-radius: 6px;
  border-top-right-radius: 6px;
}
.rte-format-select {
  height: 30px;
  padding: 2px 8px;
  font-size: 13px;
  font-weight: 600;
  color: #1e293b;
  background: #ffffff;
  border: 1px solid #cbd5e1;
  border-radius: 4px;
  cursor: pointer;
  outline: none;
  min-width: 140px;
  transition: all 0.15s ease;
}
.rte-format-select:focus {
  border-color: #082142;
}
.rte-divider {
  width: 1px;
  height: 20px;
  background: #cbd5e1;
  margin: 0 3px;
}
.rte-toolbar button {
  background: #ffffff;
  border: 1px solid #cbd5e1;
  border-radius: 4px;
  padding: 4px 9px;
  font-size: 12.5px;
  font-weight: 600;
  color: #334155;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 30px;
  height: 30px;
  transition: all 0.15s ease;
}
.rte-toolbar button:hover {
  background: #f1f5f9;
  border-color: #94a3b8;
  color: #0f172a;
}
.rte-toolbar button:active {
  background: #e2e8f0;
}
.highlight-swatch {
  display: inline-block;
  width: 13px;
  height: 13px;
  background: #fde047;
  border: 1px solid #ca8a04;
  border-radius: 2px;
  margin-right: 5px;
}
.rte-editor-content {
  min-height: 200px;
  padding: 14px;
  font-size: 14px;
  line-height: 1.65;
  color: #1e293b;
  outline: none;
}
.rte-editor-content:empty::before {
  content: attr(data-placeholder);
  color: #94a3b8;
  pointer-events: none;
}
.rte-editor-content h1,
.rte-editor-content h2,
.rte-editor-content h3,
.rte-editor-content h4,
.rte-editor-content h5,
.rte-editor-content h6 {
  color: #082142 !important;
}
.rte-editor-content h1 { font-size: 1.5rem; font-weight: 800; margin: 16px 0 8px; }
.rte-editor-content h2 { font-size: 1.35rem; font-weight: 700; margin: 14px 0 6px; }
.rte-editor-content h3 { font-size: 1.18rem; font-weight: 600; margin: 12px 0 5px; }
.rte-editor-content h4 { font-size: 1.05rem; font-weight: 600; margin: 10px 0 4px; }
.rte-editor-content h5 { font-size: 0.95rem; font-weight: 600; margin: 8px 0 3px; }
.rte-editor-content h6 { font-size: 0.88rem; font-weight: 600; margin: 8px 0 3px; text-transform: uppercase; }
.rte-editor-content p,
.rte-editor-content li,
.rte-editor-content div {
  color: #1e293b !important;
}
.rte-editor-content span:not(.rte-highlight):not(mark) {
  color: inherit !important;
}
.rte-editor-content p { margin: 0 0 8px; }
.rte-editor-content ul, .rte-editor-content ol { margin: 0 0 10px 22px; padding-left: 0; }
.rte-editor-content li { margin-bottom: 4px; }
.rte-editor-content a { color: #f25c27 !important; text-decoration: underline; font-weight: 600; }
.rte-editor-content mark, .rte-editor-content .rte-highlight { background-color: #fef08a !important; padding: 1px 3px; border-radius: 2px; color: #082142 !important; }
.rte-editor-content table { width: 100%; border-collapse: collapse; margin: 10px 0; border: 1px solid #1e293b; background: #ffffff; }
.rte-editor-content th, .rte-editor-content td { border: 1px solid #1e293b; padding: 12px 14px; text-align: left; vertical-align: middle; font-size: 13.5px; color: #1f2937 !important; background: #ffffff; }
.rte-editor-content thead th, .rte-editor-content thead td { text-align: center; font-weight: 700; color: #111827 !important; }
</style>

<!-- Title & Action Bar -->
<div class="page-title-bar">
  <div class="page-heading-group">
    <div class="d-flex align-center gap-md">
      <a href="<?= url('admin/products') ?>" class="btn-icon-only" title="Back to Products">
        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <line x1="19" y1="12" x2="5" y2="12"></line>
          <polyline points="12 19 5 12 12 5"></polyline>
        </svg>
      </a>
      <h1>Edit Product: <?= e($product_data['title']) ?></h1>
    </div>
    <p class="page-subtitle">Update product details, variant combinations, inventory, and storefront listing.</p>
  </div>
  <div class="page-actions-group">
    <a href="<?= url('admin/products') ?>" class="btn-admin btn-admin-secondary">Discard</a>
    <a href="<?= url('product?id=' . $prodId) ?>" target="_blank" class="btn-admin btn-admin-secondary">
      <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path>
        <polyline points="15 3 21 3 21 9"></polyline>
        <line x1="10" y1="14" x2="21" y2="3"></line>
      </svg>
      <span>View on Store</span>
    </a>
    <button type="submit" form="productMainForm" class="btn-admin btn-admin-primary">
      <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <polyline points="20 6 9 17 4 12"></polyline>
      </svg>
      <span>Save Changes</span>
    </button>
  </div>
</div>

<!-- Flash Notifications -->
<?php if (!empty($error)): ?>
<div class="admin-alert admin-alert-danger mb-lg">
  <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2">
    <circle cx="12" cy="12" r="10"></circle>
    <line x1="12" y1="8" x2="12" y2="12"></line>
    <line x1="12" y1="16" x2="12.01" y2="16"></line>
  </svg>
  <span><?= e($error) ?></span>
</div>
<?php endif; ?>

<?php if (!empty($success)): ?>
<div class="admin-alert admin-alert-success mb-lg">
  <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2">
    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
    <polyline points="22 4 12 14.01 9 11.01"></polyline>
  </svg>
  <span><?= e($success) ?></span>
</div>
<?php endif; ?>

<form id="productMainForm" action="<?= url('admin/edit-product') ?>?id=<?= $prodId ?>" method="POST" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= $prodId ?>">
  <div class="detail-grid-layout">
    
    <!-- Left Column: Main Product Configuration -->
    <div class="admin-col-main">
      
      <!-- 1. Product Title, Short Description & Feature Highlights Card -->
      <div class="admin-card">
        <div class="admin-card-header">
          <h2 class="admin-card-title">Product Title, Short Description &amp; Feature Highlights</h2>
        </div>
        <div class="admin-card-body">
          
          <!-- Product Title -->
          <div class="admin-form-group">
            <label for="productTitle" class="admin-form-label">Product Title <span class="required">*</span></label>
            <input type="text" id="productTitle" name="title" class="admin-form-input" placeholder="e.g. Juice Head Salt x Vaporesso 50K Bundle" value="<?php echo htmlspecialchars($product_data['title']); ?>" required>
          </div>

          <!-- Short Description -->
          <div class="admin-form-group">
            <label for="productShortDesc" class="admin-form-label">Short Description</label>
            <textarea id="productShortDesc" name="short_desc" class="admin-form-textarea" rows="3" placeholder="Brief product summary displayed right next to images, price, and buy button on storefront..."><?php echo htmlspecialchars($product_data['short_desc']); ?></textarea>
          </div>

          <!-- Top 4 Feature (Editable Headings & Values) -->
          <?php
          $editableHighlights = [];
          if (!empty($highlights) && is_array($highlights)) {
            foreach (array_slice($highlights, 0, 4) as $hl) {
              $rawKey = trim($hl['spec_key'] ?? $hl['label'] ?? '');
              $kLow = strtolower($rawKey);
              if (strpos($kLow, 'puff') !== false) $autoIcon = 'puffs';
              elseif (strpos($kLow, 'nic') !== false || strpos($kLow, 'strength') !== false) $autoIcon = 'nicotine';
              elseif (strpos($kLow, 'bat') !== false) $autoIcon = 'battery';
              elseif (strpos($kLow, 'cap') !== false || strpos($kLow, 'liquid') !== false || strpos($kLow, 'bottle') !== false) $autoIcon = 'capacity';
              elseif (strpos($kLow, 'watt') !== false || strpos($kLow, 'power') !== false) $autoIcon = 'wattage';
              elseif (strpos($kLow, 'coil') !== false || strpos($kLow, 'mesh') !== false || strpos($kLow, 'ohm') !== false) $autoIcon = 'coil';
              else $autoIcon = strtolower(trim($hl['icon_type'] ?? 'general')) ?: 'general';

              $editableHighlights[] = [
                'key' => $rawKey,
                'key_placeholder' => 'Heading (e.g. Puffs)',
                'value' => trim($hl['spec_value'] ?? $hl['value'] ?? ''),
                'icon_type' => $autoIcon,
                'placeholder' => 'Value'
              ];
            }
          } else {
            $editableHighlights = [
              ['key' => '', 'key_placeholder' => 'e.g. Puffs', 'value' => '', 'icon_type' => 'general', 'placeholder' => 'e.g. 35,000 Puffs'],
              ['key' => '', 'key_placeholder' => 'e.g. Nicotine', 'value' => '', 'icon_type' => 'general', 'placeholder' => 'e.g. 50mg (5%)'],
              ['key' => '', 'key_placeholder' => 'e.g. Battery', 'value' => '', 'icon_type' => 'general', 'placeholder' => 'e.g. 1000mAh Type-C'],
              ['key' => '', 'key_placeholder' => 'e.g. Capacity', 'value' => '', 'icon_type' => 'general', 'placeholder' => 'e.g. 18mL'],
            ];
          }
          ?>
          <div style="margin-top: 20px;">
            <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 12px; flex-wrap: wrap;">
              <div>
                <h3 style="font-size: 14px; font-weight: 700; color: #1e293b; margin: 0; text-transform: uppercase; letter-spacing: 0.5px;">Top 4 Feature</h3>
                <p class="form-help-text" style="margin: 2px 0 0;">Edit any heading or value freely (up to 4 highlights). Empty values are not shown on the storefront.</p>
              </div>
              <button type="button" id="btnAddHighlightRow" class="btn-admin btn-admin-secondary btn-admin-sm">+ Add Feature</button>
            </div>
            <div id="highlightsGridContainer" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px;">
              <?php foreach ($editableHighlights as $hIdx => $hlItem): ?>
              <div class="highlight-feature-card" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px;">
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 6px; margin-bottom: 8px;">
                  <span class="hl-card-badge" style="font-size: 11px; font-weight: 700; color: #082142; background: #e2e8f0; padding: 2px 7px; border-radius: 4px;">Feature #<?= $hIdx + 1 ?></span>
                  <button type="button" class="btn-remove-highlight" title="Remove feature" style="border: none; background: none; color: #ef4444; font-size: 18px; line-height: 1; cursor: pointer; padding: 0 4px;">&times;</button>
                </div>
                <input type="hidden" name="highlights[<?= $hIdx ?>][icon_type]" class="hl-icon-input" value="<?= htmlspecialchars($hlItem['icon_type']) ?>">
                <div class="admin-form-group" style="margin-bottom: 8px;">
                  <input type="text" name="highlights[<?= $hIdx ?>][key]" class="admin-form-input hl-key-input" style="height: 34px; font-size: 12.5px; font-weight: 600;" placeholder="<?= htmlspecialchars($hlItem['key_placeholder'] ?? 'Heading (e.g. Puffs)') ?>" value="<?= htmlspecialchars($hlItem['key']) ?>">
                </div>
                <div class="admin-form-group mb-0">
                  <input type="text" name="highlights[<?= $hIdx ?>][value]" class="admin-form-input" style="height: 36px; font-size: 13px;" placeholder="<?= htmlspecialchars($hlItem['placeholder']) ?>" value="<?= htmlspecialchars($hlItem['value']) ?>">
                </div>
              </div>
              <?php endforeach; ?>
            </div>
          </div>
          <script>
          document.addEventListener('DOMContentLoaded', function() {
            const hlContainer = document.getElementById('highlightsGridContainer');
            const btnAddHl = document.getElementById('btnAddHighlightRow');
            if (!hlContainer || !btnAddHl) return;
            const MAX_HL = 4;
            let hlNextIdx = hlContainer.querySelectorAll('.highlight-feature-card').length;

            function detectHlIcon(label) {
              const t = (label || '').toLowerCase();
              if (t.includes('puff')) return 'puffs';
              if (t.includes('nic') || t.includes('strength')) return 'nicotine';
              if (t.includes('bat')) return 'battery';
              if (t.includes('cap') || t.includes('liquid') || t.includes('bottle')) return 'capacity';
              if (t.includes('watt') || t.includes('power')) return 'wattage';
              if (t.includes('coil') || t.includes('mesh') || t.includes('ohm')) return 'coil';
              return 'general';
            }

            function syncHlUi() {
              const cards = hlContainer.querySelectorAll('.highlight-feature-card');
              cards.forEach((c, idx) => {
                const b = c.querySelector('.hl-card-badge');
                if (b) b.textContent = 'Feature #' + (idx + 1);
              });
              btnAddHl.style.display = cards.length >= MAX_HL ? 'none' : 'inline-flex';
            }

            hlContainer.addEventListener('input', function(e) {
              if (e.target.classList.contains('hl-key-input')) {
                const card = e.target.closest('.highlight-feature-card');
                const iconInput = card ? card.querySelector('.hl-icon-input') : null;
                if (iconInput) iconInput.value = detectHlIcon(e.target.value);
              }
            });

            hlContainer.addEventListener('click', function(e) {
              const rm = e.target.closest('.btn-remove-highlight');
              if (rm) {
                const card = rm.closest('.highlight-feature-card');
                if (card) {
                  card.remove();
                  syncHlUi();
                }
              }
            });

            btnAddHl.addEventListener('click', function() {
              if (hlContainer.querySelectorAll('.highlight-feature-card').length >= MAX_HL) return;
              const idx = hlNextIdx++;
              const card = document.createElement('div');
              card.className = 'highlight-feature-card';
              card.style.cssText = 'background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px;';
              card.innerHTML = `
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 6px; margin-bottom: 8px;">
                  <span class="hl-card-badge" style="font-size: 11px; font-weight: 700; color: #082142; background: #e2e8f0; padding: 2px 7px; border-radius: 4px;">Feature</span>
                  <button type="button" class="btn-remove-highlight" title="Remove feature" style="border: none; background: none; color: #ef4444; font-size: 18px; line-height: 1; cursor: pointer; padding: 0 4px;">&times;</button>
                </div>
                <input type="hidden" name="highlights[${idx}][icon_type]" class="hl-icon-input" value="general">
                <div class="admin-form-group" style="margin-bottom: 8px;">
                  <input type="text" name="highlights[${idx}][key]" class="admin-form-input hl-key-input" style="height: 34px; font-size: 12.5px; font-weight: 600;" placeholder="Heading (e.g. Bottle Size)">
                </div>
                <div class="admin-form-group mb-0">
                  <input type="text" name="highlights[${idx}][value]" class="admin-form-input" style="height: 36px; font-size: 13px;" placeholder="Value (e.g. 30mL)">
                </div>
              `;
              hlContainer.appendChild(card);
              syncHlUi();
            });

            syncHlUi();
          });
          </script>

        </div>
      </div>

      <!-- 2. Media Gallery Card -->
      <div class="admin-card">
        <div class="admin-card-header">
          <h2 class="admin-card-title">Media Assets &amp; Product Images</h2>
        </div>
        <div class="admin-card-body">
          <input type="file" id="productMediaInput" name="product_images[]" multiple accept="image/*" class="d-none">
          <input type="hidden" name="media_assets_managed" value="1">
          <input type="hidden" name="image" id="productImageUrl" value="<?= e($product_data['image']) ?>">
          <input type="hidden" name="featured_image_index" id="featuredImageIndex" value="0">
          
          <div class="media-upload-area" id="mediaDropzone">
            <svg viewBox="0 0 24 24" width="36" height="36" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="media-dropzone-icon">
              <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
              <circle cx="8.5" cy="8.5" r="1.5"></circle>
              <polyline points="21 15 16 10 5 21"></polyline>
            </svg>
            <div class="media-dropzone-title">Drag &amp; drop product images, or browse files</div>
            <p class="form-help-text">Supports WebP, PNG, JPG (Select multiple images at once)</p>
          </div>

          <div class="media-preview-grid" id="mediaPreviewGrid" style="<?= empty($images) && empty($product_data['image']) ? 'display: none;' : '' ?>">
            <?php if (!empty($images)): ?>
              <?php 
                $featuredImgPath = ltrim(trim($product_data['image'] ?? ($product['featured_image'] ?? '')), '/');
                $featuredFound = false;
                // If featuredImgPath matches an image in $images, mark it; otherwise default to index 0
                foreach ($images as $im) {
                  if (!empty($featuredImgPath) && ltrim(trim($im['image_url']), '/') === $featuredImgPath) {
                    $featuredFound = true;
                    break;
                  }
                }
              ?>
              <?php foreach ($images as $idx => $img): ?>
                <?php 
                  $currPath = ltrim(trim($img['image_url']), '/');
                  $isFeatured = $featuredFound ? ($currPath === $featuredImgPath) : ($idx === 0);
                ?>
                <div class="media-preview-item <?= $isFeatured ? 'is-featured' : '' ?>" data-existing="1">
                  <img src="<?= asset($img['image_url']) ?>" alt="Product image">
                  <input type="hidden" name="existing_images[]" value="<?= htmlspecialchars($img['image_url']) ?>">
                  <button type="button" class="media-preview-remove btn-remove-existing-img" title="Remove">&times;</button>
                  <?php if ($isFeatured): ?>
                    <span class="media-preview-badge">★ Featured</span>
                  <?php else: ?>
                    <button type="button" class="media-set-featured-btn" title="Set as featured image">Set as Featured</button>
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            <?php elseif (!empty($product_data['image']) && $product_data['image'] !== 'assets/images/vape-image.webp' && $product_data['image'] !== 'assets/images/no-image.svg'): ?>
              <div class="media-preview-item is-featured" data-existing="1">
                <img src="<?= asset($product_data['image']) ?>" alt="Main product image">
                <input type="hidden" name="existing_images[]" value="<?= htmlspecialchars($product_data['image']) ?>">
                <button type="button" class="media-preview-remove btn-remove-existing-img" title="Remove">&times;</button>
                <span class="media-preview-badge">★ Featured</span>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- 3. Pricing Card -->
      <div class="admin-card">
        <div class="admin-card-header">
          <h2 class="admin-card-title">Pricing</h2>
        </div>
        <div class="admin-card-body">
          <div class="form-grid-2">
            <div class="admin-form-group price-input-narrow">
              <label for="productBasePrice" class="admin-form-label">Price <span class="required">*</span></label>
              <div class="input-prefix-container">
                <span class="prefix">$</span>
                <input type="number" id="productBasePrice" name="price" step="0.01" placeholder="29.99" value="<?php echo htmlspecialchars($product_data['price']); ?>" required>
              </div>
            </div>
            <div class="admin-form-group price-input-narrow">
              <label for="productComparePrice" class="admin-form-label">Compare-at Price (Optional)</label>
              <div class="input-prefix-container">
                <span class="prefix">$</span>
                <input type="number" id="productComparePrice" name="compare_price" step="0.01" placeholder="39.99" value="<?php echo htmlspecialchars($product_data['compare_price']); ?>">
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- 4. Inventory Management Card -->
      <div class="admin-card">
        <div class="admin-card-header">
          <h2 class="admin-card-title">Inventory &amp; Stock Tracking</h2>
        </div>
        <div class="admin-card-body">
          <div class="form-grid-2">
            
            <div class="admin-form-group">
              <label for="productSku" class="admin-form-label">SKU (Stock Keeping Unit)</label>
              <input type="text" id="productSku" name="sku" class="admin-form-input" placeholder="e.g. VH-JH-50K" value="<?php echo htmlspecialchars($product_data['sku']); ?>">
            </div>

            <div class="admin-form-group">
              <label for="productStock" class="admin-form-label">Quantity Available</label>
              <input type="number" id="productStock" name="stock" class="admin-form-input" placeholder="0" value="<?php echo htmlspecialchars($product_data['stock']); ?>" min="0">
            </div>

          </div>

          <div class="checkbox-group mt-md">
            <label class="checkbox-label">
              <input type="checkbox" name="track_inventory" checked>
              <span>Track inventory quantity automatically (Prevents out-of-stock orders)</span>
            </label>
          </div>
        </div>
      </div>

      <!-- 5. Dynamic Variants Section (Shopify style) -->
      <div class="admin-card">
        <div class="admin-card-header">
          <div>
            <h2 class="admin-card-title">Variants</h2>
            <p class="form-help-text">Add variations of this product, like sizes, colors, and flavors.</p>
          </div>
        </div>
        
        <div class="admin-card-body">
          <!-- Options Toggle (Shopify style) -->
          <div class="checkbox-group mb-md">
            <label class="checkbox-label" style="display: flex; align-items: center; gap: 8px; cursor: pointer; font-size: 14px;">
              <input type="checkbox" id="hasVariantsToggle" name="has_variants" value="1" <?= !empty($variants) ? 'checked' : '' ?>>
              <span><strong>This product has options</strong>, like size, flavor, nicotine strength, or color</span>
            </label>
          </div>

          <div id="variantsOptionsWrapper" style="<?= empty($variants) ? 'display: none;' : '' ?>">
            <!-- Options Box -->
            <div class="variants-options-card">
              <div id="optionsListContainer">
                <!-- Option rows generated purely dynamically -->
              </div>

              <!-- Add another option trigger -->
              <div class="variant-add-option-footer">
                <button type="button" class="btn-add-option-link" id="addAnotherOptionLink">
                  <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="16"></line>
                    <line x1="8" y1="12" x2="16" y2="12"></line>
                  </svg>
                  <span>Add another option</span>
                </button>
              </div>
            </div>

            <!-- Variants Matrix Table (Shopify Style) -->
            <div class="variants-table-wrap" id="variantsTableWrap" style="margin-top: 20px; border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; background: #fff;">
              <!-- Bulk Actions / Counter Toolbar -->
              <div class="variants-table-header-toolbar" style="display: flex; justify-content: space-between; align-items: center; padding: 10px 16px; background: #f8fafc; border-bottom: 1px solid #e2e8f0; min-height: 46px;">
                <div class="d-flex align-center gap-md" style="flex-wrap: wrap;">
                  <span id="variantsCountBadge" style="font-size: 13px; font-weight: 600; color: #475569;">0 variants</span>
                  <div id="bulkActionsGroup" style="display: none; align-items: center; gap: 8px; margin-left: 12px; padding-left: 12px; border-left: 1px solid #cbd5e1;">
                    <span id="selectedCountText" style="font-size: 12.5px; font-weight: 600; color: #0f172a;">0 selected</span>
                    <button type="button" class="btn-admin btn-admin-secondary btn-admin-sm" id="btnBulkEditPrice" style="padding: 3px 8px; font-size: 12px;">Edit price</button>
                    <button type="button" class="btn-admin btn-admin-secondary btn-admin-sm" id="btnBulkEditStock" style="padding: 3px 8px; font-size: 12px;">Edit quantity</button>
                    <button type="button" class="btn-admin btn-admin-secondary btn-admin-sm" id="btnBulkDelete" style="padding: 3px 8px; font-size: 12px; color: #ef4444;">Delete</button>
                  </div>
                </div>
                <div>
                  <button type="button" class="btn-admin btn-admin-secondary btn-admin-sm" data-modal-target="#bulkEditModal" style="padding: 4px 10px; font-size: 12px;">Bulk edit all</button>
                </div>
              </div>

              <div class="table-responsive">
                <table class="variants-matrix-table" style="width: 100%; border-collapse: collapse;">
                  <thead>
                    <tr style="background: #ffffff; border-bottom: 1px solid #e2e8f0;">
                      <th style="width: 44px; text-align: center; padding: 10px;">
                        <input type="checkbox" id="selectAllVariants" title="Select all variants" style="width: 16px; height: 16px; accent-color: #0f172a; cursor: pointer;">
                      </th>
                      <th style="min-width: 220px; font-size: 12px; font-weight: 600; color: #475569; padding: 10px 14px; text-align: left;">Variant</th>
                      <th style="width: 130px; font-size: 12px; font-weight: 600; color: #475569; padding: 10px 14px; text-align: left;">Price</th>
                      <th style="width: 135px; min-width: 135px; font-size: 12px; font-weight: 600; color: #475569; padding: 10px 14px; text-align: left;">Available</th>
                      <th style="min-width: 160px; font-size: 12px; font-weight: 600; color: #475569; padding: 10px 14px; text-align: left;">SKU</th>
                    </tr>
                  </thead>
                  <tbody id="variantsTableBody">
                    <tr id="emptyVariantsRow">
                      <td colspan="5" class="variant-empty-cell" style="padding: 32px 20px; text-align: center; color: #64748b;">
                        <svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.8" style="margin: 0 auto 8px; display: block; stroke: #94a3b8;">
                          <circle cx="12" cy="12" r="10"></circle>
                          <line x1="12" y1="8" x2="12" y2="12"></line>
                          <line x1="12" y1="16" x2="12.01" y2="16"></line>
                        </svg>
                        No variant values added yet. Add an option name and values above to generate combinations.
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Server JSON for Variants & Options -->
      <script id="serverVariantsData" type="application/json">
        <?= json_encode($variants ?? []) ?>
      </script>
      <script id="serverOptionNames" type="application/json">
        <?= json_encode(!empty($product['option_names']) ? (is_array($product['option_names']) ? $product['option_names'] : json_decode($product['option_names'], true)) : []) ?>
      </script>

      <!-- 6. Full Detailed Description Card -->
      <div class="admin-card">
        <div class="admin-card-header">
          <div>
            <h2 class="admin-card-title">Full Detailed Description</h2>
            <p class="form-help-text">Comprehensive rich text product description, features, flavor profiles, and guidelines displayed on the storefront. If left empty, the Description tab will not appear on the website.</p>
          </div>
        </div>
        <div class="admin-card-body">
          <div class="admin-form-group mb-0">
            <div class="rich-text-editor">
              <div class="rte-toolbar">
                <select class="rte-format-select" title="Heading Size / Paragraph">
                  <option value="p">Paragraph</option>
                  <option value="h1">Heading 1 (H1)</option>
                  <option value="h2">Heading 2 (H2)</option>
                  <option value="h3">Heading 3 (H3)</option>
                  <option value="h4">Heading 4 (H4)</option>
                  <option value="h5">Heading 5 (H5)</option>
                  <option value="h6">Heading 6 (H6)</option>
                </select>

                <div class="rte-divider"></div>

                <button type="button" data-command="bold" title="Bold"><strong>B</strong></button>
                <button type="button" data-command="italic" title="Italic"><em>I</em></button>
                <button type="button" data-command="underline" title="Underline"><u>U</u></button>
                <button type="button" data-command="highlight" title="Highlight Text" class="rte-btn-highlight"><span class="highlight-swatch"></span> Highlight</button>

                <div class="rte-divider"></div>

                <button type="button" data-command="insertUnorderedList" title="Bullet List">• Bullets</button>
                <button type="button" data-command="insertOrderedList" title="Numbered List">1. Numbers</button>

                <div class="rte-divider"></div>

                <button type="button" data-command="createLink" title="Insert Link">🔗 Link</button>
                <button type="button" data-command="unlink" title="Remove Link">Unlink</button>
                <button type="button" data-command="removeFormat" title="Clear Formatting">Tx Clear</button>
              </div>
              <div class="rte-editor-content" contenteditable="true" data-placeholder="Write comprehensive product description, flavor notes, safety instructions, and features..."><?php echo $product_data['description']; ?></div>
              <textarea name="description" class="d-none"><?php echo htmlspecialchars($product_data['description']); ?></textarea>
            </div>
            <p class="form-help-text mt-xs">Use the toolbar to choose Heading 1 to 6 or Paragraph, Bold, Italic, Underline, Highlight, Bullets, Numbers, and Links.</p>
          </div>
        </div>
      </div>

      <!-- 7. Specifications Card -->
      <div class="admin-card">
        <div class="admin-card-header">
          <div>
            <h2 class="admin-card-title">Specifications</h2>
            <p class="form-help-text">Paste a specification table (from Excel, Google Docs, Word, or any site) or write custom specs for the More Information tab. If left empty, the More Information tab will not appear on the website.</p>
          </div>
        </div>
        <div class="admin-card-body">
          <div class="admin-form-group mb-0">
            <div class="rich-text-editor">
              <div class="rte-toolbar">
                <select class="rte-format-select" title="Heading Size / Paragraph">
                  <option value="p">Paragraph</option>
                  <option value="h1">Heading 1 (H1)</option>
                  <option value="h2">Heading 2 (H2)</option>
                  <option value="h3">Heading 3 (H3)</option>
                  <option value="h4">Heading 4 (H4)</option>
                  <option value="h5">Heading 5 (H5)</option>
                  <option value="h6">Heading 6 (H6)</option>
                </select>

                <div class="rte-divider"></div>

                <button type="button" data-command="bold" title="Bold"><strong>B</strong></button>
                <button type="button" data-command="italic" title="Italic"><em>I</em></button>
                <button type="button" data-command="underline" title="Underline"><u>U</u></button>
                <button type="button" data-command="highlight" title="Highlight Text" class="rte-btn-highlight"><span class="highlight-swatch"></span> Highlight</button>

                <div class="rte-divider"></div>

                <button type="button" data-command="insertUnorderedList" title="Bullet List">• Bullets</button>
                <button type="button" data-command="insertOrderedList" title="Numbered List">1. Numbers</button>
                <button type="button" data-command="insertTable" title="Insert 2-Column Spec Table">⊞ Table</button>

                <div class="rte-divider"></div>

                <button type="button" data-command="createLink" title="Insert Link">🔗 Link</button>
                <button type="button" data-command="unlink" title="Remove Link">Unlink</button>
                <button type="button" data-command="removeFormat" title="Clear Formatting">Tx Clear</button>
              </div>
              <div class="rte-editor-content" contenteditable="true" data-placeholder="Copy &amp; paste your specification table here, or click ⊞ Table to insert a table..."><?php echo $product_data['specifications_content']; ?></div>
              <textarea name="specifications_content" class="d-none"><?php echo htmlspecialchars($product_data['specifications_content']); ?></textarea>
            </div>
            <p class="form-help-text mt-xs">Tip: Simply copy-paste any table here — it will automatically render as a clean styled table in the storefront More Information tab.</p>
          </div>
        </div>
      </div>

      <!-- 8. Customer Reviews Card -->
      <div class="admin-card">
        <div class="admin-card-header d-flex justify-between align-center">
          <div>
            <h2 class="admin-card-title">Reviews</h2>
            <p class="form-help-text">Reviews are submitted directly by verified customers on the product page and require administrator approval before appearing live.</p>
          </div>
          <a href="<?= url('admin/reviews') ?>" class="btn-admin btn-admin-secondary btn-admin-sm" target="_blank">
            <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg>
            <span>Moderate Reviews</span>
          </a>
        </div>
        <div class="admin-card-body">
          <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px; display: flex; align-items: flex-start; gap: 14px;">
            <div style="background: #e0f2fe; color: #0284c7; width: 36px; height: 36px; border-radius: 8px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
              <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
            </div>
            <div>
              <p style="margin: 0 0 6px 0; font-weight: 600; color: #1e293b; font-size: 14px;">How Customer Reviews Work</p>
              <p style="margin: 0; font-size: 13px; color: #64748b; line-height: 1.5;">
                Users add reviews directly from the product page with a star rating and comment. All submissions go to the <strong>Admin &gt; Reviews</strong> dashboard as <em>Pending</em>. Once you approve them, they appear under the Reviews tab on the product page.
              </p>
            </div>
          </div>
        </div>
      </div>

      <!-- 9. Product FAQs Card -->
      <div class="admin-card">
        <div class="admin-card-header" style="display: flex; justify-content: space-between; align-items: center;">
          <div>
            <h2 class="admin-card-title">FAQs</h2>
            <p class="form-help-text" style="margin-top: 4px;">Add or modify specific FAQs for this product. If left empty, the FAQs tab will not appear on the website.</p>
          </div>
          <button type="button" class="btn-admin btn-admin-secondary" id="btnAddFaqRow" style="padding: 7px 14px; font-size: 13px; display: inline-flex; align-items: center; gap: 6px;">
            <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
              <line x1="12" y1="5" x2="12" y2="19"></line>
              <line x1="5" y1="12" x2="19" y2="12"></line>
            </svg>
            <span>Add FAQ</span>
          </button>
        </div>
        <div class="admin-card-body">
          <div id="productFaqsContainer">
            <?php if (!empty($prodFaqs)): ?>
              <?php foreach ($prodFaqs as $i => $faq): ?>
              <div class="prod-faq-item-card" style="border: 1px solid var(--border-color); border-radius: 8px; padding: 16px; background: #fff; margin-bottom: 14px; position: relative; box-shadow: 0 1px 3px rgba(0,0,0,0.02);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                  <span class="faq-row-badge" style="font-size: 12px; font-weight: 700; color: var(--color-primary-navy); background: #f1f5f9; padding: 3px 8px; border-radius: 4px;">FAQ #<?= $i + 1 ?></span>
                  <button type="button" class="btn-remove-faq" title="Delete question" style="border: none; background: none; color: #ef4444; cursor: pointer; display: flex; align-items: center; gap: 4px; font-size: 12px; font-weight: 600;">
                    <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                    Remove
                  </button>
                </div>
                <div class="admin-form-group" style="margin-bottom: 10px;">
                  <label class="admin-form-label" style="font-size: 13px;">Question</label>
                  <input type="text" name="faqs[<?= $i ?>][question]" class="admin-form-input" placeholder="e.g. How many puffs does this device deliver?" value="<?= htmlspecialchars($faq['question'] ?? '') ?>" required>
                </div>
                <div class="admin-form-group" style="margin-bottom: 0;">
                  <label class="admin-form-label" style="font-size: 13px;">Answer</label>
                  <textarea name="faqs[<?= $i ?>][answer]" class="admin-form-textarea" rows="2" placeholder="e.g. Up to 15,000 puffs depending on draw duration..." required><?= htmlspecialchars($faq['answer'] ?? '') ?></textarea>
                </div>
              </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>

          <!-- Empty State (Shown when no FAQs exist) -->
          <div id="emptyFaqsNotice" style="<?= !empty($prodFaqs) ? 'display: none;' : '' ?> padding: 32px 20px; text-align: center; border: 1px dashed var(--border-color); border-radius: 8px; background: #fafbfc;">
            <svg viewBox="0 0 24 24" width="36" height="36" fill="none" stroke="#94a3b8" stroke-width="1.8" style="margin-bottom: 8px;">
              <circle cx="12" cy="12" r="10"></circle>
              <path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"></path>
              <line x1="12" y1="17" x2="12.01" y2="17"></line>
            </svg>
            <p style="font-weight: 600; color: #475569; margin: 0 0 4px 0; font-size: 14px;">No custom FAQs added</p>
            <p style="font-size: 13px; color: #94a3b8; margin: 0 0 12px 0;">If left empty, the FAQs tab will be completely hidden on the storefront. Click "+ Add FAQ" above to add custom questions.</p>
          </div>
        </div>
      </div>

      <!-- 10. Related Posts Card -->
      <div class="admin-card">
        <div class="admin-card-header">
          <div>
            <h2 class="admin-card-title">Related Posts</h2>
            <p class="form-help-text">Write custom related articles, guides, usage tips, or recommendations using the rich text editor. If left empty, the Related Posts tab will not appear on the website.</p>
          </div>
        </div>
        <div class="admin-card-body">
          <div class="admin-form-group mb-0">
            <div class="rich-text-editor">
              <div class="rte-toolbar">
                <select class="rte-format-select" title="Heading Size / Paragraph">
                  <option value="p">Paragraph</option>
                  <option value="h1">Heading 1 (H1)</option>
                  <option value="h2">Heading 2 (H2)</option>
                  <option value="h3">Heading 3 (H3)</option>
                  <option value="h4">Heading 4 (H4)</option>
                  <option value="h5">Heading 5 (H5)</option>
                  <option value="h6">Heading 6 (H6)</option>
                </select>

                <div class="rte-divider"></div>

                <button type="button" data-command="bold" title="Bold"><strong>B</strong></button>
                <button type="button" data-command="italic" title="Italic"><em>I</em></button>
                <button type="button" data-command="underline" title="Underline"><u>U</u></button>
                <button type="button" data-command="highlight" title="Highlight Text" class="rte-btn-highlight"><span class="highlight-swatch"></span> Highlight</button>

                <div class="rte-divider"></div>

                <button type="button" data-command="insertUnorderedList" title="Bullet List">• Bullets</button>
                <button type="button" data-command="insertOrderedList" title="Numbered List">1. Numbers</button>

                <div class="rte-divider"></div>

                <button type="button" data-command="createLink" title="Insert Link">🔗 Link</button>
                <button type="button" data-command="unlink" title="Remove Link">Unlink</button>
                <button type="button" data-command="removeFormat" title="Clear Formatting">Tx Clear</button>
              </div>
              <div class="rte-editor-content" contenteditable="true" data-placeholder="Write related articles, blog snippets, flavor guides, maintenance tips, or links..."><?php echo $product_data['related_posts_content']; ?></div>
              <textarea name="related_posts_content" class="d-none"><?php echo htmlspecialchars($product_data['related_posts_content']); ?></textarea>
            </div>
            <p class="form-help-text mt-xs">Use the toolbar to choose Heading 1 to 6 or Paragraph, Bold, Italic, Underline, Highlight, Bullets, Numbers, and Links.</p>
          </div>
        </div>
      </div>

      <!-- 6. Promotional Deal Banner Card (Optional) -->
      <div class="admin-card">
        <div class="admin-card-header d-flex justify-between align-center">
          <div>
            <h2 class="admin-card-title">Promotional Deal Banner (Optional)</h2>
            <p class="form-help-text">Attach an exclusive deal or bundle banner specifically for this product.</p>
          </div>
        </div>
        <div class="admin-card-body">
          <div class="admin-form-group mb-md">
            <label class="d-flex align-center gap-sm" style="cursor: pointer; user-select: none;">
              <input type="checkbox" name="bundle_banner_active" value="1" id="bundleBannerActiveCheckbox" <?= !empty($product_data['bundle_banner_active']) ? 'checked' : '' ?> style="width: 18px; height: 18px; accent-color: var(--color-accent-orange); cursor: pointer;">
              <span style="font-weight: 600; font-size: 14px; color: var(--color-primary-navy);">Enable Promotional Deal Banner for this product</span>
            </label>
          </div>

          <div id="bundleBannerConfigWrap" style="<?= empty($product_data['bundle_banner_active']) ? 'display: none;' : '' ?> padding-top: 8px;">
            <div class="admin-form-group">
              <label class="admin-form-label">Banner Image</label>
              
              <?php $hasExistingBanner = !empty($product_data['bundle_banner_img']); ?>
              <div id="bundleBannerPreviewBox" style="<?= !$hasExistingBanner ? 'display: none;' : '' ?> margin-bottom: 12px; position: relative; max-width: 600px; border: 1px solid var(--border-color); border-radius: 8px; overflow: hidden; background: #0b1528;">
                <img id="bundleBannerPreviewImg" src="<?= $hasExistingBanner ? asset($product_data['bundle_banner_img']) : '' ?>" alt="Promotional Banner Preview" style="width: 100%; height: auto; display: block; max-height: 140px; object-fit: contain;">
                <button type="button" id="btnRemoveBundleBanner" title="Remove banner" style="position: absolute; top: 8px; right: 8px; background: rgba(0,0,0,0.7); color: #fff; border: none; border-radius: 50%; width: 28px; height: 28px; cursor: pointer; display: flex; align-items: center; justify-content: center; font-size: 18px; line-height: 1;">
                  &times;
                </button>
              </div>

              <input type="hidden" name="remove_bundle_banner" id="removeBundleBannerInput" value="0">
              <input type="file" name="bundle_banner_img" id="bundleBannerFileInput" accept="image/*" class="admin-form-input">
              <p class="form-help-text" style="margin-top: 6px;">Recommended format: WebP, PNG, or JPG (approx 1200 x 280 or 800 x 160 px). <?= $hasExistingBanner ? 'Upload a new file to replace the current banner.' : '' ?></p>
            </div>

            <div class="admin-form-group mb-0">
              <label for="bundleBannerLinkInput" class="admin-form-label">Banner Target Link (Optional)</label>
              <input type="text" id="bundleBannerLinkInput" name="bundle_banner_link" class="admin-form-input" placeholder="e.g. collection/starter-kits or /deals/special-offer" value="<?= htmlspecialchars($product_data['bundle_banner_link']) ?>">
              <p class="form-help-text" style="margin-top: 6px;">Where customers are redirected when clicking the deal banner.</p>
            </div>
          </div>
        </div>
      </div>

      <?php
      $existingFbtIds = [];
      if (!empty($product['frequently_bought_together'])) {
          if (is_array($product['frequently_bought_together'])) {
              $existingFbtIds = array_map('intval', $product['frequently_bought_together']);
          } else {
              $dec = json_decode($product['frequently_bought_together'], true);
              if (is_array($dec)) {
                  $existingFbtIds = array_map('intval', $dec);
              } else {
                  $existingFbtIds = array_map('intval', explode(',', $product['frequently_bought_together']));
              }
          }
      }
      $existingFbtIds = array_values(array_unique(array_filter($existingFbtIds, function($v) { return $v > 0; })));
      ?>
      <!-- 7. Frequently Bought Together (Optional - Max 4) -->
      <div class="admin-card">
        <div class="admin-card-header d-flex justify-between align-center">
          <div>
            <h2 class="admin-card-title">Frequently Bought Together (Cross-Sell Bundle)</h2>
            <p class="form-help-text">Choose up to 4 companion products to recommend together on this product's page.</p>
          </div>
          <span id="fbtCounterBadge" style="font-size: 12px; font-weight: 700; background: #f1f5f9; color: var(--color-primary-navy); padding: 4px 10px; border-radius: 9999px; border: 1px solid #e2e8f0;">
            <span id="fbtSelectedCount"><?= count($existingFbtIds) ?></span> / 4 Selected
          </span>
        </div>
        <div class="admin-card-body">
          <div class="admin-form-group mb-sm">
            <input type="text" id="fbtSearchInput" class="admin-form-input" placeholder="Search catalog by product name or SKU..." autocomplete="off">
          </div>

          <div id="fbtProductList" style="max-height: 290px; overflow-y: auto; border: 1px solid var(--border-color); border-radius: 8px; background: #fff; padding: 6px;">
            <?php if (!empty($all_products)): ?>
              <?php foreach ($all_products as $pItem): ?>
                <?php 
                if ((int)$pItem['id'] === (int)$product['id']) continue; 
                $isChecked = in_array((int)$pItem['id'], $existingFbtIds);
                $pStock = (int)($pItem['stock_quantity'] ?? 0);
                $pIsOut = ($pStock <= 0) || (strtolower(str_replace(' ', '_', $pItem['stock_status'] ?? '')) === 'out_of_stock');
                ?>
                <label class="fbt-product-row <?= $isChecked ? 'is-checked-row' : '' ?>" data-search="<?= htmlspecialchars(strtolower($pItem['title'] . ' ' . $pItem['sku'])) ?>" style="display: flex; align-items: center; gap: 12px; padding: 8px 10px; border-radius: 6px; cursor: pointer; transition: background 0.15s ease; border-bottom: 1px solid #f1f5f9; <?= $isChecked ? 'background: #fdfbf7;' : '' ?>">
                  <input type="checkbox" name="frequently_bought_together[]" value="<?= $pItem['id'] ?>" class="fbt-checkbox" <?= $isChecked ? 'checked' : '' ?> style="width: 17px; height: 17px; accent-color: var(--color-accent-orange); cursor: pointer; flex-shrink: 0;">
                  <img src="<?= asset($pItem['img'] ?? 'assets/images/no-image.svg') ?>" alt="<?= htmlspecialchars($pItem['title']) ?>" loading="lazy" decoding="async" style="width: 38px; height: 38px; object-fit: contain; border-radius: 6px; background: #f8fafc; border: 1px solid #e2e8f0; flex-shrink: 0;" onerror="this.onerror=null;this.src='<?= asset('assets/images/no-image.svg') ?>';">
                  <div style="flex: 1; min-width: 0;">
                    <div style="font-weight: 600; font-size: 13px; color: var(--color-primary-navy); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"><?= htmlspecialchars($pItem['title']) ?></div>
                    <div style="font-size: 12px; color: #64748b; margin-top: 2px;">
                      SKU: <?= htmlspecialchars($pItem['sku'] ?: 'N/A') ?> &bull; <strong style="color: #0f172a;">$<?= number_format((float)($pItem['base_price'] ?? 0), 2) ?></strong>
                      <?php if ($pIsOut): ?>
                        <span style="font-size: 10px; font-weight: 700; color: #dc2626; background: #fee2e2; padding: 2px 6px; border-radius: 4px; margin-left: 6px;">Out of stock</span>
                      <?php else: ?>
                        <span style="font-size: 10px; font-weight: 600; color: #059669; margin-left: 6px;">(<?= $pStock ?> in stock)</span>
                      <?php endif; ?>
                    </div>
                  </div>
                </label>
              <?php endforeach; ?>
            <?php else: ?>
              <div style="padding: 24px; text-align: center; color: #94a3b8; font-size: 13px;">No other products available in catalog.</div>
            <?php endif; ?>
          </div>
          <p class="form-help-text mt-xs">Maximum 4 products can be selected. Customers will be able to configure options and add them all with 1-click.</p>
        </div>
      </div>


      <!-- 8. Search Engine Listing (SEO) Card -->
      <div class="admin-card">
        <div class="admin-card-header d-flex justify-between align-center">
          <div>
            <h2 class="admin-card-title">Search Engine Listing (SEO)</h2>
            <p class="form-help-text">Optimize search engine snippet for Google search rankings.</p>
          </div>
          <button type="button" id="toggleSeoBtn" class="btn-admin btn-admin-secondary btn-admin-sm">
            <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
              <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
            </svg>
            <span>Edit website SEO</span>
          </button>
        </div>
        <div class="admin-card-body">
          
          <!-- SEO Editable Inputs -->
          <div id="seoFieldsContainer" class="seo-fields-container">
            
            <div class="admin-form-group">
              <label for="seoTitleInput" class="admin-form-label">SEO Meta Title</label>
              <input type="text" id="seoTitleInput" name="seo_title" class="admin-form-input" placeholder="Enter custom SEO title" maxlength="70" value="<?php echo htmlspecialchars($product_data['seo_title']); ?>">
              <div class="char-counter"><span id="seoTitleCount"><?php echo mb_strlen($product_data['seo_title'] ?? ''); ?></span> of 70 characters used</div>
            </div>

            <div class="admin-form-group">
              <label for="seoDescInput" class="admin-form-label">SEO Meta Description</label>
              <textarea id="seoDescInput" name="seo_description" class="admin-form-textarea" rows="3" placeholder="Enter meta description for search engines..." maxlength="320"><?php echo htmlspecialchars($product_data['seo_desc']); ?></textarea>
              <div class="char-counter"><span id="seoDescCount"><?php echo mb_strlen($product_data['seo_desc'] ?? ''); ?></span> of 320 characters used</div>
            </div>

            <div class="admin-form-group">
              <label for="slugInput" class="admin-form-label">URL Handle / Slug</label>
              <div class="input-prefix-container">
                <span class="prefix">.../products/</span>
                <input type="text" id="slugInput" name="slug" placeholder="juice-head-salt-vaporesso-50k" value="<?php echo htmlspecialchars($product_data['slug']); ?>">
              </div>
            </div>

          </div>

          <!-- Live Google Search Preview Card -->
          <div class="seo-preview-box">
            <div class="seo-preview-header">
              <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="2" y1="12" x2="22" y2="12"></line><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path></svg>
              <span>Infinity Vape Shop</span>
            </div>
            <?php
            $initialPreviewTitle = !empty($product_data['seo_title']) ? $product_data['seo_title'] : (!empty($product_data['title']) ? $product_data['title'] : 'Product Title');
            $initialPreviewDesc = !empty($product_data['seo_desc']) ? $product_data['seo_desc'] : (!empty($product_data['short_desc']) ? $product_data['short_desc'] : (!empty($product_data['description']) ? trim(preg_replace('/\s+/', ' ', strip_tags($product_data['description']))) : ''));
            if (mb_strlen($initialPreviewDesc) > 160) {
              $initialPreviewDesc = mb_substr($initialPreviewDesc, 0, 157) . '...';
            }
            if (empty($initialPreviewDesc)) {
              $initialPreviewDesc = 'Product description will appear in search results...';
            }
            ?>
            <div class="seo-preview-url" id="seoPreviewUrl">www.infinityvapeshop.com/products/<?php echo $product_data['slug'] ?: 'product-handle'; ?></div>
            <div class="seo-preview-title" id="seoPreviewTitle"><?php echo htmlspecialchars($initialPreviewTitle); ?></div>
            <div class="seo-preview-desc" id="seoPreviewDesc"><?php echo htmlspecialchars($initialPreviewDesc); ?></div>
          </div>

        </div>
      </div>

    </div>

    <!-- Right Sidebar Column: Status & Organization -->
    <div class="admin-col-side">
      
      <!-- Product Status Card -->
      <div class="admin-card">
        <div class="admin-card-header">
          <h2 class="admin-card-title">Product Status</h2>
        </div>
        <div class="admin-card-body">
          <div class="admin-form-group">
            <select name="status" class="admin-form-select">
              <option value="active" <?php echo ($product_data['status'] === 'active' || $product_data['status'] === 'published') ? 'selected' : ''; ?>>Active (Live on Storefront)</option>
              <option value="draft" <?php echo ($product_data['status'] === 'draft') ? 'selected' : ''; ?>>Draft (Hidden)</option>
              <option value="archived" <?php echo ($product_data['status'] === 'archived') ? 'selected' : ''; ?>>Archived</option>
            </select>
          </div>
          <p class="form-help-text">Active products are instantly available for purchase by 21+ verified customers.</p>
        </div>
      </div>

      <!-- Product Organization Card -->
      <div class="admin-card">
        <div class="admin-card-header">
          <h2 class="admin-card-title">Product Organization</h2>
        </div>
        <div class="admin-card-body">
          
          <?php
          $currentBrandIds = !empty($selected_brand_ids) ? $selected_brand_ids : (!empty($product['brand_id']) ? [(int)$product['brand_id']] : []);
          ?>
          <!-- Brand / Manufacturer Multi-Selector -->
          <div class="admin-form-group">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
              <label class="admin-form-label" style="margin-bottom: 0;">Brands / Manufacturers <span class="required">*</span></label>
              <span id="selectedBrandCountBadgeEdit" style="font-size: 11px; font-weight: 700; color: #082142; background: #e2e8f0; padding: 2px 8px; border-radius: 10px;">0 selected</span>
            </div>
            <p class="form-help-text" style="margin-top: 0; margin-bottom: 8px;">Select one or multiple brands for this product. The first selected brand acts as the primary brand.</p>

            <!-- Quick search filter -->
            <input type="text" id="searchProductBrandsInputEdit" class="admin-form-input" placeholder="Search brands..." style="height: 32px; font-size: 12px; margin-bottom: 8px; padding: 4px 10px;">

            <!-- Scrollable Checkbox List -->
            <div id="productBrandsListEdit" style="max-height: 180px; overflow-y: auto; border: 1px solid var(--border-color, #cbd5e1); border-radius: 6px; padding: 8px 10px; background: #ffffff; display: flex; flex-direction: column; gap: 6px;">
              <?php if (!empty($allBrands)): ?>
                <?php foreach ($allBrands as $brandItem):
                  $bId = (int)($brandItem['id'] ?? 0);
                  $bName = $brandItem['name'] ?? '';
                  $bSlug = $brandItem['slug'] ?? '';
                  $isBrandChecked = in_array($bId, $currentBrandIds, true) || ($bName !== '' && $bName === ($product_data['brand'] ?? ''));
                ?>
                  <label class="product-brand-item" style="display: flex; align-items: center; gap: 8px; font-size: 13px; color: #334155; cursor: pointer; padding: 4px 6px; border-radius: 4px; transition: background 0.15s ease;" onmouseover="this.style.background='#f1f5f9'" onmouseout="this.style.background='transparent'">
                    <input type="checkbox" name="brand_ids[]" value="<?= $bId ?>" data-name="<?= htmlspecialchars($bName) ?>" class="product-brand-checkbox" <?= $isBrandChecked ? 'checked' : '' ?> style="width: 16px; height: 16px; accent-color: #082142; cursor: pointer;">
                    <span style="font-weight: 500;"><?= htmlspecialchars($bName) ?></span>
                    <span style="font-size: 11px; color: #94a3b8; margin-left: auto;"><?= htmlspecialchars($bSlug) ?></span>
                  </label>
                <?php endforeach; ?>
              <?php else: ?>
                <p style="padding: 10px; color: #94a3b8; font-size: 12px; margin: 0; text-align: center;">No brands found.</p>
              <?php endif; ?>
            </div>
            <!-- Primary brand hidden fallback for legacy receivers -->
            <input type="hidden" name="brand" id="primaryBrandFallbackEdit" value="<?= htmlspecialchars($product_data['brand'] ?? '') ?>">
          </div>

          <script>
          document.addEventListener('DOMContentLoaded', function() {
            const brandSearch = document.getElementById('searchProductBrandsInputEdit');
            const brandList = document.getElementById('productBrandsListEdit');
            const brandBadge = document.getElementById('selectedBrandCountBadgeEdit');
            const brandFallback = document.getElementById('primaryBrandFallbackEdit');

            function updateBrandCount() {
              if (!brandList) return;
              const checked = brandList.querySelectorAll('.product-brand-checkbox:checked');
              if (brandBadge) {
                brandBadge.textContent = checked.length + ' selected';
                brandBadge.style.background = checked.length > 0 ? '#dcfce7' : '#e2e8f0';
                brandBadge.style.color = checked.length > 0 ? '#166534' : '#082142';
              }
              if (brandFallback) {
                brandFallback.value = checked.length > 0 ? (checked[0].getAttribute('data-name') || '') : '';
              }
            }

            if (brandList) {
              brandList.querySelectorAll('.product-brand-checkbox').forEach(cb => {
                cb.addEventListener('change', updateBrandCount);
              });
            }

            if (brandSearch && brandList) {
              brandSearch.addEventListener('input', function() {
                const q = this.value.toLowerCase().trim();
                brandList.querySelectorAll('.product-brand-item').forEach(item => {
                  const text = item.textContent.toLowerCase();
                  item.style.display = text.includes(q) ? 'flex' : 'none';
                });
              });
            }

            updateBrandCount();
          });
          </script>

          <?php
          $currentColIds = !empty($selected_collection_ids) ? $selected_collection_ids : (!empty($product['collection_id']) ? [(int)$product['collection_id']] : []);
          ?>
          <!-- Collection / Categories Multi-Selector -->
          <div class="admin-form-group">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
              <label class="admin-form-label" style="margin-bottom: 0;">Collections / Categories <span class="required">*</span></label>
              <span id="selectedColCountBadgeEdit" style="font-size: 11px; font-weight: 700; color: #082142; background: #e2e8f0; padding: 2px 8px; border-radius: 10px;">0 selected</span>
            </div>
            <p class="form-help-text" style="margin-top: 0; margin-bottom: 8px;">Select one or multiple collections for this product (e.g. Disposable Vapes, New Arrivals, Best Sellers).</p>
            
            <!-- Quick search filter -->
            <input type="text" id="searchProductCollectionsInputEdit" class="admin-form-input" placeholder="Search collections..." style="height: 32px; font-size: 12px; margin-bottom: 8px; padding: 4px 10px;">

            <!-- Scrollable Checkbox List -->
            <div id="productCollectionsListEdit" style="max-height: 200px; overflow-y: auto; border: 1px solid var(--border-color, #cbd5e1); border-radius: 6px; padding: 8px 10px; background: #ffffff; display: flex; flex-direction: column; gap: 6px;">
              <?php if (!empty($allCols)): ?>
                <?php foreach ($allCols as $colItem): 
                  $cId = (int)$colItem['id'];
                  $cName = $colItem['name'] ?? '';
                  $cSlug = $colItem['slug'] ?? '';
                  $isChecked = in_array($cId, $currentColIds) || ($cName === ($product_data['collection'] ?? $product_data['category'] ?? ''));
                ?>
                  <label class="product-col-item" style="display: flex; align-items: center; gap: 8px; font-size: 13px; color: #334155; cursor: pointer; padding: 4px 6px; border-radius: 4px; transition: background 0.15s ease;" onmouseover="this.style.background='#f1f5f9'" onmouseout="this.style.background='transparent'">
                    <input type="checkbox" name="collection_ids[]" value="<?= $cId ?>" data-name="<?= htmlspecialchars($cName) ?>" class="product-col-checkbox" <?= $isChecked ? 'checked' : '' ?> style="width: 16px; height: 16px; accent-color: #082142; cursor: pointer;">
                    <span style="font-weight: 500;"><?= htmlspecialchars($cName) ?></span>
                    <span style="font-size: 11px; color: #94a3b8; margin-left: auto;"><?= htmlspecialchars($cSlug) ?></span>
                  </label>
                <?php endforeach; ?>
              <?php else: ?>
                <p style="padding: 10px; color: #94a3b8; font-size: 12px; margin: 0; text-align: center;">No collections found.</p>
              <?php endif; ?>
            </div>
            <!-- Primary collection hidden fallback for legacy receivers -->
            <input type="hidden" name="collection" id="primaryCollectionFallbackEdit" value="<?= htmlspecialchars($product_data['collection'] ?? $product_data['category'] ?? '') ?>">
          </div>

          <script>
          document.addEventListener('DOMContentLoaded', function() {
            const colSearch = document.getElementById('searchProductCollectionsInputEdit');
            const colList = document.getElementById('productCollectionsListEdit');
            const colBadge = document.getElementById('selectedColCountBadgeEdit');
            const fallbackInput = document.getElementById('primaryCollectionFallbackEdit');

            function updateColCount() {
              if (!colList) return;
              const checked = colList.querySelectorAll('.product-col-checkbox:checked');
              if (colBadge) {
                colBadge.textContent = checked.length + ' selected';
                colBadge.style.background = checked.length > 0 ? '#dcfce7' : '#e2e8f0';
                colBadge.style.color = checked.length > 0 ? '#166534' : '#082142';
              }
              if (fallbackInput && checked.length > 0) {
                fallbackInput.value = checked[0].getAttribute('data-name') || '';
              } else if (fallbackInput) {
                fallbackInput.value = '';
              }
            }

            if (colList) {
              colList.querySelectorAll('.product-col-checkbox').forEach(cb => {
                cb.addEventListener('change', updateColCount);
              });
            }

            if (colSearch && colList) {
              colSearch.addEventListener('input', function() {
                const q = this.value.toLowerCase().trim();
                colList.querySelectorAll('.product-col-item').forEach(item => {
                  const text = item.textContent.toLowerCase();
                  item.style.display = text.includes(q) ? 'flex' : 'none';
                });
              });
            }

            updateColCount();
          });
          </script>

          <!-- Product Tags with Chips -->
          <div class="admin-form-group mb-0">
            <label for="tagInputField" class="admin-form-label">Product Tags</label>
            <input type="text" id="tagInputField" class="admin-form-input" placeholder="Type tag &amp; press Enter (e.g. Salt Nic, 50mg, Best Seller)...">
            <div class="selected-tags" id="tagsContainer">
              <?php if (!empty($product_data['tags'])): ?>
                <?php foreach ($product_data['tags'] as $t): ?>
                  <span class="tag-chip">
                    <span><?php echo htmlspecialchars($t); ?></span>
                    <button type="button" class="tag-chip-remove" title="Remove tag">&times;</button>
                  </span>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>
          </div>

        </div>
      </div>

    </div>

  </div>

  <!-- Bottom Actions Bar -->
  <div class="form-actions-bar">
    <div class="d-flex align-center gap-md">
      <a href="<?= url('admin/products') ?>" class="btn-admin btn-admin-secondary">Discard</a>
      <button type="submit" class="btn-admin btn-admin-primary">
        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <polyline points="20 6 9 17 4 12"></polyline>
        </svg>
        <span>Save Changes</span>
      </button>
    </div>
  </div>
</form>

<!-- Bulk Edit Variants Modal -->
<div class="admin-modal-overlay" id="bulkEditModal">
  <div class="admin-modal-dialog">
    <div class="admin-modal-header">
      <h3 class="admin-modal-title">Bulk Edit Variant Prices &amp; Stock</h3>
      <button type="button" class="admin-modal-close btn-close-modal" aria-label="Close Modal">&times;</button>
    </div>
    <div class="admin-modal-body">
      <p class="modal-desc-text">Apply a unified selling price and inventory stock count across all active combinations.</p>
      
      <div class="admin-form-group">
        <label for="bulkPriceInput" class="admin-form-label">Apply Price ($)</label>
        <div class="input-prefix-container">
          <span class="prefix">$</span>
          <input type="number" id="bulkPriceInput" placeholder="29.99" step="0.01">
        </div>
      </div>

      <div class="admin-form-group">
        <label for="bulkStockInput" class="admin-form-label">Apply Stock Quantity</label>
        <input type="number" id="bulkStockInput" class="admin-form-input" placeholder="50">
      </div>
    </div>
    <div class="admin-modal-footer">
      <button type="button" class="btn-admin btn-admin-secondary btn-close-modal">Cancel</button>
      <button type="button" class="btn-admin btn-admin-primary" id="applyBulkEdit">Apply to All Variants</button>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const toggle = document.getElementById('bundleBannerActiveCheckbox');
  const wrap = document.getElementById('bundleBannerConfigWrap');
  const fileInput = document.getElementById('bundleBannerFileInput');
  const previewBox = document.getElementById('bundleBannerPreviewBox');
  const previewImg = document.getElementById('bundleBannerPreviewImg');
  const removeBtn = document.getElementById('btnRemoveBundleBanner');
  const removeInput = document.getElementById('removeBundleBannerInput');

  if (toggle && wrap) {
    toggle.addEventListener('change', function() {
      wrap.style.display = this.checked ? 'block' : 'none';
    });
  }

  if (fileInput && previewBox && previewImg) {
    fileInput.addEventListener('change', function() {
      const file = this.files && this.files[0];
      if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
          previewImg.src = e.target.result;
          previewBox.style.display = 'block';
          if (removeInput) removeInput.value = '0';
        };
        reader.readAsDataURL(file);
      }
    });
  }

  if (removeBtn) {
    removeBtn.addEventListener('click', function(e) {
      e.preventDefault();
      if (fileInput) fileInput.value = '';
      if (previewImg) previewImg.src = '';
      if (previewBox) previewBox.style.display = 'none';
      if (removeInput) removeInput.value = '1';
    });
  }

  // --- Dynamic Product FAQs Manager ---
  const faqContainer = document.getElementById('productFaqsContainer');
  const addFaqBtn = document.getElementById('btnAddFaqRow');
  const emptyFaqsNotice = document.getElementById('emptyFaqsNotice');
  let faqCount = <?= !empty($prodFaqs) ? count($prodFaqs) : 0 ?>;

  function updateFaqBadges() {
    const items = faqContainer.querySelectorAll('.prod-faq-item-card');
    if (items.length === 0) {
      if (emptyFaqsNotice) emptyFaqsNotice.style.display = 'block';
    } else {
      if (emptyFaqsNotice) emptyFaqsNotice.style.display = 'none';
      items.forEach((item, idx) => {
        const badge = item.querySelector('.faq-row-badge');
        if (badge) badge.textContent = 'FAQ #' + (idx + 1);
      });
    }
  }

  // Bind remove listener to existing pre-rendered cards
  faqContainer.querySelectorAll('.prod-faq-item-card').forEach(function(card) {
    const rmBtn = card.querySelector('.btn-remove-faq');
    if (rmBtn) {
      rmBtn.addEventListener('click', function() {
        card.remove();
        updateFaqBadges();
      });
    }
  });

  function addFaqRow(question = '', answer = '') {
    const index = faqCount++;
    const row = document.createElement('div');
    row.className = 'prod-faq-item-card';
    row.style.cssText = 'border: 1px solid var(--border-color); border-radius: 8px; padding: 16px; background: #fff; margin-bottom: 14px; position: relative; box-shadow: 0 1px 3px rgba(0,0,0,0.02);';
    row.innerHTML = `
      <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
        <span class="faq-row-badge" style="font-size: 12px; font-weight: 700; color: var(--color-primary-navy); background: #f1f5f9; padding: 3px 8px; border-radius: 4px;">FAQ #${faqContainer.children.length + 1}</span>
        <button type="button" class="btn-remove-faq" title="Delete question" style="border: none; background: none; color: #ef4444; cursor: pointer; display: flex; align-items: center; gap: 4px; font-size: 12px; font-weight: 600;">
          <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
          Remove
        </button>
      </div>
      <div class="admin-form-group" style="margin-bottom: 10px;">
        <label class="admin-form-label" style="font-size: 13px;">Question</label>
        <input type="text" name="faqs[${index}][question]" class="admin-form-input" placeholder="e.g. How many puffs does this device deliver?" value="${question.replace(/"/g, '&quot;')}" required>
      </div>
      <div class="admin-form-group" style="margin-bottom: 0;">
        <label class="admin-form-label" style="font-size: 13px;">Answer</label>
        <textarea name="faqs[${index}][answer]" class="admin-form-textarea" rows="2" placeholder="e.g. Up to 15,000 puffs depending on draw duration..." required>${answer}</textarea>
      </div>
    `;

    row.querySelector('.btn-remove-faq').addEventListener('click', function() {
      row.remove();
      updateFaqBadges();
    });

    faqContainer.appendChild(row);
    updateFaqBadges();
  }

  if (addFaqBtn) {
    addFaqBtn.addEventListener('click', function(e) {
      e.preventDefault();
      addFaqRow('', '');
    });
  }

  updateFaqBadges();

  // --- Frequently Bought Together (FBT) Selector Logic ---
  const fbtCheckboxes = document.querySelectorAll('.fbt-checkbox');
  const fbtCounter = document.getElementById('fbtSelectedCount');
  const MAX_FBT = 4;

  function updateFbtState() {
    const checked = document.querySelectorAll('.fbt-checkbox:checked');
    const count = checked.length;
    if (fbtCounter) fbtCounter.textContent = count;

    fbtCheckboxes.forEach(cb => {
      const row = cb.closest('.fbt-product-row');
      if (cb.checked) {
        if (row) row.style.backgroundColor = '#fdfbf7';
        cb.disabled = false;
        if (row) {
          row.style.opacity = '1';
          row.style.cursor = 'pointer';
        }
      } else {
        if (row) row.style.backgroundColor = '';
        if (count >= MAX_FBT) {
          cb.disabled = true;
          if (row) {
            row.style.opacity = '0.45';
            row.style.cursor = 'not-allowed';
          }
        } else {
          cb.disabled = false;
          if (row) {
            row.style.opacity = '1';
            row.style.cursor = 'pointer';
          }
        }
      }
    });
  }

  fbtCheckboxes.forEach(cb => {
    cb.addEventListener('change', function() {
      const checked = document.querySelectorAll('.fbt-checkbox:checked');
      if (checked.length > MAX_FBT) {
        this.checked = false;
        alert('You can select a maximum of 4 products for Frequently Bought Together.');
      }
      updateFbtState();
    });
  });

  const fbtSearch = document.getElementById('fbtSearchInput');
  if (fbtSearch) {
    fbtSearch.addEventListener('input', function() {
      const q = this.value.trim().toLowerCase();
      document.querySelectorAll('.fbt-product-row').forEach(row => {
        const searchTxt = row.getAttribute('data-search') || '';
        row.style.display = (q === '' || searchTxt.includes(q)) ? 'flex' : 'none';
      });
    });
  }

  updateFbtState();
});
window.APP_BASE_URL = <?= json_encode(base_url()) ?>;
</script>

<?php
include dirname(__DIR__) . '/includes/footer.php';
?>
