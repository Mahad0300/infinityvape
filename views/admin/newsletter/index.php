<?php
$page_title = 'Newsletter Subscribers';
$current_admin_page = 'newsletter';
include dirname(__DIR__) . '/includes/header.php';
?>

<!-- Title & Action Bar -->
<div class="page-title-bar">
  <div class="page-heading-group">
    <h1>Newsletter Subscribers</h1>
    <p class="page-subtitle">Manage footer newsletter signups and export subscriber emails.</p>
  </div>
  <div class="page-actions-group">
    <a href="<?= url('admin/newsletter/export') ?>" class="btn-admin btn-admin-primary">
      <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
        <polyline points="7 10 12 15 17 10"></polyline>
        <line x1="12" y1="15" x2="12" y2="3"></line>
      </svg>
      <span>Export CSV</span>
    </a>
  </div>
</div>

<!-- Top Metrics / KPI Cards -->
<div class="admin-stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 16px; margin-bottom: 24px;">
  <div class="admin-card" style="padding: 20px; border-radius: 12px; display: flex; align-items: center; gap: 16px;">
    <div style="width: 48px; height: 48px; border-radius: 10px; background: #eff6ff; color: #2563eb; display: flex; align-items: center; justify-content: center;">
      <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
        <polyline points="22,6 12,13 2,6"></polyline>
      </svg>
    </div>
    <div>
      <div style="font-size: 0.82rem; font-weight: 600; color: #64748b; text-transform: uppercase;">Total Subscribers</div>
      <div style="font-size: 1.6rem; font-weight: 800; color: #0f172a;"><?= number_format($metrics['total'] ?? 0) ?></div>
    </div>
  </div>

  <div class="admin-card" style="padding: 20px; border-radius: 12px; display: flex; align-items: center; gap: 16px;">
    <div style="width: 48px; height: 48px; border-radius: 10px; background: #ecfdf5; color: #10b981; display: flex; align-items: center; justify-content: center;">
      <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
        <polyline points="22 4 12 14.01 9 11.01"></polyline>
      </svg>
    </div>
    <div>
      <div style="font-size: 0.82rem; font-weight: 600; color: #64748b; text-transform: uppercase;">Active</div>
      <div style="font-size: 1.6rem; font-weight: 800; color: #10b981;"><?= number_format($metrics['active'] ?? 0) ?></div>
    </div>
  </div>

  <div class="admin-card" style="padding: 20px; border-radius: 12px; display: flex; align-items: center; gap: 16px;">
    <div style="width: 48px; height: 48px; border-radius: 10px; background: #fffbeb; color: #f59e0b; display: flex; align-items: center; justify-content: center;">
      <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2">
        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
        <line x1="16" y1="2" x2="16" y2="6"></line>
        <line x1="8" y1="2" x2="8" y2="6"></line>
        <line x1="3" y1="10" x2="21" y2="10"></line>
      </svg>
    </div>
    <div>
      <div style="font-size: 0.82rem; font-weight: 600; color: #64748b; text-transform: uppercase;">This Month</div>
      <div style="font-size: 1.6rem; font-weight: 800; color: #0f172a;"><?= number_format($metrics['this_month'] ?? 0) ?></div>
    </div>
  </div>

  <div class="admin-card" style="padding: 20px; border-radius: 12px; display: flex; align-items: center; gap: 16px;">
    <div style="width: 48px; height: 48px; border-radius: 10px; background: #faf5ff; color: #9333ea; display: flex; align-items: center; justify-content: center;">
      <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2">
        <line x1="22" y1="2" x2="11" y2="13"></line>
        <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
      </svg>
    </div>
    <div>
      <div style="font-size: 0.82rem; font-weight: 600; color: #64748b; text-transform: uppercase;">Welcome Email Sent</div>
      <div style="font-size: 1.6rem; font-weight: 800; color: #0f172a;"><?= number_format($metrics['welcome_sent'] ?? 0) ?></div>
    </div>
  </div>
</div>

<!-- Search & Filter Bar -->
<div class="admin-card" style="padding: 16px 20px; border-radius: 12px; margin-bottom: 20px;">
  <form method="GET" action="<?= url('admin/newsletter') ?>" style="display: flex; gap: 12px; flex-wrap: wrap; align-items: center;">
    <input type="text" name="search" class="admin-form-input" placeholder="Search by email address..." value="<?= htmlspecialchars($filters['search'] ?? '') ?>" style="flex: 1; min-width: 220px;">
    <select name="status" class="admin-form-select" style="width: 170px;">
      <option value="">All Statuses</option>
      <option value="active" <?= ($filters['status'] ?? '') === 'active' ? 'selected' : '' ?>>Active</option>
      <option value="unsubscribed" <?= ($filters['status'] ?? '') === 'unsubscribed' ? 'selected' : '' ?>>Unsubscribed</option>
    </select>
    <button type="submit" class="btn-admin btn-admin-secondary">Filter</button>
    <?php if (!empty($filters['search']) || !empty($filters['status'])): ?>
      <a href="<?= url('admin/newsletter') ?>" class="btn-admin btn-admin-secondary">Reset</a>
    <?php endif; ?>
  </form>
</div>

<!-- Subscribers Table -->
<div class="admin-card" style="border-radius: 12px; overflow: hidden;">
  <div class="admin-card-header">
    <h2 class="admin-card-title">All Subscribers (<?= count($subscribers ?? []) ?>)</h2>
  </div>
  <div class="admin-card-body p-0">
    <div class="table-responsive">
      <table class="admin-table">
        <thead>
          <tr>
            <th>#</th>
            <th>Email Address</th>
            <th>Status</th>
            <th>Welcome Email</th>
            <th>Subscribed Date</th>
            <th class="text-right">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!empty($subscribers)): ?>
            <?php foreach ($subscribers as $sub): ?>
              <tr>
                <td>#<?= (int)$sub['id'] ?></td>
                <td><strong><?= htmlspecialchars($sub['email']) ?></strong></td>
                <td>
                  <?php if (($sub['status'] ?? 'active') === 'active'): ?>
                    <span class="badge badge-success">Active</span>
                  <?php else: ?>
                    <span class="badge badge-secondary">Unsubscribed</span>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if (!empty($sub['welcome_email_sent'])): ?>
                    <span class="badge badge-success">Sent</span>
                  <?php else: ?>
                    <span class="badge badge-warning">Pending</span>
                  <?php endif; ?>
                </td>
                <td><?= !empty($sub['created_at']) ? date('M d, Y h:i A', strtotime($sub['created_at'])) : '-' ?></td>
                <td class="text-right">
                  <form method="POST" action="<?= url('admin/newsletter/delete') ?>" style="display: inline;" onsubmit="return confirm('Remove this subscriber?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int)$sub['id'] ?>">
                    <button type="submit" class="btn-icon-only text-danger" title="Delete Subscriber" style="color: #ef4444;">
                      <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="3 6 5 6 21 6"></polyline>
                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                      </svg>
                    </button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr>
              <td colspan="6" class="text-center" style="padding: 40px 20px; color: #64748b;">
                No newsletter subscribers found yet.
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
