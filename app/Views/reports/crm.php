<?php $page_title='مراقبة السوق (CRM)'; $breadcrumb='التقارير > مراقبة السوق'; $breadcrumb_icon='bi-radar'; ?>
<?php
$breadcrumb_actions = '<button class="btn btn-ghost print-only" onclick="window.print()"><i class="bi bi-printer"></i> طباعة (PDF)</button>';

$urgent   = array_filter($rows, fn($r) => ($r['days_since'] ?? 999) >= $inactiveDays);
$moderate = array_filter($rows, fn($r) => ($r['days_since'] ?? 999) >= ceil($inactiveDays / 2) && ($r['days_since'] ?? 999) < $inactiveDays);
$active   = array_filter($rows, fn($r) => ($r['days_since'] ?? 999) < ceil($inactiveDays / 2));
?>

<!-- KPI Summary -->
<div class="kpi-grid" style="margin-bottom:20px">
  <div class="kpi-card red">
    <div class="kpi-icon"><i class="bi bi-exclamation-triangle-fill"></i></div>
    <div class="kpi-label">خاملون (> <?= $inactiveDays ?> يوم)</div>
    <div class="kpi-value"><?= count($urgent) ?></div>
    <div class="kpi-sub">يحتاجون متابعة عاجلة</div>
  </div>
  <div class="kpi-card orange">
    <div class="kpi-icon"><i class="bi bi-clock-history"></i></div>
    <div class="kpi-label">تحذير (> <?= ceil($inactiveDays/2) ?> يوم)</div>
    <div class="kpi-value"><?= count($moderate) ?></div>
    <div class="kpi-sub">قريبون من الخمول</div>
  </div>
  <div class="kpi-card teal">
    <div class="kpi-icon"><i class="bi bi-check-circle"></i></div>
    <div class="kpi-label">نشطون</div>
    <div class="kpi-value"><?= count($active) ?></div>
    <div class="kpi-sub">زبون نشط مؤخراً</div>
  </div>
  <div class="kpi-card blue">
    <div class="kpi-icon"><i class="bi bi-people"></i></div>
    <div class="kpi-label">إجمالي المتابَعون</div>
    <div class="kpi-value"><?= count($rows) ?></div>
    <div class="kpi-sub">ضمن البرنامج</div>
  </div>
</div>

<!-- Table with filter -->
<div class="panel">
  <div class="panel-header">
    <div class="panel-title"><i class="bi bi-radar"></i> قائمة متابعة الزبائن</div>
    <div style="display:flex;gap:8px">
      <select class="form-control" id="crmFilter" onchange="filterCrm()" style="width:160px">
        <option value="">الكل</option>
        <option value="urgent">خاملون فقط</option>
        <option value="moderate">تحذير</option>
        <option value="active">نشطون</option>
      </select>
    </div>
  </div>
  <div class="panel-body-np table-wrap">
    <?php if(empty($rows)): ?>
    <div class="empty-state"><i class="bi bi-radar"></i> لا توجد بيانات في نظام CRM</div>
    <?php else: ?>
    <table id="crmTable">
      <thead>
        <tr>
          <th>الزبون</th>
          <th>الحي</th>
          <th>السائق المختص</th>
          <th>عدد الخدمات</th>
          <th>آخر خدمة</th>
          <th>منذ</th>
          <th>الحالة</th>
          <th>إجراء</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach($rows as $r):
        $days = $r['days_since'] ?? 999;
        if ($days >= $inactiveDays)         { $status = 'urgent';   $badge = 'badge-danger';  $label = 'خامل'; }
        elseif ($days >= ceil($inactiveDays/2)) { $status = 'moderate'; $badge = 'badge-warning'; $label = 'تحذير'; }
        else                                { $status = 'active';   $badge = 'badge-success'; $label = 'نشط'; }
      ?>
      <tr data-status="<?= $status ?>">
        <td>
          <div style="display:flex;align-items:center;gap:10px">
            <div style="width:34px;height:34px;border-radius:9px;display:flex;align-items:center;justify-content:center;font-weight:700;color:#fff;font-size:13px;flex-shrink:0;
              background:<?= $status==='urgent' ? 'linear-gradient(135deg,#ff453a,#ff6b6b)' : ($status==='moderate' ? 'linear-gradient(135deg,#ff9500,#ffc107)' : 'linear-gradient(135deg,#34c759,#30d158)') ?>">
              <?= mb_substr($r['name'], 0, 1) ?>
            </div>
            <span class="fw-bold"><?= e($r['name']) ?></span>
          </div>
        </td>
        <td style="color:var(--text-dim)"><?= e($r['neighborhood'] ?? '—') ?></td>
        <td><?= e($r['primary_driver'] ?? '—') ?></td>
        <td><?= $r['total_services_count'] ?? 0 ?></td>
        <td style="font-size:12px">
          <?= $r['last_service_date'] ? date('d/m/Y', strtotime($r['last_service_date'])) : '—' ?>
        </td>
        <td>
          <span style="font-weight:700;color:<?= $status==='urgent' ? 'var(--red)' : ($status==='moderate' ? 'var(--orange)' : 'var(--green)') ?>">
            <?= $days < 999 ? $days . ' يوم' : '—' ?>
          </span>
        </td>
        <td><span class="badge <?= $badge ?>"><?= $label ?></span></td>
        <td>
          <?php if($r['phone'] ?? null): ?>
          <a href="tel:<?= e($r['phone']) ?>" class="btn btn-sm btn-ghost" title="اتصال">
            <i class="bi bi-telephone"></i>
          </a>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>
</div>

<!-- Threshold info -->
<div style="padding:12px 16px;font-size:12px;color:var(--text-dim);text-align:center">
  <i class="bi bi-info-circle"></i>
  عتبة الخمول المحددة: <strong style="color:var(--text)"><?= $inactiveDays ?> يوم</strong> —
  يمكن تعديلها من <a href="/settings" style="color:var(--blue)">الإعدادات</a>
</div>

<script>
function filterCrm() {
  const f = document.getElementById('crmFilter').value;
  document.querySelectorAll('#crmTable tbody tr').forEach(tr => {
    tr.style.display = (!f || tr.dataset.status === f) ? '' : 'none';
  });
}
</script>
