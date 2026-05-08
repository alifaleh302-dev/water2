<?php $page_title='الرحلات'; $breadcrumb='العمليات > الحملات والرحلات'; $breadcrumb_icon='bi-truck'; ?>
<?php
$breadcrumb_actions = '
<button class="btn btn-primary" onclick="openModal(\'newTripModal\')">
  <i class="bi bi-plus-lg"></i> حملة جديدة
</button>';
?>

<!-- Trips Table -->
<div class="panel">
  <div class="panel-header">
    <div class="panel-title"><i class="bi bi-truck"></i> جميع الرحلات</div>
    <div style="display:flex;gap:8px">
      <select class="form-control" style="width:140px" id="filterStatus" onchange="filterTrips()">
        <option value="">كل الحالات</option>
        <option value="Open">مفتوحة</option>
        <option value="Closed">مغلقة</option>
      </select>
    </div>
  </div>
  <div class="panel-body-np table-wrap">
    <table id="tripsTable">
      <thead><tr>
        <th>#</th><th>التاريخ</th><th>السائق</th><th>الناقلة</th>
        <th>الفواتير</th><th>إجمالي المبيعات</th><th>المحصل</th><th>الدين</th>
        <th>العمولة</th><th>الحالة</th><th>الإجراءات</th>
      </tr></thead>
      <tbody>
      <?php foreach($trips as $t): ?>
      <tr data-status="<?= e($t['status']) ?>">
        <td style="color:var(--text-dim)">#<?= $t['id'] ?></td>
        <td style="font-size:12px"><?= date('d/m/Y H:i', strtotime($t['trip_date'])) ?></td>
        <td class="fw-bold"><?= e($t['driver_name']) ?></td>
        <td><span class="badge badge-info"><?= e($t['plate_number']) ?></span><br><small style="color:var(--text-dim)"><?= $t['capacity_m3'] ?> م³</small></td>
        <td style="text-align:center"><?= $t['invoice_count'] ?></td>
        <td class="fw-bold text-green"><?= money($t['total_sales']) ?></td>
        <td class="text-blue"><?= money($t['total_paid']) ?></td>
        <td class="<?= $t['total_due']>0?'text-red':'' ?>"><?= money($t['total_due']) ?></td>
        <td><?= money($t['commission_amount']) ?></td>
        <td>
          <?php if($t['status']==='Open'): ?>
            <span class="badge badge-warning"><i class="bi bi-circle-fill" style="font-size:7px"></i> مفتوحة</span>
          <?php else: ?>
            <span class="badge badge-success"><i class="bi bi-check-circle"></i> مغلقة</span>
          <?php endif; ?>
        </td>
        <td>
          <?php if($t['status']==='Open'): ?>
          <button class="btn btn-sm btn-primary" onclick="openCollect(<?= $t['id'] ?>,'<?= e($t['driver_name']) ?>')">
            <i class="bi bi-cash"></i> تحصيل
          </button>
          <button class="btn btn-sm btn-ghost" onclick="closeTrip(<?= $t['id'] ?>)">
            <i class="bi bi-lock"></i>
          </button>
          <?php else: ?>
          <span style="color:var(--text-dim);font-size:12px">—</span>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- NEW TRIP MODAL -->
<div class="modal-overlay" id="newTripModal" style="display:none">
  <div class="modal-box" style="max-width:480px">
    <div class="modal-header">
      <span class="modal-title"><i class="bi bi-truck" style="color:var(--blue)"></i> إنشاء حملة جديدة</span>
      <button class="modal-close" onclick="closeModal('newTripModal')"><i class="bi bi-x-lg"></i></button>
    </div>
    <div class="modal-body">
      <div class="form-group">
        <label class="form-label">السائق</label>
        <select class="form-control" id="nt_driver" onchange="autoCommission()">
          <option value="">اختر السائق</option>
          <?php foreach($drivers as $d): ?>
          <option value="<?= $d['id'] ?>"><?= e($d['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">الناقلة</label>
        <select class="form-control" id="nt_truck" onchange="autoCommission()">
          <option value="">اختر الناقلة</option>
          <?php foreach($trucks as $tk): ?>
          <option value="<?= $tk['id'] ?>" data-cap="<?= $tk['capacity_m3'] ?>"><?= e($tk['plate_number']) ?> (<?= $tk['capacity_m3'] ?> م³)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">العمولة (ريال)</label>
        <input type="number" class="form-control" id="nt_commission" value="0" min="0">
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeModal('newTripModal')">إلغاء</button>
      <button class="btn btn-primary" onclick="createTrip()"><i class="bi bi-plus-lg"></i> إنشاء الرحلة</button>
    </div>
  </div>
</div>

<!-- COLLECTION MODAL -->
<div class="modal-overlay" id="collectModal" style="display:none">
  <div class="modal-box" style="max-width:900px">
    <div class="modal-header">
      <span class="modal-title"><i class="bi bi-cash-stack" style="color:var(--teal)"></i> تحصيل رحلة — <span id="collectDriverName"></span></span>
      <button class="modal-close" onclick="closeModal('collectModal')"><i class="bi bi-x-lg"></i></button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="collectTripId">
      <div style="margin-bottom:12px;display:flex;justify-content:space-between;align-items:center">
        <span style="color:var(--text-muted);font-size:13px">أدخل تفاصيل مبيعات الرحلة لكل زبون:</span>
        <button class="btn btn-ghost btn-sm" onclick="addCollectionRow()"><i class="bi bi-plus-lg"></i> إضافة زبون</button>
      </div>
      <div class="table-wrap">
        <table class="collection-table" id="collectTable">
          <thead>
            <tr style="font-size:11px;color:var(--text-dim)">
              <th style="min-width:200px">الزبون</th>
              <th style="width:90px">الكمية م³</th>
              <th style="width:110px">الإجمالي (ر.س)</th>
              <th style="width:110px">المدفوع (ر.س)</th>
              <th style="width:100px">الدين</th>
              <th style="width:40px"></th>
            </tr>
          </thead>
          <tbody id="collectBody"></tbody>
          <tfoot>
            <tr style="border-top:2px solid var(--border-2)">
              <td colspan="2" style="font-weight:700;padding:10px 8px">الإجمالي</td>
              <td><span id="totalSales" class="text-teal fw-bold">0</span></td>
              <td><span id="totalPaid"  class="text-green fw-bold">0</span></td>
              <td><span id="totalDue"   class="text-red fw-bold">0</span></td>
              <td></td>
            </tr>
          </tfoot>
        </table>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeModal('collectModal')">إلغاء</button>
      <button class="btn btn-success" onclick="submitCollection()"><i class="bi bi-save"></i> حفظ وتصفية</button>
    </div>
  </div>
</div>

<script>
const CUSTOMERS = <?= json_encode($customers, JSON_UNESCAPED_UNICODE) ?>;
const WATER_PRICE = <?= (float)$waterPrice ?>;
const COMMISSION_6  = <?= (float)(Database::setting('commission_6m3',150)) ?>;
const COMMISSION_12 = <?= (float)(Database::setting('commission_12m3',280)) ?>;

function filterTrips() {
  const status = document.getElementById('filterStatus').value;
  document.querySelectorAll('#tripsTable tbody tr').forEach(tr => {
    tr.style.display = (!status || tr.dataset.status === status) ? '' : 'none';
  });
}

function autoCommission() {
  const sel = document.getElementById('nt_truck');
  const opt = sel.options[sel.selectedIndex];
  const cap  = parseFloat(opt?.dataset.cap || 0);
  document.getElementById('nt_commission').value = cap >= 10 ? COMMISSION_12 : COMMISSION_6;
}

async function createTrip() {
  const fd = new FormData();
  fd.append('driver_id', document.getElementById('nt_driver').value);
  fd.append('truck_id',  document.getElementById('nt_truck').value);
  fd.append('commission_amount', document.getElementById('nt_commission').value);
  const {ok,data} = await postForm('/trips/store', fd);
  showToast(data.message, ok ? 'success' : 'error');
  if (ok) setTimeout(() => location.reload(), 800);
}

function openCollect(tripId, driverName) {
  document.getElementById('collectTripId').value   = tripId;
  document.getElementById('collectDriverName').textContent = driverName;
  document.getElementById('collectBody').innerHTML = '';
  addCollectionRow();
  openModal('collectModal');
}

let rowIndex = 0;
function addCollectionRow() {
  const ri = rowIndex++;
  const options = CUSTOMERS.map(c => `<option value="${c.id}">${c.name}${c.phone?' ('+c.phone+')':''}</option>`).join('');
  const tr = document.createElement('tr');
  tr.id = `row_${ri}`;
  tr.innerHTML = `
    <td><select class="form-control cust-sel" onchange="fillLastInvoice(${ri})">
      <option value="">اختر الزبون</option>${options}</select></td>
    <td><input type="number" class="form-control qty-inp" step="0.5" min="0" value="6"
         oninput="calcRow(${ri})" placeholder="م³"></td>
    <td><input type="number" class="form-control total-inp" step="0.01" min="0"
         oninput="calcRowFromTotal(${ri})" placeholder="الإجمالي"></td>
    <td><input type="number" class="form-control paid-inp" step="0.01" min="0" value="0"
         oninput="calcRow(${ri})" placeholder="المدفوع"></td>
    <td><span class="auto-due" id="due_${ri}">0</span></td>
    <td><button class="btn btn-icon btn-ghost" onclick="removeRow(${ri})"><i class="bi bi-trash"></i></button></td>
  `;
  document.getElementById('collectBody').appendChild(tr);
  calcRow(ri);
}

function removeRow(ri) {
  document.getElementById(`row_${ri}`)?.remove();
  updateTotals();
}

function calcRow(ri) {
  const tr    = document.getElementById(`row_${ri}`);
  if (!tr) return;
  const qty   = parseFloat(tr.querySelector('.qty-inp').value) || 0;
  const total = qty * WATER_PRICE;
  tr.querySelector('.total-inp').value = total.toFixed(2);
  const paid  = parseFloat(tr.querySelector('.paid-inp').value) || 0;
  const due   = Math.max(0, total - paid);
  document.getElementById(`due_${ri}`).textContent = due.toLocaleString('ar-SA');
  updateTotals();
}

function calcRowFromTotal(ri) {
  const tr    = document.getElementById(`row_${ri}`);
  if (!tr) return;
  const total = parseFloat(tr.querySelector('.total-inp').value) || 0;
  const paid  = parseFloat(tr.querySelector('.paid-inp').value) || 0;
  const due   = Math.max(0, total - paid);
  document.getElementById(`due_${ri}`).textContent = due.toLocaleString('ar-SA');
  updateTotals();
}

function updateTotals() {
  let ts=0, tp=0, td=0;
  document.querySelectorAll('#collectBody tr').forEach((tr,i) => {
    ts += parseFloat(tr.querySelector('.total-inp')?.value) || 0;
    tp += parseFloat(tr.querySelector('.paid-inp')?.value)  || 0;
    const dueEl = tr.querySelector('[id^="due_"]');
    td += parseFloat(dueEl?.textContent?.replace(/,/g,'')) || 0;
  });
  document.getElementById('totalSales').textContent = ts.toLocaleString('ar-SA');
  document.getElementById('totalPaid').textContent  = tp.toLocaleString('ar-SA');
  document.getElementById('totalDue').textContent   = td.toLocaleString('ar-SA');
}

async function submitCollection() {
  const tripId  = document.getElementById('collectTripId').value;
  const entries = [];
  let valid = true;
  document.querySelectorAll('#collectBody tr').forEach(tr => {
    const custId = tr.querySelector('.cust-sel')?.value;
    const qty    = parseFloat(tr.querySelector('.qty-inp')?.value) || 0;
    const total  = parseFloat(tr.querySelector('.total-inp')?.value) || 0;
    const paid   = parseFloat(tr.querySelector('.paid-inp')?.value) || 0;
    if (!custId) { valid = false; return; }
    entries.push({ customer_id: custId, quantity_m3: qty, total_amount: total, paid_amount: paid });
  });
  if (!valid || !entries.length) { showToast('تأكد من اختيار الزبون لكل صف', 'error'); return; }

  const fd = new FormData();
  fd.append('trip_id', tripId);
  fd.append('entries', JSON.stringify(entries));
  const {ok, data} = await postForm('/trips/settle', fd);
  showToast(data.message, ok ? 'success' : 'error');
  if (ok) setTimeout(() => location.reload(), 900);
}

async function closeTrip(tripId) {
  showConfirm('إغلاق الرحلة', 'هل تريد إغلاق هذه الرحلة نهائياً؟', async () => {
    const fd = new FormData();
    fd.append('trip_id', tripId);
    const {ok, data} = await postForm('/trips/close', fd);
    showToast(data.message, ok ? 'success' : 'error');
    if (ok) setTimeout(() => location.reload(), 800);
  });
}
</script>
