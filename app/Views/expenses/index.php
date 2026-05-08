<?php $page_title='المصروفات'; $breadcrumb='العمليات > المصروفات'; $breadcrumb_icon='bi-receipt-cutoff'; ?>
<?php $breadcrumb_actions = '<button class="btn btn-primary" onclick="openModal(\'addExpenseModal\')"><i class="bi bi-plus-lg"></i> مصروف جديد</button>'; ?>
<div class="panel">
  <div class="panel-header"><div class="panel-title"><i class="bi bi-receipt-cutoff"></i> المصروفات</div></div>
  <div class="panel-body-np table-wrap"><table>
    <thead><tr><th>#</th><th>التاريخ</th><th>النوع</th><th>السائق</th><th>الناقلة</th><th>المبلغ</th><th>ملاحظات</th></tr></thead>
    <tbody>
    <?php foreach($expenses as $ex): ?>
    <tr>
      <td style="color:var(--text-dim)">#<?= $ex['id'] ?></td>
      <td style="font-size:12px"><?= date('d/m/Y H:i', strtotime($ex['expense_date'])) ?></td>
      <td><span class="badge badge-muted"><?= e($ex['category_name']) ?></span></td>
      <td><?= e($ex['driver_name']??'—') ?></td>
      <td><?= e($ex['plate_number']??'—') ?></td>
      <td class="fw-bold text-red"><?= number_format($ex['amount'],2) ?></td>
      <td style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:var(--text-muted)"><?= e($ex['notes']??'') ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
<div class="modal-overlay" id="addExpenseModal" style="display:none">
  <div class="modal-box" style="max-width:480px">
    <div class="modal-header"><span class="modal-title">تسجيل مصروف</span><button class="modal-close" onclick="closeModal('addExpenseModal')"><i class="bi bi-x-lg"></i></button></div>
    <div class="modal-body">
      <div class="form-row form-row-2">
        <div class="form-group"><label class="form-label">نوع المصروف *</label>
          <select class="form-control" id="exp_cat">
            <?php foreach($categories as $cat): ?><option value="<?= $cat['id'] ?>"><?= e($cat['category_name']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label class="form-label">المبلغ (ر.س) *</label><input type="number" class="form-control" id="exp_amount" step="0.01" min="0" placeholder="0.00"></div>
      </div>
      <div class="form-row form-row-2">
        <div class="form-group"><label class="form-label">السائق (اختياري)</label>
          <select class="form-control" id="exp_driver">
            <option value="">—</option>
            <?php foreach($drivers as $d): ?><option value="<?= $d['id'] ?>"><?= e($d['name']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label class="form-label">الناقلة (اختياري)</label>
          <select class="form-control" id="exp_truck">
            <option value="">—</option>
            <?php foreach($trucks as $tk): ?><option value="<?= $tk['id'] ?>"><?= e($tk['plate_number']) ?></option><?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-group"><label class="form-label">ملاحظات</label><textarea class="form-control" id="exp_notes" rows="2" placeholder="وصف المصروف..."></textarea></div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeModal('addExpenseModal')">إلغاء</button>
      <button class="btn btn-danger" onclick="addExpense()"><i class="bi bi-save"></i> تسجيل</button>
    </div>
  </div>
</div>
<script>
async function addExpense() {
  const fd = new FormData();
  fd.append('category_id', document.getElementById('exp_cat').value);
  fd.append('amount',      document.getElementById('exp_amount').value);
  fd.append('driver_id',   document.getElementById('exp_driver').value);
  fd.append('truck_id',    document.getElementById('exp_truck').value);
  fd.append('notes',       document.getElementById('exp_notes').value);
  const {ok,data} = await postForm('/expenses/store',fd);
  showToast(data.message, ok?'success':'error');
  if(ok) setTimeout(()=>location.reload(),800);
}
</script>
