<?php
$currentUri = '/' . trim(strtok($_SERVER['REQUEST_URI'],'?'), '/');
function navActive(string $prefix): string {
    global $currentUri;
    return str_starts_with($currentUri, $prefix) ? 'active' : '';
}
?>
<aside class="sidebar" id="sidebar">
  <div class="sidebar-header">
    <div class="sidebar-logo">
      <div class="sidebar-logo-icon">
        <i class="bi bi-droplet-fill"></i>
      </div>
      <div class="sidebar-logo-text">
        <span class="sidebar-logo-name">الحمزي</span>
        <span class="sidebar-logo-sub">Water ERP</span>
      </div>
    </div>
    <button class="sidebar-toggle" id="sidebarToggle" title="طي القائمة">
      <i class="bi bi-layout-sidebar-reverse"></i>
    </button>
  </div>

  <nav class="sidebar-nav">

    <div class="nav-group">
      <a href="/dashboard" class="nav-item <?= navActive('/dashboard') ?>">
        <i class="bi bi-speedometer2"></i>
        <span>لوحة التحكم</span>
      </a>
    </div>

    <div class="nav-section-label">العمليات</div>
    <div class="nav-group">
      <a href="/trips" class="nav-item <?= navActive('/trips') ?>">
        <i class="bi bi-truck"></i>
        <span>الحملات والرحلات</span>
        <?php
          $openCount = \Database::fetchValue("SELECT COUNT(*) FROM trips WHERE status='Open'");
          if($openCount > 0): ?>
          <span class="nav-badge"><?= $openCount ?></span>
        <?php endif; ?>
      </a>
      <a href="/settlements" class="nav-item <?= navActive('/settlements') ?>">
        <i class="bi bi-cash-coin"></i>
        <span>تسديد الديون</span>
      </a>
      <a href="/expenses" class="nav-item <?= navActive('/expenses') ?>">
        <i class="bi bi-receipt-cutoff"></i>
        <span>المصروفات</span>
      </a>
    </div>

    <div class="nav-section-label">الموارد والأصول</div>
    <div class="nav-group">
      <a href="/drivers" class="nav-item <?= navActive('/drivers') ?>">
        <i class="bi bi-person-badge"></i>
        <span>السائقون</span>
      </a>
      <a href="/trucks" class="nav-item <?= navActive('/trucks') ?>">
        <i class="bi bi-truck-front"></i>
        <span>الناقلات (الوايتات)</span>
      </a>
      <a href="/customers" class="nav-item <?= navActive('/customers') ?>">
        <i class="bi bi-people"></i>
        <span>الزبائن</span>
      </a>
      <a href="/inventory" class="nav-item <?= navActive('/inventory') ?>">
        <i class="bi bi-boxes"></i>
        <span>المخزون والعهدة</span>
        <?php
          $lowStockCount = \Database::fetchValue("SELECT COUNT(*) FROM items WHERE current_stock <= min_limit");
          if($lowStockCount > 0): ?>
          <span class="nav-badge danger"><?= $lowStockCount ?></span>
        <?php endif; ?>
      </a>
    </div>

    <div class="nav-section-label">المحاسبة المالية</div>
    <div class="nav-group">
      <a href="/accounting/chart" class="nav-item <?= navActive('/accounting/chart') ?>">
        <i class="bi bi-diagram-3"></i>
        <span>شجرة الحسابات</span>
      </a>
      <a href="/accounting/journal" class="nav-item <?= navActive('/accounting/journal') ?>">
        <i class="bi bi-journal-text"></i>
        <span>قيود اليومية</span>
      </a>
      <a href="/accounting/closing" class="nav-item <?= navActive('/accounting/closing') ?>">
        <i class="bi bi-safe2"></i>
        <span>إقفال الصندوق</span>
      </a>
      <a href="/suppliers" class="nav-item <?= navActive('/suppliers') ?>">
        <i class="bi bi-building"></i>
        <span>الموردون</span>
      </a>
    </div>

    <div class="nav-section-label">التقارير والذكاء</div>
    <div class="nav-group">
      <a href="/reports/sales" class="nav-item <?= navActive('/reports/sales') ?>">
        <i class="bi bi-graph-up-arrow"></i>
        <span>تقرير المبيعات</span>
      </a>
      <a href="/reports/customers" class="nav-item <?= navActive('/reports/customers') ?>">
        <i class="bi bi-person-lines-fill"></i>
        <span>تقرير الزبائن</span>
      </a>
      <a href="/reports/drivers" class="nav-item <?= navActive('/reports/drivers') ?>">
        <i class="bi bi-bar-chart"></i>
        <span>أداء السائقين</span>
      </a>
      <a href="/reports/crm" class="nav-item <?= navActive('/reports/crm') ?>">
        <i class="bi bi-radar"></i>
        <span>مراقبة السوق</span>
      </a>
      <a href="/reports/profit" class="nav-item <?= navActive('/reports/profit') ?>">
        <i class="bi bi-cash-stack"></i>
        <span>الربحية الشهرية</span>
      </a>
    </div>

    <?php if(\Auth::isAdmin()): ?>
    <div class="nav-section-label">الإدارة</div>
    <div class="nav-group">
      <a href="/settings" class="nav-item <?= navActive('/settings') ?>">
        <i class="bi bi-gear"></i>
        <span>الإعدادات</span>
      </a>
    </div>
    <?php endif; ?>

  </nav>

  <div class="sidebar-footer">
    <div class="sidebar-user">
      <div class="user-avatar"><?= mb_substr(Auth::user()['username'],0,1) ?></div>
      <div class="user-info">
        <span class="user-name"><?= e(Auth::user()['username']) ?></span>
        <span class="user-role"><?= Auth::role() === 'Admin' ? 'مدير' : 'محاسب' ?></span>
      </div>
    </div>
  </div>
</aside>
