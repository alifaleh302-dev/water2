<?php $page_title='تسديد الديون'; $breadcrumb='العمليات > تسديد الديون'; $breadcrumb_icon='bi-cash-coin'; ?>
<?php
$breadcrumb_actions = '<button class="btn btn-primary" onclick="openModal(\'newSettleModal\')"><i class="bi bi-plus-lg"></i> تسديد جديد</button>';

// Summary stats
$totalSettled   = array_sum(array_column($settlements, 'total_amount_received'));
$totalDebt      = array_sum(array_column($customers, 'total_debt'));
$debtorsCount   = count($customers);
?>

<!-- KPI Summary -->
<div class="kpi-grid" style="margin-bottom:20px">
  <div class="kpi-card blue">
    <div class="kpi-icon"><i class="bi bi-people-fill"></i></div>
    <div class="kpi-label">عدد المدينين</div>
    <div class="kpi-value"><?= $debtorsCount ?></div>
    <div class="kpi-sub">زبون لديه دين مستحق</div>
  </div>
  <div class="kpi-card red">
    <div class="kpi-icon"><i class="bi bi-exclamation-circle"></i></div>
    <div class="kpi-label">إجمالي الديون المستحقة</div>
    <div class="kpi-value"><?= number_format($totalDebt, 0, '.', ',') ?></div>
    <div class="kpi-sub">ريال سعودي</div>
  </div>
  <div class="kpi-card teal">
    <div class="kpi-icon"><i class="bi bi-cash-stack"></i></div>
    <div class="kpi-label">إجمالي ما تم تحصيله</div>
    <div class="kpi-value"><?= number_format($totalSettled, 0, '.', ',') ?></div>
    <div class="kpi-sub">منذ البداية</div>
  </div>
  <div class="kpi-card blue">
    <div class="kpi-icon"><i class="bi bi-receipt-cutoff"></i></div>
    <div class="kpi-label">عدد التسديدات</div>
    <div class="kpi-value"><?= count($settlements) ?></div>
    <div class="kpi-sub">آخر 100 تسديد</div>
  </div>
</div>

<div class="grid-2">

  <!-- Debtors List -->
  <div class="panel">
    <div class="panel-header">
      <div class="panel-title"><i class="bi bi-people"></i> قائمة المدينين</div>
      <input type="text" class="form-control" id="debtorSearch" placeholder="بحث..." style="width:180px" oninput="filterDebtors()">
    </div>
    <div class="panel-body-np table-wrap">
      <?php if(empty($customers)): ?>
        <div class="empty-state"><i class="bi bi-emoji-smile"></i> لا توجد ديون مستحقة</div>
      <?php else: ?>
      <table id="debtorTable">
        <thead>
          <tr>
            <th>الزبون</th>
            <th>الهاتف</th>
            <th>الدين المستحق</th>
            <th>إجراء</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach($customers as $c): ?>
        <tr data-name="<?= strtolower(e($c['name'])) ?>">
          <td>
            <div style="display:flex;align-items:center;gap:10px">
              <div style="width:36px;height:36px;background:linear-gradient(135deg,var(--blue),var(--teal));border-radius:10px;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:14px;color:#fff;flex-shrink:0">
                <?= mb_substr($c['name'], 0, 1) ?>
              </div>
              <div>
                <a href="/customers/show?id=<?= $c['id'] ?>" style="color:var(--text);font-weight:700;text-decoration:none"><?= e($c['name']) ?></a>
              </div>
            </div>
          </td>
          <td style="direction:ltr;font-size:12px;color:var(--text-dim)"><?= e($c['phone']??'—') ?></td>
          <td>
            <span style="font-weight:900;color:var(--red);font-size:15px"><?= number_format($c['total_debt'], 0, '.', ',') ?></span>
            <span style="font-size:11px;color:var(--text-dim)"> ر.س</span>
          </td>
          <td>
            <button class="btn btn-sm btn-success"
              onclick="openSettle(<?= $c['id'] ?>, '<?= e($c['name']) ?>', <?= $c['total_debt'] ?>)">
              <i class="bi bi-cash-coin"></i> تسديد
            </button>
          </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>
  </div>

  <!-- Recent Settlements History -->
  <div class="panel">
    <div class="panel-header">
      <div class="panel-title"><i class="bi bi-clock-history"></i> سجل التسديدات الأخيرة</div>
    </div>
    <div class="panel-body-np table-wrap">
      <?php if(empty($settlements)): ?>
        <div class="empty-state"><i class="bi bi-inbox"></i> لا توجد تسديدات بعد</div>
      <?php else: ?>
      <table>
        <thead>
          <tr><th>#</th><th>التاريخ</th><th>السائق/المحصّل</th><th>المبلغ</th><th>المحاسب</th></tr>
        </thead>
        <tbody>
        <?php foreach($settlements as $s): ?>
        <tr>
          <td style="color:var(--text-dim)">#<?= $s['id'] ?></td>
          <td style="font-size:12px"><?= date('d/m/Y H:i', strtotime($s['settlement_date'])) ?></td>
          <td class="fw-bold"><?= e($s['driver_name']) ?></td>
          <td>
            <span style="font-weight:900;color:var(--teal)"><?= number_format($s['total_amount_received'], 0, '.', ',') ?></span>
            <span style="font-size:11px;color:var(--text-dim)"> ر.س</span>
          </td>
          <td style="font-size:12px;color:var(--text-dim)"><?= e($s['accountant']??'—') ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>
  </div>

</div>

<!-- New Settlement Modal -->
<div class="modal-overlay" id="newSettleModal" style="display:none">
  <div class="modal-box" style="max-width:480px">
    <div class="modal-header">
      <span class="modal-title"><i class="bi bi-cash-coin" style="color:var(--teal)"></i> تسديد دين زبون</span>
      <button class="modal-close" onclick="closeModal('newSettleModal')"><i class="bi bi-x-lg"></i></button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="settle_cid">
      <!-- Customer selector (if opened from button) -->
      <div id="settleCustomerInfo" style="background:rgba(var(--blue-rgb),.08);border:1px solid rgba(var(--blue-rgb),.2);border-radius:10px;padding:14px;margin-bottom:16px;display:none">
        <div style="font-size:13px;color:var(--text-muted)">الزبون</div>
        <div style="font-size:18px;font-weight:900" id="settle_name"></div>
        <div style="margin-top:8px">
          <span style="font-size:12px;color:var(--text-dim)">الدين الحالي: </span>
          <span style="font-size:16px;font-weight:700;color:var(--red)" id="settle_debt"></span>
          <span style="font-size:11px;color:var(--text-dim)"> ر.س</span>
        </div>
      </div>

      <!-- Manual selector when opened from toolbar button -->
      <div id="settleSelectWrap">
        <div class="form-group">
          <label class="form-label">اختر الزبون *</label>
          <select class="form-control" id="settle_select" onchange="onSelectSettle()">
            <option value="">— اختر الزبون —</option>
            <?php foreach($customers as $c): ?>
            <option value="<?= $c['id'] ?>" data-name="<?= e($c['name']) ?>" data-debt="<?= $c['total_debt'] ?>">
              <?= e($c['name']) ?> — <?= number_format($c['total_debt'], 0) ?> ر.س
            </option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="form-group" style="margin-top:8px">
        <label class="form-label">المبلغ المسدَّد (ر.س) *</label>
        <input type="number" class="form-control" id="settle_amount" step="0.01" min="0.01" placeholder="0.00">
      </div>
      <div style="display:flex;gap:8px;margin-top:6px">
        <button class="btn btn-ghost btn-sm" onclick="settleFullAmount()">
          <i class="bi bi-check-all"></i> تسديد الكامل
        </button>
      </div>

      <div id="settleFifoNote" style="margin-top:14px;padding:10px 14px;background:rgba(var(--teal-rgb),.08);border-radius:8px;font-size:12px;color:var(--text-dim);display:none">
        <i class="bi bi-info-circle" style="color:var(--teal)"></i>
        سيتم توزيع المبلغ تلقائياً على الفواتير من الأقدم للأحدث (FIFO)
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeModal('newSettleModal')">إلغاء</button>
      <button class="btn btn-success" onclick="submitNewSettle()"><i class="bi bi-check-lg"></i> تأكيد التسديد</button>
    </div>
  </div>
</div>

<script>
let currentMaxDebt = 0;

function filterDebtors() {
  const q = document.getElementById('debtorSearch').value.toLowerCase();
  document.querySelectorAll('#debtorTable tbody tr').forEach(tr => {
    tr.style.display = tr.dataset.name.includes(q) ? '' : 'none';
  });
}

function openSettle(id, name, debt) {
  document.getElementById('settle_cid').value   = id;
  document.getElementById('settle_name').textContent = name;
  document.getElementById('settle_debt').textContent = Number(debt).toLocaleString('ar-SA');
  document.getElementById('settle_amount').value = '';
  document.getElementById('settleCustomerInfo').style.display = 'block';
  document.getElementById('settleSelectWrap').style.display = 'none';
  document.getElementById('settleFifoNote').style.display = 'block';
  currentMaxDebt = debt;
  openModal('newSettleModal');
}

function onSelectSettle() {
  const sel = document.getElementById('settle_select');
  const opt = sel.options[sel.selectedIndex];
  if (opt.value) {
    document.getElementById('settle_cid').value = opt.value;
    currentMaxDebt = parseFloat(opt.dataset.debt);
    document.getElementById('settle_amount').max = currentMaxDebt;
    document.getElementById('settleFifoNote').style.display = 'block';
  }
}

function settleFullAmount() {
  if (currentMaxDebt > 0) {
    document.getElementById('settle_amount').value = currentMaxDebt;
  }
}

async function submitNewSettle() {
  const cid    = document.getElementById('settle_cid').value;
  const amount = parseFloat(document.getElementById('settle_amount').value);
  if (!cid)          { showToast('اختر زبوناً', 'error'); return; }
  if (!(amount > 0)) { showToast('أدخل مبلغاً صحيحاً', 'error'); return; }
  if (amount > currentMaxDebt && currentMaxDebt > 0) {
    showToast('المبلغ أكبر من الدين الحالي', 'error'); return;
  }
  const fd = new FormData();
  fd.append('customer_id', cid);
  fd.append('amount', amount);
  const {ok, data} = await postForm('/settlements/debt', fd);
  showToast(data.message, ok ? 'success' : 'error');
  if (ok) setTimeout(() => location.reload(), 900);
}

// If opened via toolbar button
document.getElementById('newSettleModal').addEventListener('click', e => {
  if (e.target === document.getElementById('newSettleModal')) closeModal('newSettleModal');
});

// Check if opened fresh (no pre-selected customer)
function openSettleFromToolbar() {
  document.getElementById('settle_cid').value = '';
  document.getElementById('settle_amount').value = '';
  document.getElementById('settleCustomerInfo').style.display = 'none';
  document.getElementById('settleSelectWrap').style.display = 'block';
  document.getElementById('settleFifoNote').style.display = 'none';
  document.getElementById('settle_select').value = '';
  currentMaxDebt = 0;
  openModal('newSettleModal');
}
</script>
