<?php $page_title = 'لوحة التحكم'; $breadcrumb = 'لوحة التحكم'; $breadcrumb_icon = 'bi-speedometer2'; ?>

<!-- KPI Cards -->
<div class="kpi-grid">
  <div class="kpi-card blue">
    <div class="kpi-icon"><i class="bi bi-safe2"></i></div>
    <div class="kpi-label">رصيد الصندوق الحالي</div>
    <div class="kpi-value"><?= money($cashBalance) ?></div>
    <div class="kpi-sub">ريال سعودي</div>
  </div>
  <div class="kpi-card teal">
    <div class="kpi-icon"><i class="bi bi-graph-up"></i></div>
    <div class="kpi-label">مبيعات اليوم</div>
    <div class="kpi-value"><?= money($todaySales['total'] ?? 0) ?></div>
    <div class="kpi-sub"><?= $todaySales['count'] ?? 0 ?> فاتورة مُصدَرة اليوم</div>
  </div>
  <div class="kpi-card orange">
    <div class="kpi-icon"><i class="bi bi-currency-exchange"></i></div>
    <div class="kpi-label">المال المتطاير</div>
    <div class="kpi-value"><?= money($floatingCash) ?></div>
    <div class="kpi-sub">مع السائقين في الشارع</div>
  </div>
  <div class="kpi-card red">
    <div class="kpi-icon"><i class="bi bi-clock-history"></i></div>
    <div class="kpi-label">إجمالي المديونية</div>
    <div class="kpi-value"><?= money($totalReceivables) ?></div>
    <div class="kpi-sub">مستحق من الزبائن</div>
  </div>
</div>

<!-- Main Grid -->
<div class="grid-3" style="margin-bottom:16px">

  <!-- Chart: Revenue vs Expenses -->
  <div class="panel">
    <div class="panel-header">
      <div class="panel-title"><i class="bi bi-bar-chart-line"></i> الإيرادات والمصروفات (7 أيام)</div>
      <div style="display:flex;gap:16px;font-size:11px;color:var(--text-dim)">
        <span><span style="color:var(--blue)">■</span> إيرادات</span>
        <span><span style="color:var(--red)">■</span> مصروفات</span>
      </div>
    </div>
    <div class="panel-body">
      <canvas id="revenueChart" height="220"></canvas>
    </div>
  </div>

  <!-- Month Summary -->
  <div class="panel">
    <div class="panel-header">
      <div class="panel-title"><i class="bi bi-pie-chart"></i> ملخص الشهر</div>
    </div>
    <div class="panel-body">
      <div style="margin-bottom:16px">
        <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:6px">
          <span>المبيعات</span><span class="text-green fw-bold"><?= money($monthSales) ?> ر.س</span>
        </div>
        <div class="progress"><div class="progress-bar green" style="width:100%"></div></div>
      </div>
      <div style="margin-bottom:16px">
        <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:6px">
          <span>المصروفات</span><span class="text-red fw-bold"><?= money($monthExpenses) ?> ر.س</span>
        </div>
        <div class="progress">
          <div class="progress-bar red" style="width:<?= $monthSales > 0 ? min(100, round($monthExpenses/$monthSales*100)) : 0 ?>%"></div>
        </div>
      </div>
      <div style="border-top:1px solid var(--border);padding-top:14px;margin-top:8px">
        <div style="display:flex;justify-content:space-between;font-size:13px">
          <span>صافي الربح</span>
          <span class="fw-bold" style="color:var(--teal)"><?= money($monthSales - $monthExpenses) ?> ر.س</span>
        </div>
      </div>
      <!-- Donut chart -->
      <canvas id="donutChart" height="150" style="margin-top:16px"></canvas>
    </div>
  </div>
</div>

<!-- Bottom Grid -->
<div class="grid-2">

  <!-- Open Trips -->
  <div class="panel">
    <div class="panel-header">
      <div class="panel-title"><i class="bi bi-truck"></i> الرحلات المفتوحة (<?= count($openTrips) ?>)</div>
      <a href="/trips" class="btn btn-ghost btn-sm">عرض الكل</a>
    </div>
    <div class="panel-body-np">
      <?php if(empty($openTrips)): ?>
        <div class="empty-state"><i class="bi bi-check-circle"></i>لا توجد رحلات مفتوحة</div>
      <?php else: ?>
      <div class="table-wrap">
        <table>
          <thead><tr>
            <th>السائق</th><th>الناقلة</th><th>منذ</th><th>المبيعات</th><th></th>
          </tr></thead>
          <tbody>
          <?php foreach($openTrips as $t): ?>
            <tr>
              <td class="fw-bold"><?= e($t['driver_name']) ?></td>
              <td><?= e($t['plate_number']) ?></td>
              <td><span class="badge badge-warning"><?= timeAgo($t['trip_date']) ?></span></td>
              <td class="text-green fw-bold"><?= money($t['trip_sales']) ?></td>
              <td>
                <a href="/trips" class="btn btn-sm btn-primary">تصفية</a>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Inactive Customers -->
  <div class="panel">
    <div class="panel-header">
      <div class="panel-title"><i class="bi bi-person-x"></i> الزبائن الخاملون</div>
      <a href="/reports/crm" class="btn btn-ghost btn-sm">عرض الكل</a>
    </div>
    <div class="panel-body-np">
      <?php if(empty($inactiveCustomers)): ?>
        <div class="empty-state"><i class="bi bi-emoji-smile"></i>جميع الزبائن نشطون</div>
      <?php else: ?>
      <div class="table-wrap">
        <table>
          <thead><tr><th>الزبون</th><th>الحي</th><th>آخر طلب</th></tr></thead>
          <tbody>
          <?php foreach($inactiveCustomers as $c): ?>
            <tr>
              <td class="fw-bold"><?= e($c['name']) ?></td>
              <td><span style="color:var(--text-dim)"><?= e($c['neighborhood'] ?? '-') ?></span></td>
              <td>
                <?php if($c['last_order']): ?>
                  <span class="badge <?= $c['days_inactive'] > 14 ? 'badge-danger' : 'badge-warning' ?>">
                    <?= $c['days_inactive'] ?> يوم
                  </span>
                <?php else: ?>
                  <span class="badge badge-muted">لا طلبات</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Low Stock + Last Journal -->
<div class="grid-2" style="margin-top:16px">
  <div class="panel">
    <div class="panel-header">
      <div class="panel-title"><i class="bi bi-box-seam"></i> تنبيهات المخزون</div>
    </div>
    <div class="panel-body">
      <?php if(empty($lowStock)): ?>
        <div class="empty-state"><i class="bi bi-check2-circle"></i>المخزون كافٍ</div>
      <?php else: ?>
        <?php foreach($lowStock as $s): ?>
        <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid var(--border)">
          <div>
            <div class="fw-bold" style="font-size:13px"><?= e($s['name']) ?></div>
            <div style="font-size:11px;color:var(--text-dim)"><?= $s['unit'] ?></div>
          </div>
          <div style="text-align:center">
            <div style="font-size:20px;font-weight:900;color:var(--red)"><?= $s['current_stock'] ?></div>
            <div style="font-size:10px;color:var(--text-dim)">الحد: <?= $s['min_limit'] ?></div>
          </div>
          <div class="progress" style="width:80px">
            <div class="progress-bar red" style="width:<?= $s['min_limit']>0?min(100,round($s['current_stock']/$s['min_limit']*100)):100 ?>%"></div>
          </div>
        </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>

  <div class="panel">
    <div class="panel-header">
      <div class="panel-title"><i class="bi bi-journal-text"></i> آخر القيود المحاسبية</div>
      <a href="/accounting/journal" class="btn btn-ghost btn-sm">عرض الكل</a>
    </div>
    <div class="panel-body-np">
      <div class="table-wrap">
        <table>
          <thead><tr><th>#</th><th>الوصف</th><th>المبلغ</th><th>التاريخ</th></tr></thead>
          <tbody>
          <?php foreach($lastJournals as $j): ?>
          <tr>
            <td style="color:var(--text-dim)">#<?= $j['id'] ?></td>
            <td style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= e($j['description']) ?></td>
            <td class="fw-bold text-blue"><?= money($j['total_debit'] ?? 0) ?></td>
            <td style="font-size:11px;color:var(--text-dim)"><?= date('d/m H:i', strtotime($j['entry_date'])) ?></td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<script>
// Chart.js: Revenue Bar
const chartLabels = <?= json_encode(array_map(fn($r) => date('d/m', strtotime($r['day'])), $chartData), JSON_UNESCAPED_UNICODE) ?>;
const chartSales  = <?= json_encode(array_map(fn($r) => (float)$r['sales'], $chartData)) ?>;

new Chart(document.getElementById('revenueChart'), {
  type:'bar',
  data:{
    labels: chartLabels,
    datasets:[{
      label:'المبيعات',
      data: chartSales,
      backgroundColor:'rgba(0,122,255,.7)',
      borderRadius:8, borderSkipped:false
    }]
  },
  options:{
    responsive:true, maintainAspectRatio:false,
    plugins:{ legend:{display:false}, tooltip:{callbacks:{label:ctx=>`${ctx.parsed.y.toLocaleString('ar-SA')} ر.س`}} },
    scales:{
      x:{grid:{color:'rgba(255,255,255,.05)'},ticks:{color:'rgba(232,237,245,.5)'}},
      y:{grid:{color:'rgba(255,255,255,.05)'},ticks:{color:'rgba(232,237,245,.5)',callback:v=>v.toLocaleString('ar-SA')}}
    }
  }
});

// Donut: Month profit
const ms = <?= (float)$monthSales ?>, me = <?= (float)$monthExpenses ?>;
new Chart(document.getElementById('donutChart'), {
  type:'doughnut',
  data:{
    labels:['الإيرادات','المصروفات'],
    datasets:[{data:[ms, me], backgroundColor:['rgba(0,212,170,.7)','rgba(255,69,58,.7)'], borderWidth:0, hoverOffset:4}]
  },
  options:{
    responsive:true, maintainAspectRatio:false, cutout:'70%',
    plugins:{legend:{position:'bottom',labels:{color:'rgba(232,237,245,.6)',font:{size:11},padding:12}}}
  }
});
</script>
