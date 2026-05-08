<?php $page_title='السائقون'; $breadcrumb='الموارد > السائقون'; $breadcrumb_icon='bi-person-badge'; ?>
<?php $breadcrumb_actions = '<button class="btn btn-primary" onclick="openModal(\'addDriverModal\')"><i class="bi bi-plus-lg"></i> سائق جديد</button>'; ?>
<div class="panel">
  <div class="panel-header"><div class="panel-title"><i class="bi bi-person-badge"></i> السائقون</div></div>
  <div class="panel-body-np table-wrap"><table>
    <thead><tr><th>#</th><th>الاسم</th><th>الهاتف</th><th>الرحلات</th><th>العمولات</th><th>عدد الزبائن</th><th>الحالة</th></tr></thead>
    <tbody>
    <?php foreach($drivers as $d): ?>
    <tr>
      <td style="color:var(--text-dim)"><?= $d['id'] ?></td>
      <td class="fw-bold"><?= e($d['name']) ?></td>
      <td style="direction:ltr"><?= e($d['phone']??'') ?></td>
      <td><?= $d['trip_count'] ?></td>
      <td class="text-green"><?= money($d['total_commission']) ?></td>
      <td><?= $d['customer_count'] ?></td>
      <td><?= $d['is_active'] ? '<span class="badge badge-success">نشط</span>' : '<span class="badge badge-muted">موقوف</span>' ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
<div class="modal-overlay" id="addDriverModal" style="display:none">
  <div class="modal-box" style="max-width:420px">
    <div class="modal-header"><span class="modal-title">إضافة سائق</span><button class="modal-close" onclick="closeModal('addDriverModal')"><i class="bi bi-x-lg"></i></button></div>
    <div class="modal-body">
      <div class="form-group"><label class="form-label">الاسم *</label><input type="text" class="form-control" id="drv_name"></div>
      <div class="form-group"><label class="form-label">الجوال</label><input type="tel" class="form-control" id="drv_phone"></div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeModal('addDriverModal')">إلغاء</button>
      <button class="btn btn-primary" onclick="addDriver()">إضافة</button>
    </div>
  </div>
</div>
<script>
async function addDriver() {
  const fd = new FormData();
  fd.append('name', document.getElementById('drv_name').value);
  fd.append('phone', document.getElementById('drv_phone').value);
  const {ok,data} = await postForm('/drivers/store',fd);
  showToast(data.message, ok?'success':'error');
  if(ok) setTimeout(()=>location.reload(),800);
}
</script>
