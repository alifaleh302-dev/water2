<?php $page_title='الموردون'; $breadcrumb='المحاسبة > الموردون'; $breadcrumb_icon='bi-building'; ?>
<?php $breadcrumb_actions = '<button class="btn btn-primary" onclick="openModal(\'addSupplierModal\')"><i class="bi bi-plus-lg"></i> مورد جديد</button>
<button class="btn btn-ghost" onclick="openModal(\'addPurchaseModal\')"><i class="bi bi-cart-plus"></i> فاتورة شراء</button>'; ?>

<div class="grid-2" style="margin-bottom:16px">
  <!-- Suppliers -->
  <div class="panel">
    <div class="panel-header"><div class="panel-title"><i class="bi bi-building"></i> الموردون</div></div>
    <div class="panel-body-np table-wrap">
      <table>
        <thead><tr><th>#</th><th>الاسم</th><th>الهاتف</th><th>الرصيد (نستحق)</th><th></th></tr></thead>
        <tbody>
        <?php foreach($suppliers as $s): ?>
        <tr>
          <td style="color:var(--text-dim)"><?= $s['id'] ?></td>
          <td class="fw-bold"><?= e($s['name']) ?></td>
          <td style="direction:ltr"><?= e($s['phone']??'') ?></td>
          <td class="<?= $s['balance']>0?'text-red fw-bold':'' ?>"><?= money($s['balance']) ?></td>
          <td>
            <?php if($s['balance']>0): ?>
            <button class="btn btn-sm btn-success" onclick="openPaySupplier(<?= $s['id'] ?>,'<?= e($s['name']) ?>',<?= $s['balance'] ?>)">
              <i class="bi bi-cash"></i> سداد
            </button>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Purchase Invoices -->
  <div class="panel">
    <div class="panel-header"><div class="panel-title"><i class="bi bi-receipt"></i> فواتير الشراء</div></div>
    <div class="panel-body-np table-wrap">
      <table>
        <thead><tr><th>#</th><th>المورد</th><th>التاريخ</th><th>الإجمالي</th><th>المسدد</th><th>المتبقي</th><th>الحالة</th></tr></thead>
        <tbody>
        <?php foreach($purchaseInvoices as $pi): ?>
        <tr>
          <td style="color:var(--text-dim)">#<?= $pi['id'] ?></td>
          <td class="fw-bold"><?= e($pi['supplier_name']) ?></td>
          <td style="font-size:12px"><?= date('d/m/Y', strtotime($pi['invoice_date'])) ?></td>
          <td><?= money($pi['total_amount']) ?></td>
          <td class="text-green"><?= money($pi['paid_amount']) ?></td>
          <td class="<?= $pi['due_amount']>0?'text-red fw-bold':'' ?>"><?= money($pi['due_amount']) ?></td>
          <td>
            <?php match($pi['status']) {
              'Paid'    => print('<span class="badge badge-success">مسددة</span>'),
              'Partial' => print('<span class="badge badge-warning">جزئية</span>'),
              default   => print('<span class="badge badge-danger">غير مسددة</span>'),
            }; ?>
          </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Add Supplier Modal -->
<div class="modal-overlay" id="addSupplierModal" style="display:none">
  <div class="modal-box" style="max-width:420px">
    <div class="modal-header"><span class="modal-title">إضافة مورد</span>
      <button class="modal-close" onclick="closeModal('addSupplierModal')"><i class="bi bi-x-lg"></i></button></div>
    <div class="modal-body">
      <div class="form-group"><label class="form-label">اسم المورد *</label><input type="text" class="form-control" id="sup_name"></div>
      <div class="form-group"><label class="form-label">الهاتف</label><input type="tel" class="form-control" id="sup_phone"></div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeModal('addSupplierModal')">إلغاء</button>
      <button class="btn btn-primary" onclick="addSupplier()">إضافة</button>
    </div>
  </div>
</div>

<!-- Add Purchase Invoice Modal -->
<div class="modal-overlay" id="addPurchaseModal" style="display:none">
  <div class="modal-box" style="max-width:480px">
    <div class="modal-header"><span class="modal-title"><i class="bi bi-cart-plus" style="color:var(--teal)"></i> فاتورة شراء جديدة</span>
      <button class="modal-close" onclick="closeModal('addPurchaseModal')"><i class="bi bi-x-lg"></i></button></div>
    <div class="modal-body">
      <div class="form-group"><label class="form-label">المورد *</label>
        <select class="form-control" id="pur_sup">
          <option value="">اختر المورد</option>
          <?php foreach($suppliers as $s): ?><option value="<?= $s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?>
        </select></div>
      <div class="form-row form-row-2">
        <div class="form-group"><label class="form-label">الإجمالي (ر.س)</label><input type="number" class="form-control" id="pur_total" step="0.01" oninput="calcPurchaseDue()"></div>
        <div class="form-group"><label class="form-label">المدفوع الآن (ر.س)</label><input type="number" class="form-control" id="pur_paid" step="0.01" value="0" oninput="calcPurchaseDue()"></div>
      </div>
      <div id="purDueDisplay" style="font-size:13px;color:var(--red);font-weight:700;margin-top:-8px;margin-bottom:12px"></div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeModal('addPurchaseModal')">إلغاء</button>
      <button class="btn btn-primary" onclick="addPurchaseInvoice()"><i class="bi bi-save"></i> حفظ</button>
    </div>
  </div>
</div>

<!-- Pay Supplier Modal -->
<div class="modal-overlay" id="paySupplierModal" style="display:none">
  <div class="modal-box" style="max-width:380px">
    <div class="modal-header"><span class="modal-title">سداد مستحقات مورد</span>
      <button class="modal-close" onclick="closeModal('paySupplierModal')"><i class="bi bi-x-lg"></i></button></div>
    <div class="modal-body">
      <input type="hidden" id="paysup_id">
      <div style="margin-bottom:16px">
        <div style="font-size:13px;color:var(--text-muted)">المورد: <strong id="paysup_name"></strong></div>
        <div style="font-size:13px;color:var(--text-muted)">المستحق: <strong class="text-red" id="paysup_balance"></strong> ر.س</div>
      </div>
      <div class="form-group"><label class="form-label">المبلغ المسدَّد</label>
        <input type="number" class="form-control" id="paysup_amount" step="0.01" placeholder="0.00"></div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeModal('paySupplierModal')">إلغاء</button>
      <button class="btn btn-success" onclick="paySupplier()">تأكيد</button>
    </div>
  </div>
</div>

<script>
function calcPurchaseDue() {
  const total = parseFloat(document.getElementById('pur_total').value) || 0;
  const paid  = parseFloat(document.getElementById('pur_paid').value)  || 0;
  const due   = Math.max(0, total - paid);
  document.getElementById('purDueDisplay').textContent = due > 0 ? `المتبقي: ${due.toLocaleString('ar-SA')} ر.س` : '';
}
function openPaySupplier(id, name, balance) {
  document.getElementById('paysup_id').value = id;
  document.getElementById('paysup_name').textContent    = name;
  document.getElementById('paysup_balance').textContent = Number(balance).toLocaleString('ar-SA');
  openModal('paySupplierModal');
}
async function addSupplier() {
  const fd = new FormData();
  fd.append('name',  document.getElementById('sup_name').value);
  fd.append('phone', document.getElementById('sup_phone').value);
  const {ok,data} = await postForm('/suppliers/store', fd);
  showToast(data.message, ok?'success':'error');
  if(ok) setTimeout(()=>location.reload(), 800);
}
async function addPurchaseInvoice() {
  const fd = new FormData();
  fd.append('supplier_id',   document.getElementById('pur_sup').value);
  fd.append('total_amount',  document.getElementById('pur_total').value);
  fd.append('paid_amount',   document.getElementById('pur_paid').value);
  const {ok,data} = await postForm('/suppliers/invoice/store', fd);
  showToast(data.message, ok?'success':'error');
  if(ok) setTimeout(()=>location.reload(), 800);
}
async function paySupplier() {
  const fd = new FormData();
  fd.append('supplier_id', document.getElementById('paysup_id').value);
  fd.append('amount',      document.getElementById('paysup_amount').value);
  const {ok,data} = await postForm('/suppliers/pay', fd);
  showToast(data.message, ok?'success':'error');
  if(ok) setTimeout(()=>location.reload(), 800);
}
</script>
