<?php
$page_title = 'Edit Blog Post | Vape Store Admin';
$current_admin_page = 'blogs';
$post = $post ?? [];
$categories = $categories ?? [];
$products = $products ?? [];
$faqs = $faqs ?? [];
$error = $error ?? '';
include dirname(__DIR__) . '/includes/header.php';
?>

<form action="<?= url('admin/blogs/update') ?>" method="POST" enctype="multipart/form-data" id="blogPostForm">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= $post['id'] ?>">

  <!-- Title & Action Bar -->
  <div class="page-title-bar">
    <div class="page-heading-group" style="display: flex; align-items: center; gap: 14px;">
      <a href="<?= url('admin/blogs') ?>" class="btn-action-icon" title="Back to blogs">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <line x1="19" y1="12" x2="5" y2="12"></line>
          <polyline points="12 19 5 12 12 5"></polyline>
        </svg>
      </a>
      <div>
        <h1 style="margin: 0;">Edit Blog Post</h1>
        <p class="page-subtitle" style="margin: 0;">Editing: <?= e($post['title']) ?></p>
      </div>
    </div>
    <div class="page-actions-group">
      <a href="<?= url('admin/blogs') ?>" class="btn-admin btn-admin-outline">Discard</a>
      <button type="submit" class="btn-admin btn-admin-primary">Update Blog Post</button>
    </div>
  </div>

  <?php if (!empty($success)): ?>
  <div class="admin-alert admin-alert-success mb-lg">
    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2">
      <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
      <polyline points="22 4 12 14.01 9 11.01"></polyline>
    </svg>
    <span><?= e($success) ?></span>
  </div>
  <?php endif; ?>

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

  <!-- Two-Column Form Layout -->
  <div class="admin-form-grid" style="display: grid; grid-template-columns: 2fr 1fr; gap: 24px; align-items: start;">
    
    <!-- LEFT MAIN COLUMN -->
    <div class="form-main-col" style="display: flex; flex-direction: column; gap: 24px;">
      
      <!-- Card: Blog Title -->
      <div class="admin-card">
        <div class="admin-card-body">
          <div class="admin-form-group mb-0">
            <label class="admin-form-label" style="font-weight: 700; font-size: 14px;">Blog Title <span style="color:#ef4444;">*</span></label>
            <input 
              type="text" 
              name="title" 
              id="blogTitleInput" 
              class="admin-form-input" 
              value="<?= e($post['title']) ?>"
              required
              style="font-size: 16px; padding: 12px 14px;"
            >
          </div>
        </div>
      </div>

      <!-- Card: Modular Article Sections Builder -->
      <div class="admin-card blog-sections-card" id="blogSectionsCard">
        <div class="admin-card-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
          <div>
            <h2 class="admin-card-title">Article Content &amp; Sections</h2>
            <p class="form-help-text">Build your blog with modular sections. Add rich text write-ups or inline product spotlights in any order.</p>
          </div>
          <div class="section-top-actions" style="display: flex; gap: 8px;">
            <button type="button" class="btn-admin btn-admin-secondary btn-admin-sm btn-add-richtext-top">
              <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="12" y1="5" x2="12" y2="19"></line>
                <line x1="5" y1="12" x2="19" y2="12"></line>
              </svg>
              <span>+ Add Text Block</span>
            </button>
            <button type="button" class="btn-admin btn-admin-secondary btn-admin-sm btn-add-showcase-top">
              <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect>
                <line x1="8" y1="21" x2="16" y2="21"></line>
                <line x1="12" y1="17" x2="12" y2="21"></line>
              </svg>
              <span>+ Add Product Showcase</span>
            </button>
          </div>
        </div>
        <div class="admin-card-body" style="padding: 16px 20px;">
          <!-- Sections List Container -->
          <div id="blogSectionsContainer" class="blog-sections-container">
            <!-- Dynamic section items inserted here by JS -->
          </div>

          <!-- Bottom Add Section Banner -->
          <div class="blog-add-section-toolbar">
            <span class="add-section-prompt">Choose next block to add:</span>
            <div class="add-section-buttons">
              <button type="button" class="btn-add-section-card btn-add-richtext">
                <div class="add-sec-icon text-icon">
                  <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
                </div>
                <div class="add-sec-info">
                  <strong>+ Rich Text Content</strong>
                  <span>Headings, paragraphs, bold, lists &amp; links</span>
                </div>
              </button>
              <button type="button" class="btn-add-section-card btn-add-showcase">
                <div class="add-sec-icon prod-icon">
                  <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
                </div>
                <div class="add-sec-info">
                  <strong>+ Product Showcase</strong>
                  <span>Spotlight (1 product) or Comparison (Max 2)</span>
                </div>
              </button>
            </div>
          </div>

          <!-- Hidden master compiled content textarea -->
          <textarea name="content" id="blogContentInput" style="display:none;"><?= htmlspecialchars($post['content'] ?? '') ?></textarea>
        </div>
      </div>

      <!-- Frequently Asked Questions (FAQs Builder) -->
      <?php $faqs = $faqs ?? []; ?>
      <div class="admin-card">
        <div class="admin-card-header" style="display: flex; justify-content: space-between; align-items: center;">
          <div>
            <h2 class="admin-card-title">Frequently Asked Questions</h2>
            <p class="form-help-text" style="margin-top: 4px;">Optional FAQs displayed as an accordion at the bottom of this blog article.</p>
          </div>
          <button type="button" class="btn-admin btn-admin-secondary" id="btnAddBlogFaqRow" style="padding: 7px 14px; font-size: 13px; display: inline-flex; align-items: center; gap: 6px;">
            <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
              <line x1="12" y1="5" x2="12" y2="19"></line>
              <line x1="5" y1="12" x2="19" y2="12"></line>
            </svg>
            <span>Add FAQ</span>
          </button>
        </div>
        <div class="admin-card-body">
          <div id="blogFaqsContainer">
            <?php if (!empty($faqs)): ?>
              <?php foreach ($faqs as $fIndex => $faq): ?>
                <div class="blog-faq-item-card" style="border: 1px solid var(--border-color, #e2e8f0); border-radius: 8px; padding: 16px; background: #fff; margin-bottom: 14px;">
                  <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                    <span class="faq-row-badge" style="font-size: 12px; font-weight: 700; color: #082142; background: #f1f5f9; padding: 3px 8px; border-radius: 4px;">FAQ #<?= $fIndex + 1 ?></span>
                    <button type="button" class="btn-remove-blog-faq" style="border: none; background: none; color: #ef4444; cursor: pointer; font-size: 12px; font-weight: 600;">Remove</button>
                  </div>
                  <div class="admin-form-group" style="margin-bottom: 10px;">
                    <label class="admin-form-label" style="font-size: 13px;">Question</label>
                    <input type="text" name="faqs[<?= $fIndex ?>][question]" class="admin-form-input faq-q-input" placeholder="e.g. How long does a disposable vape last?" value="<?= htmlspecialchars($faq['question'] ?? '') ?>" required>
                  </div>
                  <div class="admin-form-group" style="margin-bottom: 0;">
                    <label class="admin-form-label" style="font-size: 13px;">Answer</label>
                    <textarea name="faqs[<?= $fIndex ?>][answer]" class="admin-form-textarea faq-a-input" rows="2" placeholder="Write a concise, helpful answer..." required><?= htmlspecialchars($faq['answer'] ?? '') ?></textarea>
                  </div>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
          <div id="emptyBlogFaqsNotice" style="<?= !empty($faqs) ? 'display: none;' : 'display: block;' ?> padding: 28px 20px; text-align: center; border: 1px dashed var(--border-color, #e2e8f0); border-radius: 8px; background: #fafbfc;">
            <p style="font-weight: 600; color: #475569; margin: 0 0 4px 0; font-size: 14px;">No FAQs added yet</p>
            <p style="font-size: 13px; color: #94a3b8; margin: 0;">Click "Add FAQ" above to add a question and answer for this blog post.</p>
          </div>
        </div>
      </div>
      <script>
      (function() {
        var container = document.getElementById('blogFaqsContainer');
        var emptyNotice = document.getElementById('emptyBlogFaqsNotice');
        var addBtn = document.getElementById('btnAddBlogFaqRow');
        if (!container || !addBtn) return;
        function reindex() {
          var cards = container.querySelectorAll('.blog-faq-item-card');
          cards.forEach(function(card, idx) {
            var badge = card.querySelector('.faq-row-badge');
            if (badge) badge.textContent = 'FAQ #' + (idx + 1);
            var qInput = card.querySelector('.faq-q-input');
            var aInput = card.querySelector('.faq-a-input');
            if (qInput) qInput.name = 'faqs[' + idx + '][question]';
            if (aInput) aInput.name = 'faqs[' + idx + '][answer]';
          });
          if (emptyNotice) emptyNotice.style.display = cards.length === 0 ? 'block' : 'none';
        }
        container.addEventListener('click', function(e) {
          var btn = e.target.closest('.btn-remove-blog-faq');
          if (btn) {
            var card = btn.closest('.blog-faq-item-card');
            if (card) card.remove();
            reindex();
          }
        });
        addBtn.addEventListener('click', function() {
          var idx = container.querySelectorAll('.blog-faq-item-card').length;
          var div = document.createElement('div');
          div.className = 'blog-faq-item-card';
          div.style.cssText = 'border: 1px solid var(--border-color, #e2e8f0); border-radius: 8px; padding: 16px; background: #fff; margin-bottom: 14px;';
          div.innerHTML =
            '<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">' +
              '<span class="faq-row-badge" style="font-size:12px;font-weight:700;color:#082142;background:#f1f5f9;padding:3px 8px;border-radius:4px;">FAQ #' + (idx + 1) + '</span>' +
              '<button type="button" class="btn-remove-blog-faq" style="border:none;background:none;color:#ef4444;cursor:pointer;font-size:12px;font-weight:600;">Remove</button>' +
            '</div>' +
            '<div class="admin-form-group" style="margin-bottom:10px;">' +
              '<label class="admin-form-label" style="font-size:13px;">Question</label>' +
              '<input type="text" name="faqs[' + idx + '][question]" class="admin-form-input faq-q-input" placeholder="e.g. How long does a disposable vape last?" required>' +
            '</div>' +
            '<div class="admin-form-group" style="margin-bottom:0;">' +
              '<label class="admin-form-label" style="font-size:13px;">Answer</label>' +
              '<textarea name="faqs[' + idx + '][answer]" class="admin-form-textarea faq-a-input" rows="2" placeholder="Write a concise, helpful answer..." required></textarea>' +
            '</div>';
          container.appendChild(div);
          reindex();
        });
      })();
      </script>

      <!-- Card: Search Engine Listing (SEO) -->
      <div class="admin-card">
        <div class="admin-card-header d-flex justify-between align-center">
          <div>
            <h2 class="admin-card-title">Search Engine Listing (SEO)</h2>
            <p class="form-help-text">Optimize title, meta description, and URL handle for Google search ranking.</p>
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
          <div id="seoFieldsContainer" class="seo-fields-container active">
            
            <div class="admin-form-group">
              <label for="seoTitleInput" class="admin-form-label">SEO Meta Title</label>
              <input type="text" name="seo_title" id="seoTitleInput" class="admin-form-input" value="<?= e($post['meta_title'] ?? '') ?>" placeholder="Enter custom SEO title" maxlength="70">
              <div class="char-counter"><span id="seoTitleCount"><?= mb_strlen($post['meta_title'] ?? '') ?></span> of 70 characters used</div>
            </div>

            <div class="admin-form-group">
              <label for="seoDescInput" class="admin-form-label">SEO Meta Description</label>
              <textarea name="seo_description" id="seoDescInput" class="admin-form-textarea" rows="3" placeholder="Enter meta description for search engines..." maxlength="320"><?= e($post['meta_desc'] ?? '') ?></textarea>
              <div class="char-counter"><span id="seoDescCount"><?= mb_strlen($post['meta_desc'] ?? '') ?></span> of 320 characters used</div>
            </div>

            <div class="admin-form-group mb-0">
              <label for="blogSlugInput" class="admin-form-label">URL Handle / Slug</label>
              <div class="input-prefix-container">
                <span class="prefix">.../</span>
                <input type="text" name="slug" id="blogSlugInput" value="<?= e($post['slug']) ?>">
              </div>
              <p class="form-help-text mt-xs">Unique lowercase letters, numbers, and hyphens only.</p>
            </div>

          </div>

          <!-- Live Google Search Preview Card -->
          <div class="seo-preview-box">
            <div class="seo-preview-header">
              <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="2" y1="12" x2="22" y2="12"></line><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path></svg>
              <span>Infinity Vape Shop</span>
            </div>
            <div class="seo-preview-url" id="previewUrl">www.infinityvapeshop.com/<span id="previewSlug"><?= e($post['slug']) ?></span></div>
            <div class="seo-preview-title" id="previewTitle"><?= e($post['meta_title'] ?: $post['title']) ?></div>
            <div class="seo-preview-desc" id="previewDesc"><?= e($post['meta_desc'] ?: ($post['excerpt'] ?: 'Add a meta description to see live preview...')) ?></div>
          </div>

        </div>
      </div>

    </div>

    <!-- RIGHT SIDEBAR COLUMN -->
    <div class="form-sidebar-col" style="display: flex; flex-direction: column; gap: 20px;">
      
      <!-- Visibility Card -->
      <div class="admin-card" style="padding: 20px;">
        <h4 style="font-size: 14px; font-weight: 700; margin: 0 0 12px 0;">Publishing Visibility</h4>
        <select name="status" class="admin-form-select" style="width: 100%;">
          <option value="active" <?= $post['is_active'] ? 'selected' : '' ?>>Visible (Published)</option>
          <option value="hidden" <?= !$post['is_active'] ? 'selected' : '' ?>>Hidden (Draft)</option>
        </select>
        <small style="color: #94a3b8; font-size: 12px; margin-top: 6px; display: block;">Visible articles appear on the storefront and blog roll.</small>
      </div>

      <!-- Category Card -->
      <div class="admin-card" style="padding: 20px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
          <h4 style="font-size: 14px; font-weight: 700; margin: 0;">Blog Categories</h4>
          <a href="<?= url('admin/blog-categories') ?>" target="_blank" style="font-size: 12px; color: #5c56e8; text-decoration: none; font-weight: 600;">+ Manage</a>
        </div>
        <p style="color: #64748b; font-size: 12px; margin: 0 0 10px 0;">Select one or multiple categories for this article:</p>
        <?php 
          $selectedCatIds = !empty($post['category_ids']) ? $post['category_ids'] : array_filter(array_map('intval', explode(',', (string)($post['category_id'] ?? ''))));
        ?>
        <div class="category-checkbox-list" style="display: flex; flex-direction: column; gap: 8px; max-height: 220px; overflow-y: auto; padding-right: 4px;">
          <?php foreach ($categories as $cat): ?>
            <label style="display: flex; align-items: center; gap: 8px; font-size: 13px; color: #334155; cursor: pointer; user-select: none;">
              <input type="checkbox" name="category_ids[]" value="<?= $cat['id'] ?>" <?= in_array((int)$cat['id'], $selectedCatIds) ? 'checked' : '' ?> style="width: 16px; height: 16px; accent-color: #5c56e8; cursor: pointer;">
              <span><?= e($cat['name']) ?></span>
            </label>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Featured Image Card -->
      <div class="admin-card" style="padding: 20px;">
        <h4 style="font-size: 14px; font-weight: 700; margin: 0 0 12px 0;">Featured Image</h4>
        <input type="hidden" name="existing_featured_image" value="<?= e($post['featured_image_url'] ?? '') ?>">
        <div class="admin-form-group">
          <label class="admin-form-label" style="font-size: 12px; margin-bottom: 6px; display: block;">Change Image File</label>
          <input 
            type="file" 
            name="featured_image" 
            id="featuredImageInput" 
            class="admin-form-input" 
            accept="image/*"
            style="padding: 8px 12px; cursor: pointer;"
          >
        </div>
        <?php
          $currCover = !empty($post['featured_image_url']) ? $post['featured_image_url'] : 'assets/images/no-image.svg';
          if (!preg_match('~^(https?://|//|#)~i', $currCover)) {
              $currCover = url($currCover);
          }
        ?>
        <!-- Live Preview Thumbnail -->
        <div style="width: 100%; height: 160px; border-radius: 8px; overflow: hidden; background: #f8fafc; border: 1px solid #e2e8f0; position: relative; margin-top: 10px;">
          <img 
            id="featuredImagePreview" 
            src="<?= e($currCover) ?>" 
            data-default-src="<?= e($currCover) ?>"
            alt="Preview" 
            style="width: 100%; height: 100%; object-fit: cover;"
            onerror="this.onerror=null;this.src='<?= url('assets/images/no-image.svg') ?>';"
          >
        </div>
        <small style="color: #94a3b8; font-size: 12px; margin-top: 6px; display: block;">Supports JPG, PNG, WEBP, AVIF. Leave empty to keep existing image.</small>
      </div>

      <!-- Excerpt Card -->
      <div class="admin-card" style="padding: 20px;">
        <h4 style="font-size: 14px; font-weight: 700; margin: 0 0 12px 0;">Excerpt (Summary)</h4>
        <textarea 
          name="excerpt" 
          id="excerptInput" 
          class="admin-form-textarea" 
          rows="4" 
        ><?= e($post['excerpt'] ?? '') ?></textarea>
        <small style="color: #94a3b8; font-size: 12px; margin-top: 6px; display: block;">This summary appears on the homepage blog cards.</small>
      </div>

    </div>

  </div>

  <!-- Sticky Bottom Save Bar -->
  <div class="admin-sticky-actions-bar" style="position: sticky; bottom: 0; background: #ffffff; border-top: 1px solid #e2e8f0; padding: 14px 28px; margin: 32px -32px -32px -32px; display: flex; justify-content: space-between; align-items: center; z-index: 10; box-shadow: 0 -4px 16px rgba(15, 23, 42, 0.04);">
    <a href="<?= url('admin/blogs') ?>" class="btn-admin btn-admin-outline">Discard</a>
    <button type="submit" class="btn-admin btn-admin-primary" style="padding: 0 24px;">Update Blog Post</button>
  </div>
</form>

<script>
  window.AVAILABLE_PRODUCTS = <?= json_encode($products ?? []) ?>;
  window.APP_URL = "<?= rtrim(url(), '/') ?>";
</script>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
