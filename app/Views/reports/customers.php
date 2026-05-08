<?php $page_title='تقرير الزبائن'; $breadcrumb='التقارير > الزبائن'; $breadcrumb_icon='bi-person-lines-fill'; ?>
<?php
$breadcrumb_actions = '<button class="btn btn-ghost print-only" onclick="window.print()"><i class="bi bi-printer"></i> طباعة (PDF)</button>';

$totalSales   = array_sum(array_column($rows, 'total_sales'));
$totalDebt    = array_sum(array_column($rows, 'debt'));
$totalCount   = count($rows);
$debtors      = array_filter($rows, fn($r) => $r['debt'] > 0);
?>

<!-- KPI Summary -->
<div class="kpi-grid" style="margin-bottom:20px">
  <div class="kpi-card blue">
    <div class="kpi-icon"><i class="bi bi-people-fill"></i></div>
    <div class="kpi-label">إجمالي الزبائن</div>
    <div class="kpi-value"><?= $totalCount ?></div>
    <div class="kpi-sub">زبون مسجّل</div>
  </div>
  <div class="kpi-card teal">
    <div class="kpi-icon"><i class="bi bi-graph-up"></i></div>
    <div class="kpi-label">إجمالي المبيعات</div>
    <div class="kpi-value"><?= number_format($totalSales, 0, '.', ',') ?></div>
    <div class="kpi-sub">ريال سعودي</div>
  </div>
  <div class="kpi-card red">
    <div class="kpi-icon"><i class="bi bi-exclamation-triangle"></i></div>
    <div class="kpi-label">إجمالي الديون</div>
    <div class="kpi-value"><?= number_format($totalDebt, 0, '.', ',') ?></div>
    <div class="kpi-sub">ريال مستحق</div>
  </div>
  <div class="kpi-card blue">
    <div class="kpi-icon"><i class="bi bi-person-x"></i></div>
    <div class="kpi-label">عدد المدينين</div>
    <div class="kpi-value"><?= count($debtors) ?></div>
    <div class="kpi-sub">زبون لديه دين</div>
  </div>
</div>

<!-- Filter + Table -->
<div class="panel">
  <div class="panel-header">
    <div class="panel-title"><i class="bi bi-person-lines-fill"></i> تفاصيل الزبائن</div>
    <div style="display:flex;gap:8px">
      <input type="text" class="form-control" id="custSearch" placeholder="بحث بالاسم..." style="width:200px" oninput="filterCust()">
      <select class="form-control" id="custFilter" onchange="filterCust()" style="width:140px">
        <option value="">الكل</option>
        <option value="debtor">المدينون فقط</option>
        <option value="clear">بدون دين</option>
      </select>
    </div>
  </div>
  <div class="panel-body-np table-wrap">
    <?php if(empty($rows)): ?>
    <div class="empty-state"><i class="bi bi-people"></i> لا توجد بيانات</div>
    <?php else: ?>
    <table id="custTable">
      <thead>
        <tr>
          <th>الزبون</th>
          <th>الحي</th>
          <th>عدد الفواتير</th>
          <th>إجمالي المبيعات</th>
          <th>الدين المستحق</th>
          <th>الحالة</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
      <?php foreach($rows as $r): ?>
      <tr data-name="<?= strtolower(e($r['name'])) ?>" data-debt="<?= $r['debt'] > 0 ? 'debtor' : 'clear' ?>">
        <td>
          <div style="display:flex;align-items:center;gap:10px">
            <div style="width:34px;height:34px;background:linear-gradient(135deg,var(--blue),var(--teal));border-radius:9px;display:flex;align-items:center;justify-content:center;font-weight:700;color:#fff;font-size:13px;flex-shrink:0">
              <?= mb_substr($r['name'], 0, 1) ?>
            </div>
            <span class="fw-bold"><?= e($r['name']) ?></span>
          </div>
        </td>
        <td style="color:var(--text-dim)"><?= e($r['neighborhood'] ?? '—') ?></td>
        <td><?= $r['invoices'] ?></td>
        <td class="fw-bold text-blue"><?= number_format($r['total_sales'], 2) ?></td>
        <td class="<?= $r['debt'] > 0 ? 'text-red fw-bold' : 'text-green' ?>">
          <?= $r['debt'] > 0 ? number_format($r['debt'], 2) : '—' ?>
        </td>
        <td>
          <?php if($r['debt'] > 0): ?>
            <span class="badge badge-danger">مدين</span>
          <?php else: ?>
            <span class="badge badge-success">مسدَّد</span>
          <?php endif; ?>
        </td>
        <td>
          <a href="/customers/show?id=<?= /* need customer id */ 0 ?>" class="btn btn-sm btn-ghost">
            <i class="bi bi-eye"></i>
          </a>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>
</div>

<script>
function filterCust() {
  const q      = document.getElementById('custSearch').value.toLowerCase();
  const filter = document.getElementById('custFilter').value;
  document.querySelectorAll('#custTable tbody tr').forEach(tr => {
    const nameMatch   = tr.dataset.name.includes(q);
    const filterMatch = !filter || tr.dataset.debt === filter;
    tr.style.display  = (nameMatch && filterMatch) ? '' : 'none';
  });
}
</script>
