<?php $page_title='تقرير الربحية'; $breadcrumb='التقارير > الربحية الشهرية'; $breadcrumb_icon='bi-cash-stack'; ?>
<?php
$breadcrumb_actions = '<button class="btn btn-ghost print-only" onclick="window.print()"><i class="bi bi-printer"></i> طباعة (PDF)</button>';

$totalRevenue  = array_sum(array_column($rows, 'revenue'));
$totalExpenses = array_sum(array_column($rows, 'expenses'));
$totalPurchases= array_sum(array_column($rows, 'purchases'));
$totalProfit   = array_sum(array_column($rows, 'profit'));
$profitMargin  = $totalRevenue > 0 ? round($totalProfit / $totalRevenue * 100, 1) : 0;
?>

<!-- Date Filter -->
<div class="panel" style="margin-bottom:16px">
  <div class="panel-body" style="padding:14px">
    <form method="GET" style="display:flex;gap:12px;align-items:center;flex-wrap:wrap">
      <label style="font-size:13px;color:var(--text-muted);white-space:nowrap">من:</label>
      <input type="date" name="from" class="form-control" value="<?= e($from) ?>" style="width:160px">
      <label style="font-size:13px;color:var(--text-muted);white-space:nowrap">إلى:</label>
      <input type="date" name="to" class="form-control" value="<?= e($to) ?>" style="width:160px">
      <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i> بحث</button>
      <a href="/reports/profit" class="btn btn-ghost">السنة الحالية</a>
    </form>
  </div>
</div>

<!-- KPI Summary -->
<div class="kpi-grid" style="margin-bottom:20px">
  <div class="kpi-card teal">
    <div class="kpi-icon"><i class="bi bi-graph-up-arrow"></i></div>
    <div class="kpi-label">إجمالي الإيرادات</div>
    <div class="kpi-value"><?= number_format($totalRevenue, 0, '.', ',') ?></div>
    <div class="kpi-sub">ريال سعودي</div>
  </div>
  <div class="kpi-card red">
    <div class="kpi-icon"><i class="bi bi-receipt-cutoff"></i></div>
    <div class="kpi-label">إجمالي المصروفات</div>
    <div class="kpi-value"><?= number_format($totalExpenses, 0, '.', ',') ?></div>
    <div class="kpi-sub">ريال سعودي</div>
  </div>
  <div class="kpi-card orange">
    <div class="kpi-icon"><i class="bi bi-cart-check"></i></div>
    <div class="kpi-label">مشتريات الموردين</div>
    <div class="kpi-value"><?= number_format($totalPurchases, 0, '.', ',') ?></div>
    <div class="kpi-sub">ريال سعودي</div>
  </div>
  <div class="kpi-card <?= $totalProfit >= 0 ? 'teal' : 'red' ?>">
    <div class="kpi-icon"><i class="bi bi-cash-stack"></i></div>
    <div class="kpi-label">صافي الربح</div>
    <div class="kpi-value"><?= number_format($totalProfit, 0, '.', ',') ?></div>
    <div class="kpi-sub">هامش <?= $profitMargin ?>%</div>
  </div>
</div>

<?php if(!empty($rows)): ?>
<!-- Chart -->
<div class="panel" style="margin-bottom:16px">
  <div class="panel-header">
    <div class="panel-title"><i class="bi bi-bar-chart-line"></i> الربحية الشهرية</div>
  </div>
  <div class="panel-body" style="height:280px">
    <canvas id="profitChart"></canvas>
  </div>
</div>
<?php endif; ?>

<!-- Table -->
<div class="panel">
  <div class="panel-header">
    <div class="panel-title"><i class="bi bi-table"></i> تفاصيل شهرية</div>
  </div>
  <div class="panel-body-np table-wrap">
    <?php if(empty($rows)): ?>
    <div class="empty-state"><i class="bi bi-calendar-x"></i> لا توجد بيانات في هذه الفترة</div>
    <?php else: ?>
    <table>
      <thead>
        <tr>
          <th>الشهر</th>
          <th>الإيرادات</th>
          <th>المصروفات</th>
          <th>المشتريات</th>
          <th>صافي الربح</th>
          <th>هامش الربح</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach($rows as $r):
        $margin = $r['revenue'] > 0 ? round($r['profit'] / $r['revenue'] * 100, 1) : 0;
        $monthLabel = date('F Y', mktime(0,0,0, (int)substr($r['month'],5,2), 1, (int)substr($r['month'],0,4)));
      ?>
      <tr>
        <td class="fw-bold"><?= $monthLabel ?></td>
        <td class="text-teal"><?= number_format($r['revenue'], 2) ?></td>
        <td class="text-red"><?= number_format($r['expenses'], 2) ?></td>
        <td style="color:var(--orange)"><?= number_format($r['purchases'], 2) ?></td>
        <td class="fw-bold <?= $r['profit'] >= 0 ? 'text-green' : 'text-red' ?>">
          <?= ($r['profit'] >= 0 ? '+' : '') . number_format($r['profit'], 2) ?>
        </td>
        <td>
          <div style="display:flex;align-items:center;gap:8px">
            <div class="progress" style="height:6px;width:70px">
              <div class="progress-bar <?= $margin >= 20 ? 'green' : ($margin >= 0 ? 'orange' : 'red') ?>"
                   style="width:<?= max(0, min(100, $margin)) ?>%"></div>
            </div>
            <span style="font-size:11px;color:var(--text-muted)"><?= $margin ?>%</span>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr style="border-top:2px solid var(--border-2);background:rgba(255,255,255,.03)">
          <td class="fw-bold" style="padding:10px 14px">الإجمالي</td>
          <td class="fw-bold text-teal"><?= number_format($totalRevenue, 2) ?></td>
          <td class="fw-bold text-red"><?= number_format($totalExpenses, 2) ?></td>
          <td class="fw-bold" style="color:var(--orange)"><?= number_format($totalPurchases, 2) ?></td>
          <td class="fw-bold <?= $totalProfit >= 0 ? 'text-green' : 'text-red' ?>">
            <?= ($totalProfit >= 0 ? '+' : '') . number_format($totalProfit, 2) ?>
          </td>
          <td class="fw-bold"><?= $profitMargin ?>%</td>
        </tr>
      </tfoot>
    </table>
    <?php endif; ?>
  </div>
</div>

<?php if(!empty($rows)): ?>
<script>
(function() {
  const labels    = <?= json_encode(array_column($rows, 'month')) ?>;
  const revenues  = <?= json_encode(array_map('floatval', array_column($rows, 'revenue'))) ?>;
  const expenses  = <?= json_encode(array_map('floatval', array_column($rows, 'expenses'))) ?>;
  const purchases = <?= json_encode(array_map('floatval', array_column($rows, 'purchases'))) ?>;
  const profits   = <?= json_encode(array_map('floatval', array_column($rows, 'profit'))) ?>;

  new Chart(document.getElementById('profitChart'), {
    data: {
      labels,
      datasets: [
        { type: 'bar',  label: 'الإيرادات',   data: revenues,  backgroundColor: 'rgba(52,199,89,.6)',   borderRadius: 6 },
        { type: 'bar',  label: 'المصروفات',   data: expenses,  backgroundColor: 'rgba(255,69,58,.6)',   borderRadius: 6 },
        { type: 'bar',  label: 'المشتريات',   data: purchases, backgroundColor: 'rgba(255,149,0,.6)',   borderRadius: 6 },
        { type: 'line', label: 'صافي الربح',  data: profits,   borderColor: '#30d158', backgroundColor: 'rgba(52,199,89,.15)', tension: .4, fill: true, borderWidth: 2 },
      ]
    },
    options: {
      responsive: true, maintainAspectRatio: false,
      plugins: { legend: { labels: { color: '#ccc', font: { family: 'Cairo' } } } },
      scales: {
        x: { ticks: { color: '#888', font: { family: 'Cairo' } }, grid: { color: 'rgba(255,255,255,.05)' } },
        y: { ticks: { color: '#888', font: { family: 'Cairo' } }, grid: { color: 'rgba(255,255,255,.05)' } }
      }
    }
  });
})();
</script>
<?php endif; ?>
