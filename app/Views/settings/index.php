<?php $page_title='الإعدادات'; $breadcrumb='الإعدادات'; $breadcrumb_icon='bi-gear'; ?>
<div class="grid-2">
  <div class="panel">
    <div class="panel-header"><div class="panel-title"><i class="bi bi-sliders"></i> إعدادات النظام</div></div>
    <div class="panel-body">
      <form id="settingsForm">
      <?php
      $labels = [
        'water_price_m3'       => 'سعر المتر المكعب (ر.س)',
        'commission_6m3'       => 'عمولة السائق - 6 م³ (ر.س)',
        'commission_12m3'      => 'عمولة السائق - 12 م³ (ر.س)',
        'debt_limit_alert'     => 'سقف المديونية للتنبيه (ر.س)',
        'inactive_days_alert'  => 'أيام الخمول للتنبيه (يوم)',
        'open_trip_hours_alert'=> 'ساعات الرحلة المفتوحة للتنبيه',
        'station_name'         => 'اسم المحطة',
        'currency'             => 'العملة',
      ];
      foreach($settings as $s): ?>
      <div class="form-group">
        <label class="form-label"><?= e($labels[$s['setting_key']] ?? $s['setting_key']) ?></label>
        <input type="text" name="settings[<?= e($s['setting_key']) ?>]" class="form-control" value="<?= e($s['setting_value']) ?>">
      </div>
      <?php endforeach; ?>
      <button type="button" class="btn btn-primary" onclick="saveSettings()"><i class="bi bi-save"></i> حفظ الإعدادات</button>
      </form>
    </div>
  </div>

  <div class="panel">
    <div class="panel-header"><div class="panel-title"><i class="bi bi-people"></i> إدارة المستخدمين</div></div>
    <div class="panel-body-np table-wrap"><table>
      <thead><tr><th>#</th><th>اسم المستخدم</th><th>الصلاحية</th><th>الحالة</th></tr></thead>
      <tbody>
      <?php foreach($users as $u): ?>
      <tr>
        <td style="color:var(--text-dim)"><?= $u['id'] ?></td>
        <td class="fw-bold"><?= e($u['username']) ?></td>
        <td><span class="badge <?= $u['role']==='Admin'?'badge-danger':'badge-info' ?>"><?= $u['role']==='Admin'?'مدير':'محاسب' ?></span></td>
        <td><?= $u['is_active'] ? '<span class="badge badge-success">نشط</span>' : '<span class="badge badge-muted">موقوف</span>' ?></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  </div>
</div>

<script>
async function saveSettings() {
  const form = document.getElementById('settingsForm');
  const fd = new FormData(form);
  const {ok,data} = await postForm('/settings/update', fd);
  showToast(data.message, ok?'success':'error');
}
</script>
