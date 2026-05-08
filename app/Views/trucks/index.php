<?php $page_title='الناقلات'; $breadcrumb='الموارد > الناقلات'; $breadcrumb_icon='bi-truck-front'; ?>
<?php $breadcrumb_actions = '<button class="btn btn-primary" onclick="openModal(\'addTruckModal\')"><i class="bi bi-plus-lg"></i> ناقلة جديدة</button>'; ?>
<div class="panel">
  <div class="panel-header"><div class="panel-title"><i class="bi bi-truck-front"></i> الناقلات (الوايتات)</div></div>
  <div class="panel-body-np table-wrap"><table>
    <thead><tr><th>#</th><th>رقم اللوحة</th><th>السعة م³</th><th>الرحلات</th><th>المصاريف</th><th>الحالة</th></tr></thead>
    <tbody>
    <?php foreach($trucks as $tk): ?>
    <tr>
      <td style="color:var(--text-dim)"><?= $tk['id'] ?></td>
      <td class="fw-bold" style="direction:ltr"><?= e($tk['plate_number']) ?></td>
      <td><span class="badge badge-info"><?= $tk['capacity_m3'] ?> م³</span></td>
      <td><?= $tk['trip_count'] ?></td>
      <td class="text-red"><?= number_format($tk['total_expenses'],2) ?></td>
      <td><?= $tk['is_active'] ? '<span class="badge badge-success">نشطة</span>' : '<span class="badge badge-muted">متوقفة</span>' ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
<div class="modal-overlay" id="addTruckModal" style="display:none">
  <div class="modal-box" style="max-width:420px">
    <div class="modal-header"><span class="modal-title">إضافة ناقلة</span><button class="modal-close" onclick="closeModal('addTruckModal')"><i class="bi bi-x-lg"></i></button></div>
    <div class="modal-body">
      <div class="form-group"><label class="form-label">رقم اللوحة *</label><input type="text" class="form-control" id="truck_plate" placeholder="أ ب ج 1234"></div>
      <div class="form-group"><label class="form-label">السعة (م³)</label>
        <select class="form-control" id="truck_cap">
          <option value="6">6 م³</option><option value="12">12 م³</option><option value="9">9 م³</option>
        </select>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeModal('addTruckModal')">إلغاء</button>
      <button class="btn btn-primary" onclick="addTruck()">إضافة</button>
    </div>
  </div>
</div>
<script>
async function addTruck() {
  const fd = new FormData();
  fd.append('plate_number', document.getElementById('truck_plate').value);
  fd.append('capacity_m3', document.getElementById('truck_cap').value);
  const {ok,data} = await postForm('/trucks/store',fd);
  showToast(data.message, ok?'success':'error');
  if(ok) setTimeout(()=>location.reload(),800);
}
</script>
