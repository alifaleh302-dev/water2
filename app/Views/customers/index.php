<?php $page_title='الزبائن'; $breadcrumb='الزبائن'; $breadcrumb_icon='bi-people'; ?>
<?php
$breadcrumb_actions = '<button class="btn btn-primary" onclick="openModal(\'addCustomerModal\')"><i class="bi bi-plus-lg"></i> زبون جديد</button>';
?>
<div class="panel">
  <div class="panel-header">
    <div class="panel-title"><i class="bi bi-people"></i> قائمة الزبائن</div>
    <input type="text" class="form-control" style="width:220px" placeholder="بحث..." oninput="searchTable(this.value,'custTable')">
  </div>
  <div class="panel-body-np table-wrap">
    <table id="custTable">
      <thead><tr>
        <th>#</th><th>الاسم</th><th>الهاتف</th><th>الحي</th>
        <th>إجمالي الفواتير</th><th>الدين الحالي</th><th>إجمالي المدفوع</th><th>آخر طلب</th><th></th>
      </tr></thead>
      <tbody>
      <?php foreach($customers as $c): ?>
      <tr>
        <td style="color:var(--text-dim)"><?= $c['id'] ?></td>
        <td class="fw-bold"><?= e($c['name']) ?></td>
        <td style="direction:ltr"><?= e($c['phone'] ?? '') ?></td>
        <td><?= e($c['neighborhood'] ?? '') ?></td>
        <td><?= $c['invoice_count'] ?></td>
        <td>
          <?php if($c['current_debt'] > $debtLimit): ?>
            <span class="badge badge-danger"><?= money($c['current_debt']) ?> ⚠️</span>
          <?php elseif($c['current_debt'] > 0): ?>
            <span class="badge badge-warning"><?= money($c['current_debt']) ?></span>
          <?php else: ?>
            <span class="badge badge-success">لا ديون</span>
          <?php endif; ?>
        </td>
        <td class="text-green"><?= money($c['total_lifetime_paid']) ?></td>
        <td style="font-size:11px;color:var(--text-dim)"><?= $c['last_order'] ? date('d/m/Y', strtotime($c['last_order'])) : '—' ?></td>
        <td>
          <a href="/customers/show?id=<?= $c['id'] ?>" class="btn btn-sm btn-ghost"><i class="bi bi-eye"></i></a>
          <?php if($c['current_debt'] > 0): ?>
          <button class="btn btn-sm btn-primary" onclick="openDebtModal(<?= $c['id'] ?>,'<?= e($c['name']) ?>',<?= $c['current_debt'] ?>)">
            <i class="bi bi-cash"></i> تسديد
          </button>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Add Customer Modal -->
<div class="modal-overlay" id="addCustomerModal" style="display:none">
  <div class="modal-box" style="max-width:440px">
    <div class="modal-header">
      <span class="modal-title">إضافة زبون جديد</span>
      <button class="modal-close" onclick="closeModal('addCustomerModal')"><i class="bi bi-x-lg"></i></button>
    </div>
    <div class="modal-body">
      <div class="form-group"><label class="form-label">الاسم *</label><input type="text" class="form-control" id="cust_name" placeholder="اسم الزبون أو المحل"></div>
      <div class="form-group"><label class="form-label">رقم الجوال</label><input type="tel" class="form-control" id="cust_phone" placeholder="05xxxxxxxx"></div>
      <div class="form-group"><label class="form-label">الحي / المنطقة</label><input type="text" class="form-control" id="cust_neighborhood" placeholder="الحي"></div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeModal('addCustomerModal')">إلغاء</button>
      <button class="btn btn-primary" onclick="addCustomer()"><i class="bi bi-plus-lg"></i> إضافة</button>
    </div>
  </div>
</div>

<!-- Debt Settle Modal -->
<div class="modal-overlay" id="debtSettleModal" style="display:none">
  <div class="modal-box" style="max-width:420px">
    <div class="modal-header">
      <span class="modal-title"><i class="bi bi-cash-coin" style="color:var(--teal)"></i> تسديد دين</span>
      <button class="modal-close" onclick="closeModal('debtSettleModal')"><i class="bi bi-x-lg"></i></button>
    </div>
    <div class="modal-body">
      <div style="background:rgba(255,69,58,.08);border:1px solid rgba(255,69,58,.2);border-radius:8px;padding:12px;margin-bottom:16px;font-size:13px">
        <strong id="debtCustName"></strong> — إجمالي الدين: <strong id="debtTotal" class="text-red"></strong> ر.س
      </div>
      <input type="hidden" id="debtCustId">
      <div class="form-group">
        <label class="form-label">المبلغ المسدَّد (ر.س)</label>
        <input type="number" class="form-control" id="debtAmount" step="0.01" min="1" placeholder="0.00">
        <small style="color:var(--text-dim);font-size:11px;margin-top:4px;display:block">سيتم التوزيع تلقائياً على الفواتير الأقدم فالأقدم (FIFO)</small>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeModal('debtSettleModal')">إلغاء</button>
      <button class="btn btn-success" onclick="submitDebt()"><i class="bi bi-check-lg"></i> تأكيد التسديد</button>
    </div>
  </div>
</div>

<script>
function searchTable(q, tableId) {
  q = q.toLowerCase();
  document.querySelectorAll(`#${tableId} tbody tr`).forEach(tr => {
    tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
  });
}
async function addCustomer() {
  const fd = new FormData();
  fd.append('name', document.getElementById('cust_name').value);
  fd.append('phone', document.getElementById('cust_phone').value);
  fd.append('neighborhood', document.getElementById('cust_neighborhood').value);
  const {ok, data} = await postForm('/customers/store', fd);
  showToast(data.message, ok ? 'success' : 'error');
  if (ok) setTimeout(() => location.reload(), 800);
}
function openDebtModal(id, name, debt) {
  document.getElementById('debtCustId').value = id;
  document.getElementById('debtCustName').textContent = name;
  document.getElementById('debtTotal').textContent = Number(debt).toLocaleString('ar-SA');
  document.getElementById('debtAmount').value = '';
  document.getElementById('debtAmount').max = debt;
  openModal('debtSettleModal');
}
async function submitDebt() {
  const fd = new FormData();
  fd.append('customer_id', document.getElementById('debtCustId').value);
  fd.append('amount', document.getElementById('debtAmount').value);
  const {ok, data} = await postForm('/settlements/debt', fd);
  showToast(data.message, ok ? 'success' : 'error');
  if (ok) setTimeout(() => location.reload(), 900);
}
</script>
