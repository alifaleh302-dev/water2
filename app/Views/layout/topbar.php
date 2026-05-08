<?php
$cashBalance = \Database::fetchValue("SELECT current_balance FROM accounts WHERE account_code='111'") ?: 0;
$notifications = [];
// Debt limit alerts
$debtLimit = (int)\Database::setting('debt_limit_alert',5000);
$overLimitCustomers = \Database::fetchAll(
    "SELECT c.name, SUM(i.due_amount) AS debt FROM invoices i
     JOIN customers c ON i.customer_id=c.id
     WHERE i.status IN ('Unpaid','Partial')
     GROUP BY c.id, c.name HAVING debt >= ?
     LIMIT 5", [$debtLimit]
);
foreach($overLimitCustomers as $oc) {
    $notifications[] = ['type'=>'danger','icon'=>'bi-exclamation-triangle','text'=>"الزبون {$oc['name']} تجاوز سقف الدين (" . number_format($oc['debt'],0) . " ريال)"];
}
// Open trips
$openHours = (int)\Database::setting('open_trip_hours_alert',6);
$lateTrips = \Database::fetchAll(
    "SELECT d.name AS dname FROM trips t JOIN drivers d ON t.driver_id=d.id
     WHERE t.status='Open' AND TIMESTAMPDIFF(HOUR, t.trip_date, NOW()) >= ?
     LIMIT 3", [$openHours]
);
foreach($lateTrips as $lt) {
    $notifications[] = ['type'=>'warning','icon'=>'bi-clock-history','text'=>"رحلة السائق {$lt['dname']} مفتوحة منذ أكثر من {$openHours} ساعات"];
}
// Low stock
$lowItems = \Database::fetchAll("SELECT name FROM items WHERE current_stock <= min_limit LIMIT 3");
foreach($lowItems as $li) {
    $notifications[] = ['type'=>'info','icon'=>'bi-box-seam','text'=>"مخزون {$li['name']} وصل للحد الأدنى"];
}
?>
<header class="topbar">
  <div class="topbar-right">
    <button class="topbar-btn sidebar-toggle-mobile" onclick="document.getElementById('sidebar').classList.toggle('open')">
      <i class="bi bi-list"></i>
    </button>
    <div class="cash-badge">
      <i class="bi bi-safe2"></i>
      <span class="cash-label">الصندوق</span>
      <span class="cash-value" id="topCashValue"><?= number_format($cashBalance,0) ?> ر.س</span>
    </div>
  </div>

  <div class="topbar-center">
    <div class="search-wrap">
      <i class="bi bi-search search-icon"></i>
      <input type="text" id="globalSearch" placeholder="بحث عن زبون، سائق، فاتورة..." class="search-input" autocomplete="off">
      <div class="search-results" id="searchResults"></div>
    </div>
  </div>

  <div class="topbar-left">
    <!-- Quick Action -->
    <div class="dropdown">
      <button class="btn btn-primary topbar-btn-action" id="quickActionBtn">
        <i class="bi bi-lightning-charge-fill"></i> عملية سريعة
      </button>
      <div class="dropdown-menu" id="quickActionMenu">
        <a href="#" class="dropdown-item" onclick="openModal('newTripModal')"><i class="bi bi-truck"></i> حملة جديدة</a>
        <a href="#" class="dropdown-item" onclick="openModal('debtSettleModal')"><i class="bi bi-cash-coin"></i> تسديد دين</a>
        <a href="#" class="dropdown-item" onclick="openModal('expenseModal')"><i class="bi bi-receipt"></i> مصروف جديد</a>
      </div>
    </div>

    <!-- Notifications -->
    <div class="dropdown">
      <button class="topbar-btn icon-btn" id="notifBtn">
        <i class="bi bi-bell"></i>
        <?php if(count($notifications)>0): ?>
        <span class="notif-badge"><?= count($notifications) ?></span>
        <?php endif; ?>
      </button>
      <div class="dropdown-menu notif-menu" id="notifMenu">
        <div class="notif-header">
          <span>التنبيهات</span>
          <span class="notif-count"><?= count($notifications) ?></span>
        </div>
        <?php if(empty($notifications)): ?>
          <div class="notif-empty"><i class="bi bi-check-circle"></i> لا توجد تنبيهات</div>
        <?php else: ?>
          <?php foreach($notifications as $n): ?>
          <div class="notif-item notif-<?= $n['type'] ?>">
            <i class="bi <?= $n['icon'] ?>"></i>
            <span><?= e($n['text']) ?></span>
          </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>

    <!-- User menu -->
    <div class="dropdown">
      <button class="topbar-btn user-btn" id="userMenuBtn">
        <div class="user-avatar-sm"><?= mb_substr(Auth::user()['username'],0,1) ?></div>
        <i class="bi bi-chevron-down" style="font-size:10px"></i>
      </button>
      <div class="dropdown-menu" id="userMenu">
        <div class="dropdown-header"><?= e(Auth::user()['username']) ?></div>
        <?php if(Auth::isAdmin()): ?>
        <a href="/settings" class="dropdown-item"><i class="bi bi-gear"></i> الإعدادات</a>
        <?php endif; ?>
        <a href="/auth/logout" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right"></i> تسجيل الخروج</a>
      </div>
    </div>
  </div>
</header>
