<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $page_title ?? 'Water-ERP' ?> | محطة الحمزي</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>

<?php require APP_PATH . '/Views/layout/sidebar.php'; ?>

<div class="main-wrapper" id="mainWrapper">
  <?php require APP_PATH . '/Views/layout/topbar.php'; ?>

  <main class="content-area" id="contentArea">
    <!-- Breadcrumb -->
    <div class="breadcrumb-bar">
      <div class="breadcrumb-left">
        <span class="breadcrumb-icon"><i class="bi <?= $breadcrumb_icon ?? 'bi-house' ?>"></i></span>
        <span class="breadcrumb-text"><?= $breadcrumb ?? 'لوحة التحكم' ?></span>
      </div>
      <div class="breadcrumb-actions" id="breadcrumbActions">
        <?= $breadcrumb_actions ?? '' ?>
      </div>
    </div>

    <!-- Dynamic Content -->
    <?php require $content_view; ?>
  </main>

  <!-- Status Bar -->
  <div class="status-bar">
    <span><i class="bi bi-circle-fill text-success me-1" style="font-size:8px"></i> متصل</span>
    <span id="sbCash">الصندوق: يتم التحميل...</span>
    <span id="sbPeriod">الدورة المالية: مايو 2026 - مفتوحة</span>
    <span id="sbTime"></span>
  </div>
</div>

<!-- Global Toast -->
<div id="toastContainer" class="toast-container"></div>

<!-- Global Confirm Modal -->
<div class="modal-overlay" id="confirmModal" style="display:none">
  <div class="modal-box" style="max-width:400px">
    <h3 id="confirmTitle" style="margin-bottom:12px;color:#fff">تأكيد</h3>
    <p id="confirmMsg" style="color:rgba(255,255,255,.7);margin-bottom:24px"></p>
    <div style="display:flex;gap:12px;justify-content:flex-end">
      <button class="btn btn-ghost" onclick="closeConfirm()">إلغاء</button>
      <button class="btn btn-danger" id="confirmOkBtn">تأكيد</button>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script src="/assets/js/app.js"></script>
<?php if(!empty($extra_js)): foreach($extra_js as $js): ?>
<script src="<?= $js ?>"></script>
<?php endforeach; endif; ?>
</body>
</html>
