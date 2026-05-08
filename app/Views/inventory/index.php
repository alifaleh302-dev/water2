<?php $page_title='المخزون والعهدة'; $breadcrumb='الموارد > المخزون'; $breadcrumb_icon='bi-boxes'; ?>
<?php $breadcrumb_actions = '<button class="btn btn-primary" onclick="openModal(\'purchaseModal\')"><i class="bi bi-plus-lg"></i> شراء مواد</button>
<button class="btn btn-ghost" onclick="openModal(\'issueModal\')"><i class="bi bi-box-arrow-up"></i> صرف</button>'; ?>

<div class="kpi-grid" style="margin-bottom:16px">
<?php foreach($items as $it): ?>
<div class="kpi-card <?= $it['current_stock'] <= $it['min_limit'] ? 'red' : 'blue' ?>">
  <div class="kpi-icon"><i class="bi <?= $it['item_type']==='Asset' ? 'bi-box2' : 'bi-droplet' ?>"></i></div>
  <div class="kpi-label"><?= e($it['name']) ?></div>
  <div class="kpi-value"><?= $it['current_stock'] ?><small style="font-size:14px;font-weight:400;margin-right:4px"><?= e($it['unit']) ?></small></div>
  <div class="kpi-sub">الحد الأدنى: <?= $it['min_limit'] ?> <?= e($it['unit']) ?>
    <?php if($it['current_stock'] <= $it['min_limit']): ?> <span style="color:var(--red)">⚠️ نقص</span><?php endif; ?></div>
  <div class="progress" style="margin-top:10px">
    <div class="progress-bar <?= $it['current_stock'] <= $it['min_limit'] ? 'red' : 'blue' ?>"
         style="width:<?= $it['min_limit']>0 ? min(100, round($it['current_stock']/$it['min_limit']*100)) : 100 ?>%"></div>
  </div>
</div>
<?php endforeach; ?>
</div>

<div class="panel">
  <div class="panel-header"><div class="panel-title"><i class="bi bi-person-check"></i> عهدة الخزانات لدى الزبائن</div></div>
  <div class="panel-body-np table-wrap"><table>
    <thead><tr><th>الزبون</th><th>الصنف</th><th>الكمية</th><th>تاريخ التسليم</th><th>الحالة</th><th>ملاحظة</th></tr></thead>
    <tbody>
    <?php foreach($customerAssets as $ca): ?>
    <tr>
      <td class="fw-bold"><?= e($ca['customer_name']) ?></td>
      <td><?= e($ca['item_name']) ?></td>
      <td><?= $ca['quantity'] ?></td>
      <td style="font-size:12px"><?= $ca['placement_date'] ?></td>
      <td><?= $ca['status']==='Deployed'
        ? '<span class="badge badge-warning">في الموقع</span>'
        : '<span class="badge badge-success">مُستردّ</span>' ?></td>
      <td style="color:var(--text-dim)"><?= e($ca['cond']??'') ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div>

<!-- Purchase Modal -->
<div class="modal-overlay" id="purchaseModal" style="display:none">
  <div class="modal-box" style="max-width:440px">
    <div class="modal-header"><span class="modal-title"><i class="bi bi-cart-plus" style="color:var(--teal)"></i> تسجيل شراء</span>
      <button class="modal-close" onclick="closeModal('purchaseModal')"><i class="bi bi-x-lg"></i></button></div>
    <div class="modal-body">
      <div class="form-group"><label class="form-label">الصنف</label>
        <select class="form-control" id="pur_item">
          <?php foreach($items as $it): ?><option value="<?= $it['id'] ?>"><?= e($it['name']) ?> (<?= e($it['unit']) ?>)</option><?php endforeach; ?>
        </select></div>
      <div class="form-row form-row-2">
        <div class="form-group"><label class="form-label">الكمية</label><input type="number" class="form-control" id="pur_qty" min="1" value="1"></div>
        <div class="form-group"><label class="form-label">سعر الوحدة</label><input type="number" class="form-control" id="pur_price" step="0.01" placeholder="0.00"></div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeModal('purchaseModal')">إلغاء</button>
      <button class="btn btn-success" onclick="doPurchase()"><i class="bi bi-save"></i> حفظ</button>
    </div>
  </div>
</div>

<!-- Issue Modal -->
<div class="modal-overlay" id="issueModal" style="display:none">
  <div class="modal-box" style="max-width:380px">
    <div class="modal-header"><span class="modal-title">صرف من المخزون</span>
      <button class="modal-close" onclick="closeModal('issueModal')"><i class="bi bi-x-lg"></i></button></div>
    <div class="modal-body">
      <div class="form-group"><label class="form-label">الصنف</label>
        <select class="form-control" id="iss_item">
          <?php foreach($items as $it): ?><option value="<?= $it['id'] ?>"><?= e($it['name']) ?> (متوفر: <?= $it['current_stock'] ?> <?= e($it['unit']) ?>)</option><?php endforeach; ?>
        </select></div>
      <div class="form-group"><label class="form-label">الكمية</label><input type="number" class="form-control" id="iss_qty" min="1" value="1"></div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeModal('issueModal')">إلغاء</button>
      <button class="btn btn-primary" onclick="doIssue()">صرف</button>
    </div>
  </div>
</div>

<script>
async function doPurchase() {
  const fd = new FormData();
  fd.append('item_id',   document.getElementById('pur_item').value);
  fd.append('quantity',  document.getElementById('pur_qty').value);
  fd.append('unit_price',document.getElementById('pur_price').value);
  const {ok,data} = await postForm('/inventory/purchase',fd);
  showToast(data.message, ok?'success':'error');
  if(ok) setTimeout(()=>location.reload(),800);
}
async function doIssue() {
  const fd = new FormData();
  fd.append('item_id',  document.getElementById('iss_item').value);
  fd.append('quantity', document.getElementById('iss_qty').value);
  fd.append('transaction_type','Issue');
  const {ok,data} = await postForm('/inventory/issue',fd);
  showToast(data.message, ok?'success':'error');
  if(ok) setTimeout(()=>location.reload(),800);
}
</script>
