<?php $page_title='تقرير المبيعات'; $breadcrumb='التقارير > المبيعات'; $breadcrumb_icon='bi-graph-up-arrow'; ?>
<?php
$breadcrumb_actions = '<button class="btn btn-ghost print-only" onclick="window.print()"><i class="bi bi-printer"></i> طباعة (PDF)</button>';

// Summary totals
$grandTotal   = array_sum(array_column($rows, 'total'));
$grandPaid    = array_sum(array_column($rows, 'paid'));
$grandDue     = array_sum(array_column($rows, 'due'));
$grandCount   = array_sum(array_column($rows, 'count'));
$collectRate  = $grandTotal > 0 ? round($grandPaid / $grandTotal * 100) : 0;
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
      <a href="/reports/sales" class="btn btn-ghost">الشهر الحالي</a>
    </form>
  </div>
</div>

<!-- KPI Summary -->
<div class="kpi-grid" style="margin-bottom:20px">
  <div class="kpi-card blue">
    <div class="kpi-icon"><i class="bi bi-receipt"></i></div>
    <div class="kpi-label">عدد الفواتير</div>
    <div class="kpi-value"><?= number_format($grandCount) ?></div>
    <div class="kpi-sub">خلال الفترة</div>
  </div>
  <div class="kpi-card teal">
    <div class="kpi-icon"><i class="bi bi-graph-up"></i></div>
    <div class="kpi-label">إجمالي المبيعات</div>
    <div class="kpi-value"><?= number_format($grandTotal, 0, '.', ',') ?></div>
    <div class="kpi-sub">ريال سعودي</div>
  </div>
  <div class="kpi-card blue">
    <div class="kpi-icon"><i class="bi bi-cash-coin"></i></div>
    <div class="kpi-label">المحصَّل</div>
    <div class="kpi-value"><?= number_format($grandPaid, 0, '.', ',') ?></div>
    <div class="kpi-sub"><?= $collectRate ?>% من المبيعات</div>
  </div>
  <div class="kpi-card <?= $grandDue > 0 ? 'red' : 'teal' ?>">
    <div class="kpi-icon"><i class="bi bi-hourglass-split"></i></div>
    <div class="kpi-label">المتبقي</div>
    <div class="kpi-value"><?= number_format($grandDue, 0, '.', ',') ?></div>
    <div class="kpi-sub">ريال غير محصَّل</div>
  </div>
</div>

<?php if(!empty($rows)): ?>
<!-- Chart -->
<div class="panel" style="margin-bottom:16px">
  <div class="panel-header">
    <div class="panel-title"><i class="bi bi-bar-chart"></i> المبيعات اليومية</div>
  </div>
  <div class="panel-body" style="height:260px">
    <canvas id="salesChart"></canvas>
  </div>
</div>
<?php endif; ?>

<!-- Table -->
<div class="panel">
  <div class="panel-header">
    <div class="panel-title"><i class="bi bi-table"></i> تفاصيل يومية</div>
    <span style="font-size:12px;color:var(--text-dim)"><?= count($rows) ?> يوم</span>
  </div>
  <div class="panel-body-np table-wrap">
    <?php if(empty($rows)): ?>
    <div class="empty-state"><i class="bi bi-calendar-x"></i> لا توجد مبيعات في هذه الفترة</div>
    <?php else: ?>
    <table>
      <thead>
        <tr>
          <th>اليوم</th>
          <th>عدد الفواتير</th>
          <th>إجمالي المبيعات</th>
          <th>المحصَّل</th>
          <th>المتبقي</th>
          <th>نسبة التحصيل</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach($rows as $r):
        $rate = $r['total'] > 0 ? round($r['paid'] / $r['total'] * 100) : 0;
      ?>
      <tr>
        <td><?= e($r['day']) ?></td>
        <td><?= $r['count'] ?></td>
        <td class="fw-bold text-blue"><?= number_format($r['total'], 2) ?></td>
        <td class="text-green"><?= number_format($r['paid'], 2) ?></td>
        <td class="<?= $r['due'] > 0 ? 'text-red fw-bold' : '' ?>"><?= number_format($r['due'], 2) ?></td>
        <td>
          <div style="display:flex;align-items:center;gap:8px">
            <div class="progress" style="height:6px;width:80px;flex-shrink:0">
              <div class="progress-bar <?= $rate >= 80 ? 'green' : ($rate >= 50 ? 'orange' : 'red') ?>" style="width:<?= $rate ?>%"></div>
            </div>
            <span style="font-size:11px;color:var(--text-muted)"><?= $rate ?>%</span>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr style="border-top:2px solid var(--border-2);background:rgba(255,255,255,.03)">
          <td class="fw-bold" style="padding:10px 14px">الإجمالي</td>
          <td class="fw-bold"><?= $grandCount ?></td>
          <td class="fw-bold text-blue"><?= number_format($grandTotal, 2) ?></td>
          <td class="fw-bold text-green"><?= number_format($grandPaid, 2) ?></td>
          <td class="fw-bold text-red"><?= number_format($grandDue, 2) ?></td>
          <td class="fw-bold"><?= $collectRate ?>%</td>
        </tr>
      </tfoot>
    </table>
    <?php endif; ?>
  </div>
</div>

<?php if(!empty($rows)): ?>
<script>
(function() {
  const labels = <?= json_encode(array_column($rows, 'day')) ?>;
  const totals = <?= json_encode(array_map('floatval', array_column($rows, 'total'))) ?>;
  const paids  = <?= json_encode(array_map('floatval', array_column($rows, 'paid'))) ?>;
  const dues   = <?= json_encode(array_map('floatval', array_column($rows, 'due'))) ?>;

  new Chart(document.getElementById('salesChart'), {
    type: 'bar',
    data: {
      labels,
      datasets: [
        { label: 'المبيعات', data: totals, backgroundColor: 'rgba(0,122,255,.6)', borderRadius: 6 },
        { label: 'المحصَّل',  data: paids,  backgroundColor: 'rgba(52,199,89,.6)', borderRadius: 6 },
        { label: 'المتبقي',  data: dues,   backgroundColor: 'rgba(255,69,58,.6)', borderRadius: 6 },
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
