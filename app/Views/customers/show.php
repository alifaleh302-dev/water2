<?php $page_title = 'كشف حساب الزبون'; $breadcrumb = 'الزبائن > ' . e($customer['name']); $breadcrumb_icon = 'bi-person-lines-fill'; ?>

<?php
// Calculate totals
$totalInvoices = count($invoices);
$totalSales    = array_sum(array_column($invoices, 'net_amount'));
$totalPaid     = array_sum(array_column($invoices, 'paid_amount'));
$totalDue      = array_sum(array_column($invoices, 'due_amount'));
$debtLimit     = (int) Database::setting('debt_limit_alert', 5000);
?>

<!-- Customer Header -->
<div style="display:grid;grid-template-columns:1fr auto;gap:16px;margin-bottom:20px;align-items:start">
  <div style="display:flex;align-items:center;gap:16px">
    <div style="width:64px;height:64px;background:linear-gradient(135deg,var(--blue),var(--teal));border-radius:18px;display:flex;align-items:center;justify-content:center;font-size:28px;font-weight:900;color:#fff;flex-shrink:0">
      <?= mb_substr($customer['name'], 0, 1) ?>
    </div>
    <div>
      <h2 style="font-size:22px;font-weight:900;margin-bottom:4px"><?= e($customer['name']) ?></h2>
      <div style="display:flex;gap:16px;font-size:13px;color:var(--text-muted)">
        <?php if($customer['phone']): ?>
        <span><i class="bi bi-telephone"></i> <span style="direction:ltr;display:inline-block"><?= e($customer['phone']) ?></span></span>
        <?php endif; ?>
        <?php if($customer['neighborhood']): ?>
        <span><i class="bi bi-geo-alt"></i> <?= e($customer['neighborhood']) ?></span>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <div style="display:flex;gap:8px" class="breadcrumb-actions">
    <button class="btn btn-ghost print-only" onclick="window.print()" style="color:var(--text)">
      <i class="bi bi-printer"></i> طباعة (PDF)
    </button>
    <?php if($totalDue > 0): ?>
    <button class="btn btn-success" onclick="openDebtModal()">
      <i class="bi bi-cash-coin"></i> تسديد الدين
    </button>
    <?php endif; ?>
    <a href="/customers" class="btn btn-ghost"><i class="bi bi-arrow-right"></i> رجوع</a>
  </div>
</div>

<!-- KPI Summary -->
<div class="kpi-grid" style="margin-bottom:20px">
  <div class="kpi-card blue">
    <div class="kpi-icon"><i class="bi bi-receipt"></i></div>
    <div class="kpi-label">إجمالي الفواتير</div>
    <div class="kpi-value"><?= $totalInvoices ?></div>
    <div class="kpi-sub">فاتورة منذ بداية التعامل</div>
  </div>
  <div class="kpi-card teal">
    <div class="kpi-icon"><i class="bi bi-graph-up"></i></div>
    <div class="kpi-label">إجمالي المبيعات</div>
    <div class="kpi-value"><?= money($totalSales) ?></div>
    <div class="kpi-sub">ريال</div>
  </div>
  <div class="kpi-card <?= $totalDue > $debtLimit ? 'red' : ($totalDue > 0 ? 'orange' : 'teal') ?>">
    <div class="kpi-icon"><i class="bi bi-clock-history"></i></div>
    <div class="kpi-label">الدين الحالي</div>
    <div class="kpi-value"><?= money($totalDue) ?></div>
    <div class="kpi-sub"><?= $totalDue > $debtLimit ? '⚠️ تجاوز السقف الائتماني' : 'ريال مستحق' ?></div>
  </div>
  <div class="kpi-card blue">
    <div class="kpi-icon"><i class="bi bi-wallet2"></i></div>
    <div class="kpi-label">إجمالي المدفوع (تاريخي)</div>
    <div class="kpi-value"><?= money($customer['total_lifetime_paid']) ?></div>
    <div class="kpi-sub">منذ بداية التعامل</div>
  </div>
</div>

<!-- Invoices + Settlements Grid -->
<div class="grid-2">

  <!-- Invoices Table -->
  <div class="panel">
    <div class="panel-header">
      <div class="panel-title"><i class="bi bi-receipt"></i> الفواتير</div>
      <div style="display:flex;gap:8px">
        <select class="form-control" style="width:120px" id="invFilter" onchange="filterInvoices()">
          <option value="">الكل</option>
          <option value="Unpaid">غير مسددة</option>
          <option value="Partial">جزئية</option>
          <option value="Paid">مسددة</option>
        </select>
      </div>
    </div>
    <div class="panel-body-np table-wrap">
      <table id="invTable">
        <thead><tr>
          <th>#</th><th>التاريخ</th><th>السائق</th><th>الكمية م³</th>
          <th>الإجمالي</th><th>المدفوع</th><th>الدين</th><th>الحالة</th>
        </tr></thead>
        <tbody>
        <?php foreach($invoices as $inv): ?>
        <tr data-status="<?= e($inv['status']) ?>">
          <td style="color:var(--text-dim)">#<?= $inv['id'] ?></td>
          <td style="font-size:11px"><?= date('d/m/Y', strtotime($inv['invoice_date'])) ?></td>
          <td style="font-size:12px"><?= e($inv['driver_name']) ?></td>
          <td><?= number_format($inv['quantity_m3'],1) ?></td>
          <td class="fw-bold"><?= money($inv['net_amount']) ?></td>
          <td class="text-green"><?= money($inv['paid_amount']) ?></td>
          <td class="<?= $inv['due_amount']>0?'text-red fw-bold':'' ?>">
            <?= money($inv['due_amount']) ?>
          </td>
          <td>
            <?php match($inv['status']) {
              'Paid'    => print('<span class="badge badge-success">مسددة</span>'),
              'Partial' => print('<span class="badge badge-warning">جزئية</span>'),
              default   => print('<span class="badge badge-danger">غير مسددة</span>'),
            }; ?>
          </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr style="border-top:2px solid var(--border-2);background:rgba(255,255,255,.02)">
            <td colspan="4" class="fw-bold" style="padding:10px 14px">المجموع</td>
            <td class="fw-bold text-blue"><?= money($totalSales) ?></td>
            <td class="fw-bold text-green"><?= money($totalPaid) ?></td>
            <td class="fw-bold text-red"><?= money($totalDue) ?></td>
            <td></td>
          </tr>
        </tfoot>
      </table>
    </div>
  </div>

  <!-- Settlements History -->
  <div class="panel">
    <div class="panel-header">
      <div class="panel-title"><i class="bi bi-clock-history"></i> سجل التسديدات (FIFO)</div>
    </div>
    <div class="panel-body-np">
      <?php if(empty($settlements)): ?>
        <div class="empty-state"><i class="bi bi-inbox"></i> لا توجد تسديدات مسجلة</div>
      <?php else: ?>
      <div class="table-wrap">
        <table>
          <thead><tr><th>تاريخ التسديد</th><th>المبلغ المخصص</th><th>يغطي فاتورة</th></tr></thead>
          <tbody>
          <?php foreach($settlements as $s): ?>
          <tr>
            <td style="font-size:12px"><?= date('d/m/Y H:i', strtotime($s['settlement_date'])) ?></td>
            <td class="fw-bold text-green"><?= money($s['amount_allocated']) ?></td>
            <td style="font-size:11px;color:var(--text-dim)">فاتورة <?= date('d/m/Y', strtotime($s['invoice_ref'])) ?></td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>

    <!-- Debt Progress -->
    <?php if($totalSales > 0): ?>
    <div style="padding:16px;border-top:1px solid var(--border)">
      <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:8px">
        <span>نسبة التحصيل</span>
        <span class="fw-bold text-green"><?= round($totalPaid/$totalSales*100) ?>%</span>
      </div>
      <div class="progress" style="height:8px">
        <div class="progress-bar green" style="width:<?= round($totalPaid/$totalSales*100) ?>%"></div>
      </div>
      <div style="display:flex;justify-content:space-between;font-size:11px;margin-top:6px;color:var(--text-dim)">
        <span>مُحصَّل: <?= money($totalPaid) ?> ر.س</span>
        <span>متبقي: <?= money($totalDue) ?> ر.س</span>
      </div>
    </div>
    <?php endif; ?>
  </div>
</div>

<!-- Debt Settle Modal -->
<div class="modal-overlay" id="debtModal" style="display:none">
  <div class="modal-box" style="max-width:440px">
    <div class="modal-header">
      <span class="modal-title"><i class="bi bi-cash-coin" style="color:var(--teal)"></i> تسديد دين — <?= e($customer['name']) ?></span>
      <button class="modal-close" onclick="closeModal('debtModal')"><i class="bi bi-x-lg"></i></button>
    </div>
    <div class="modal-body">
      <div style="background:rgba(255,69,58,.08);border:1px solid rgba(255,69,58,.2);border-radius:8px;padding:12px;margin-bottom:16px">
        <div style="font-size:13px;color:var(--text-muted)">إجمالي الدين الحالي:</div>
        <div style="font-size:24px;font-weight:900;color:var(--red)"><?= money($totalDue) ?> ر.س</div>
        <div style="font-size:11px;color:var(--text-dim);margin-top:4px">سيتم التوزيع تلقائياً: الأقدم فالأقدم (FIFO)</div>
      </div>
      <div class="form-group">
        <label class="form-label">المبلغ المسدَّد (ر.س)</label>
        <input type="number" class="form-control" id="settleAmount" step="0.01" min="1" max="<?= $totalDue ?>" placeholder="0.00">
      </div>
      <div style="display:flex;gap:8px;margin-top:8px">
        <button class="btn btn-ghost btn-sm" onclick="document.getElementById('settleAmount').value=<?= $totalDue ?>">
          تسديد الكامل
        </button>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeModal('debtModal')">إلغاء</button>
      <button class="btn btn-success" onclick="submitSettle()"><i class="bi bi-check-lg"></i> تأكيد التسديد</button>
    </div>
  </div>
</div>

<script>
function filterInvoices() {
  const status = document.getElementById('invFilter').value;
  document.querySelectorAll('#invTable tbody tr').forEach(tr => {
    tr.style.display = (!status || tr.dataset.status === status) ? '' : 'none';
  });
}
function openDebtModal() { openModal('debtModal'); }
async function submitSettle() {
  const amount = document.getElementById('settleAmount').value;
  if (!amount || amount <= 0) { showToast('أدخل مبلغاً صحيحاً', 'error'); return; }
  const fd = new FormData();
  fd.append('customer_id', <?= $customer['id'] ?>);
  fd.append('amount', amount);
  const {ok, data} = await postForm('/settlements/debt', fd);
  showToast(data.message, ok ? 'success' : 'error');
  if (ok) setTimeout(() => location.reload(), 900);
}
</script>
