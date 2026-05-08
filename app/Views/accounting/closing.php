<?php $page_title='إقفال الصندوق'; $breadcrumb='المحاسبة > إقفال الصندوق اليومي'; $breadcrumb_icon='bi-safe2'; ?>

<?php
// Calculate expected balance
$lastClosing = Database::fetchOne("SELECT * FROM cash_closings ORDER BY closing_date DESC LIMIT 1");
$openingBalance = $lastClosing ? (float)$lastClosing['actual_amount'] : 0.0;

// Sum all cash IN since last closing
$lastClosingDate = $lastClosing ? $lastClosing['closing_date'] : '2000-01-01';
$cashIn  = (float) Database::fetchValue(
    "SELECT COALESCE(SUM(i.paid_amount),0) FROM invoices i
     JOIN trips t ON i.trip_id=t.id
     WHERE i.invoice_date > ?", [$lastClosingDate]
) + (float) Database::fetchValue(
    "SELECT COALESCE(SUM(amount_allocated),0) FROM invoice_settlements is2
     JOIN driver_settlements ds ON is2.settlement_id=ds.id
     WHERE ds.settlement_date > ?", [$lastClosingDate]
);
$cashOut = (float) Database::fetchValue(
    "SELECT COALESCE(SUM(amount),0) FROM expenses WHERE expense_date > ?", [$lastClosingDate]
);
$expectedBalance = round($openingBalance + $cashIn - $cashOut, 2);
?>

<!-- Info Banner -->
<div style="background:rgba(0,122,255,.08);border:1px solid rgba(0,122,255,.2);border-radius:var(--radius);padding:20px;margin-bottom:20px;display:flex;gap:24px;flex-wrap:wrap">
  <div>
    <div style="font-size:11px;color:var(--text-dim);margin-bottom:4px">الرصيد الافتتاحي (من آخر إقفال)</div>
    <div style="font-size:22px;font-weight:900;color:var(--text)"><?= money($openingBalance) ?> <small style="font-size:13px">ر.س</small></div>
  </div>
  <div>
    <div style="font-size:11px;color:var(--text-dim);margin-bottom:4px">الداخل (مبيعات + تحصيل)</div>
    <div style="font-size:22px;font-weight:900;color:var(--green)"><?= money($cashIn) ?> <small style="font-size:13px">ر.س</small></div>
  </div>
  <div>
    <div style="font-size:11px;color:var(--text-dim);margin-bottom:4px">الخارج (مصروفات)</div>
    <div style="font-size:22px;font-weight:900;color:var(--red)"><?= money($cashOut) ?> <small style="font-size:13px">ر.س</small></div>
  </div>
  <div style="border-right:1px solid var(--border);padding-right:24px">
    <div style="font-size:11px;color:var(--text-dim);margin-bottom:4px">الرصيد المتوقع (دفتري)</div>
    <div style="font-size:28px;font-weight:900;color:var(--blue)"><?= money($expectedBalance) ?> <small style="font-size:13px">ر.س</small></div>
  </div>
</div>

<div class="grid-2">
  <!-- Closing Form -->
  <div class="panel">
    <div class="panel-header">
      <div class="panel-title"><i class="bi bi-calculator"></i> إقفال يومي جديد</div>
    </div>
    <div class="panel-body">
      <div class="form-group">
        <label class="form-label">الرصيد الدفتري المتوقع</label>
        <input type="number" class="form-control" value="<?= $expectedBalance ?>" readonly
               style="background:rgba(0,122,255,.05);color:var(--blue);font-weight:700">
      </div>
      <div class="form-group">
        <label class="form-label">المبلغ الفعلي في الصندوق (عدّه يدوياً)</label>
        <input type="number" class="form-control" id="actualAmount" step="0.01" placeholder="0.00"
               oninput="calcDiff()">
      </div>
      <div id="diffBox" style="display:none;padding:14px;border-radius:10px;margin-bottom:16px;font-size:14px;font-weight:700">
        <span id="diffLabel"></span>: <span id="diffValue"></span> ر.س
      </div>
      <div class="form-group">
        <label class="form-label">ملاحظات (اختياري)</label>
        <textarea class="form-control" id="closingNotes" rows="2" placeholder="أي ملاحظات حول الفارق..."></textarea>
      </div>
      <button class="btn btn-primary" style="width:100%" onclick="submitClosing()">
        <i class="bi bi-lock-fill"></i> تأكيد الإقفال
      </button>
    </div>
  </div>

  <!-- Previous Closings -->
  <div class="panel">
    <div class="panel-header">
      <div class="panel-title"><i class="bi bi-clock-history"></i> سجل الإقفالات السابقة</div>
    </div>
    <div class="panel-body-np table-wrap">
      <table>
        <thead><tr><th>التاريخ</th><th>المتوقع</th><th>الفعلي</th><th>الفارق</th><th>بواسطة</th></tr></thead>
        <tbody>
        <?php foreach($closings as $cl): ?>
        <tr>
          <td style="font-size:12px"><?= date('d/m/Y H:i', strtotime($cl['closing_date'])) ?></td>
          <td><?= money($cl['expected_amount']) ?></td>
          <td class="fw-bold"><?= money($cl['actual_amount']) ?></td>
          <td class="fw-bold <?= $cl['difference'] < 0 ? 'text-red' : ($cl['difference'] > 0 ? 'text-green' : '') ?>">
            <?= $cl['difference'] >= 0 ? '+' : '' ?><?= money($cl['difference']) ?>
          </td>
          <td style="color:var(--text-dim);font-size:12px"><?= e($cl['accountant_name'] ?? '—') ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
const expectedBalance = <?= $expectedBalance ?>;
const openingBalance  = <?= $openingBalance ?>;

function calcDiff() {
  const actual = parseFloat(document.getElementById('actualAmount').value) || 0;
  const diff   = actual - expectedBalance;
  const box    = document.getElementById('diffBox');
  box.style.display = 'block';
  if (diff === 0) {
    box.style.background = 'rgba(48,209,88,.1)';
    box.style.border     = '1px solid rgba(48,209,88,.3)';
    box.style.color      = 'var(--green)';
    document.getElementById('diffLabel').textContent = '✅ مطابق تماماً';
    document.getElementById('diffValue').textContent  = '0';
  } else if (diff > 0) {
    box.style.background = 'rgba(48,209,88,.1)';
    box.style.border     = '1px solid rgba(48,209,88,.3)';
    box.style.color      = 'var(--green)';
    document.getElementById('diffLabel').textContent = '📈 فائض';
    document.getElementById('diffValue').textContent  = '+' + diff.toLocaleString('ar-SA');
  } else {
    box.style.background = 'rgba(255,69,58,.1)';
    box.style.border     = '1px solid rgba(255,69,58,.3)';
    box.style.color      = 'var(--red)';
    document.getElementById('diffLabel').textContent = '📉 عجز';
    document.getElementById('diffValue').textContent  = diff.toLocaleString('ar-SA');
  }
}

async function submitClosing() {
  const actual = parseFloat(document.getElementById('actualAmount').value);
  if (isNaN(actual) || actual < 0) { showToast('أدخل المبلغ الفعلي', 'error'); return; }
  const fd = new FormData();
  fd.append('opening_balance',  openingBalance);
  fd.append('expected_amount',  expectedBalance);
  fd.append('actual_amount',    actual);
  fd.append('notes',            document.getElementById('closingNotes').value);
  const {ok, data} = await postForm('/accounting/closing/store', fd);
  showToast(data.message, ok ? 'success' : 'error');
  if (ok) setTimeout(() => location.reload(), 900);
}
</script>
