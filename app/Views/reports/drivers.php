<?php $page_title='أداء السائقين'; $breadcrumb='التقارير > السائقون'; $breadcrumb_icon='bi-bar-chart'; ?>
<?php
$breadcrumb_actions = '<button class="btn btn-ghost print-only" onclick="window.print()"><i class="bi bi-printer"></i> طباعة (PDF)</button>';

$totalTrips       = array_sum(array_column($rows, 'trips'));
$totalCommissions = array_sum(array_column($rows, 'commissions'));
$totalSales       = array_sum(array_column($rows, 'sales'));
$bestDriver       = !empty($rows) ? $rows[0] : null;
?>

<!-- KPI Summary -->
<div class="kpi-grid" style="margin-bottom:20px">
  <div class="kpi-card blue">
    <div class="kpi-icon"><i class="bi bi-person-badge"></i></div>
    <div class="kpi-label">عدد السائقين</div>
    <div class="kpi-value"><?= count($rows) ?></div>
    <div class="kpi-sub">سائق نشط</div>
  </div>
  <div class="kpi-card teal">
    <div class="kpi-icon"><i class="bi bi-truck"></i></div>
    <div class="kpi-label">إجمالي الرحلات</div>
    <div class="kpi-value"><?= number_format($totalTrips) ?></div>
    <div class="kpi-sub">رحلة منجزة</div>
  </div>
  <div class="kpi-card blue">
    <div class="kpi-icon"><i class="bi bi-graph-up-arrow"></i></div>
    <div class="kpi-label">إجمالي المبيعات</div>
    <div class="kpi-value"><?= number_format($totalSales, 0, '.', ',') ?></div>
    <div class="kpi-sub">ريال سعودي</div>
  </div>
  <div class="kpi-card orange">
    <div class="kpi-icon"><i class="bi bi-cash-coin"></i></div>
    <div class="kpi-label">إجمالي العمولات</div>
    <div class="kpi-value"><?= number_format($totalCommissions, 0, '.', ',') ?></div>
    <div class="kpi-sub">ريال للسائقين</div>
  </div>
</div>

<?php if(!empty($rows)): ?>
<!-- Bar Chart -->
<div class="panel" style="margin-bottom:16px">
  <div class="panel-header">
    <div class="panel-title"><i class="bi bi-bar-chart-fill"></i> مقارنة أداء السائقين</div>
  </div>
  <div class="panel-body" style="height:260px">
    <canvas id="driverChart"></canvas>
  </div>
</div>
<?php endif; ?>

<!-- Table -->
<div class="panel">
  <div class="panel-header">
    <div class="panel-title"><i class="bi bi-table"></i> تفاصيل كل سائق</div>
  </div>
  <div class="panel-body-np table-wrap">
    <?php if(empty($rows)): ?>
    <div class="empty-state"><i class="bi bi-person-badge"></i> لا توجد بيانات</div>
    <?php else: ?>
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th>السائق</th>
          <th>الهاتف</th>
          <th>الرحلات</th>
          <th>إجمالي المبيعات</th>
          <th>العمولات</th>
          <th>متوسط لكل رحلة</th>
          <th>التقييم</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach($rows as $i => $r):
        $avgPerTrip = $r['trips'] > 0 ? round($r['sales'] / $r['trips'], 0) : 0;
        $pct = $totalSales > 0 ? round($r['sales'] / $totalSales * 100) : 0;
      ?>
      <tr>
        <td style="color:var(--text-dim)"><?= $i + 1 ?></td>
        <td>
          <div style="display:flex;align-items:center;gap:10px">
            <div style="width:34px;height:34px;background:linear-gradient(135deg,var(--blue),var(--teal));border-radius:9px;display:flex;align-items:center;justify-content:center;font-weight:700;color:#fff;font-size:13px;flex-shrink:0">
              <?= mb_substr($r['name'], 0, 1) ?>
            </div>
            <span class="fw-bold"><?= e($r['name']) ?></span>
          </div>
        </td>
        <td style="direction:ltr;font-size:12px;color:var(--text-dim)"><?= e($r['phone']??'—') ?></td>
        <td><?= $r['trips'] ?></td>
        <td class="fw-bold text-blue"><?= number_format($r['sales'], 0) ?></td>
        <td class="text-orange"><?= number_format($r['commissions'], 0) ?></td>
        <td><?= number_format($avgPerTrip, 0) ?></td>
        <td>
          <div style="display:flex;align-items:center;gap:8px">
            <div class="progress" style="height:6px;width:70px">
              <div class="progress-bar green" style="width:<?= $pct ?>%"></div>
            </div>
            <span style="font-size:11px;color:var(--text-muted)"><?= $pct ?>%</span>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr style="border-top:2px solid var(--border-2);background:rgba(255,255,255,.03)">
          <td colspan="3" class="fw-bold" style="padding:10px 14px">الإجمالي</td>
          <td class="fw-bold"><?= $totalTrips ?></td>
          <td class="fw-bold text-blue"><?= number_format($totalSales, 0) ?></td>
          <td class="fw-bold text-orange"><?= number_format($totalCommissions, 0) ?></td>
          <td colspan="2"></td>
        </tr>
      </tfoot>
    </table>
    <?php endif; ?>
  </div>
</div>

<?php if(!empty($rows)): ?>
<script>
(function() {
  const names  = <?= json_encode(array_column($rows, 'name')) ?>;
  const sales  = <?= json_encode(array_map('floatval', array_column($rows, 'sales'))) ?>;
  const comms  = <?= json_encode(array_map('floatval', array_column($rows, 'commissions'))) ?>;
  const trips  = <?= json_encode(array_map('intval', array_column($rows, 'trips'))) ?>;

  new Chart(document.getElementById('driverChart'), {
    type: 'bar',
    data: {
      labels: names,
      datasets: [
        { label: 'المبيعات (ر.س)', data: sales, backgroundColor: 'rgba(0,122,255,.7)',   borderRadius: 6, yAxisID: 'y' },
        { label: 'العمولات (ر.س)', data: comms, backgroundColor: 'rgba(255,149,0,.7)',    borderRadius: 6, yAxisID: 'y' },
        { label: 'الرحلات',        data: trips,  backgroundColor: 'rgba(52,199,89,.6)',    borderRadius: 6, yAxisID: 'y2', type: 'line', tension: .4 },
      ]
    },
    options: {
      responsive: true, maintainAspectRatio: false,
      plugins: { legend: { labels: { color: '#ccc', font: { family: 'Cairo' } } } },
      scales: {
        x:  { ticks: { color: '#888', font: { family: 'Cairo' } }, grid: { color: 'rgba(255,255,255,.05)' } },
        y:  { ticks: { color: '#888', font: { family: 'Cairo' } }, grid: { color: 'rgba(255,255,255,.05)' }, position: 'right' },
        y2: { ticks: { color: '#aaa', font: { family: 'Cairo' } }, grid: { display: false }, position: 'left' }
      }
    }
  });
})();
</script>
<?php endif; ?>
