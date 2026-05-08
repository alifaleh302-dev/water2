<?php $page_title='الإعدادات'; $breadcrumb='الإعدادات'; $breadcrumb_icon='bi-gear'; ?>
<?php
$breadcrumb_actions = '<button class="btn btn-primary" onclick="saveSettings()"><i class="bi bi-save"></i> حفظ الإعدادات</button>
<button class="btn btn-ghost" onclick="openModal(\'addUserModal\')"><i class="bi bi-person-plus"></i> مستخدم جديد</button>';

$labels = [
  'water_price_m3'        => ['label' => 'سعر المتر المكعب',         'icon' => 'bi-droplet',         'suffix' => 'ر.س'],
  'commission_6m3'        => ['label' => 'عمولة السائق - 6 م³',      'icon' => 'bi-truck',           'suffix' => 'ر.س'],
  'commission_12m3'       => ['label' => 'عمولة السائق - 12 م³',     'icon' => 'bi-truck',           'suffix' => 'ر.س'],
  'debt_limit_alert'      => ['label' => 'سقف المديونية للتنبيه',    'icon' => 'bi-exclamation-triangle', 'suffix' => 'ر.س'],
  'inactive_days_alert'   => ['label' => 'أيام الخمول للتنبيه',      'icon' => 'bi-calendar-x',      'suffix' => 'يوم'],
  'open_trip_hours_alert' => ['label' => 'ساعات الرحلة المفتوحة',    'icon' => 'bi-clock-history',   'suffix' => 'ساعة'],
  'station_name'          => ['label' => 'اسم المحطة',               'icon' => 'bi-building',        'suffix' => ''],
  'currency'              => ['label' => 'العملة',                   'icon' => 'bi-currency-exchange','suffix' => ''],
  'closed_until'          => ['label' => 'تاريخ الإغلاق المالي',     'icon' => 'bi-lock-fill',       'suffix' => 'يمنع التعديل قبله'],
];
// Ensure closed_until exists in settings array
$foundClosed = false;
foreach($settings as $s) { if($s['setting_key'] === 'closed_until') $foundClosed = true; }
if(!$foundClosed) $settings[] = ['setting_key'=>'closed_until', 'setting_value'=>''];
?>

<div class="grid-2">

  <!-- System Settings -->
  <div class="panel">
    <div class="panel-header">
      <div class="panel-title"><i class="bi bi-sliders"></i> إعدادات النظام</div>
    </div>
    <div class="panel-body">
      <form id="settingsForm">
      <?php foreach($settings as $s):
        $meta = $labels[$s['setting_key']] ?? ['label' => $s['setting_key'], 'icon' => 'bi-gear', 'suffix' => ''];
      ?>
      <div class="form-group">
        <label class="form-label">
          <i class="bi <?= $meta['icon'] ?>" style="color:var(--blue);margin-left:6px"></i>
          <?= e($meta['label']) ?>
          <?php if($meta['suffix']): ?>
          <span style="color:var(--text-dim);font-size:11px;margin-right:4px">(<?= $meta['suffix'] ?>)</span>
          <?php endif; ?>
        </label>
        <div style="display:flex;align-items:center;gap:8px">
          <?php if($s['setting_key'] === 'closed_until'): ?>
            <input type="date"
                   name="settings[<?= e($s['setting_key']) ?>]"
                   class="form-control"
                   value="<?= e($s['setting_value']) ?>"
                   id="set_<?= e($s['setting_key']) ?>">
          <?php else: ?>
            <input type="text"
                   name="settings[<?= e($s['setting_key']) ?>]"
                   class="form-control"
                   value="<?= e($s['setting_value']) ?>"
                   id="set_<?= e($s['setting_key']) ?>">
          <?php endif; ?>
          <?php if($meta['suffix']): ?>
          <span style="font-size:13px;color:var(--text-dim);white-space:nowrap"><?= $meta['suffix'] ?></span>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
      </form>

      <div style="margin-top:8px;padding-top:16px;border-top:1px solid var(--border)">
        <button class="btn btn-primary" onclick="saveSettings()"><i class="bi bi-save"></i> حفظ التغييرات</button>
      </div>
    </div>
  </div>

  <!-- Users Management -->
  <div class="panel">
    <div class="panel-header">
      <div class="panel-title"><i class="bi bi-people"></i> إدارة المستخدمين</div>
    </div>
    <div class="panel-body-np">
      <?php if(empty($users)): ?>
      <div class="empty-state"><i class="bi bi-people"></i> لا يوجد مستخدمون</div>
      <?php else: ?>
      <div class="table-wrap">
        <table>
          <thead>
            <tr><th>#</th><th>المستخدم</th><th>الدور</th><th>الحالة</th><th>إجراء</th></tr>
          </thead>
          <tbody>
          <?php foreach($users as $u): ?>
          <tr>
            <td style="color:var(--text-dim)"><?= $u['id'] ?></td>
            <td>
              <div style="display:flex;align-items:center;gap:10px">
                <div style="width:32px;height:32px;border-radius:8px;background:<?= $u['role']==='Admin' ? 'linear-gradient(135deg,#ff453a,#ff6b6b)' : 'linear-gradient(135deg,var(--blue),var(--teal))' ?>;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:13px">
                  <?= mb_substr($u['username'], 0, 1) ?>
                </div>
                <span class="fw-bold"><?= e($u['username']) ?></span>
              </div>
            </td>
            <td>
              <span class="badge <?= $u['role']==='Admin' ? 'badge-danger' : 'badge-info' ?>">
                <?= $u['role']==='Admin' ? 'مدير' : 'محاسب' ?>
              </span>
            </td>
            <td>
              <?= $u['is_active']
                ? '<span class="badge badge-success">نشط</span>'
                : '<span class="badge badge-muted">موقوف</span>' ?>
            </td>
            <td>
              <button class="btn btn-sm btn-ghost"
                onclick="openChangePassword(<?= $u['id'] ?>, '<?= e($u['username']) ?>')"
                title="تغيير كلمة المرور">
                <i class="bi bi-key"></i>
              </button>
              <?php if($u['is_active']): ?>
              <button class="btn btn-sm btn-ghost"
                onclick="toggleUser(<?= $u['id'] ?>, 0)"
                title="إيقاف المستخدم" style="color:var(--red)">
                <i class="bi bi-person-slash"></i>
              </button>
              <?php else: ?>
              <button class="btn btn-sm btn-ghost"
                onclick="toggleUser(<?= $u['id'] ?>, 1)"
                title="تفعيل المستخدم" style="color:var(--green)">
                <i class="bi bi-person-check"></i>
              </button>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>

      <div style="padding:16px;border-top:1px solid var(--border)">
        <button class="btn btn-primary" onclick="openModal('addUserModal')">
          <i class="bi bi-person-plus"></i> إضافة مستخدم جديد
        </button>
      </div>
    </div>
  </div>

</div>

<!-- System Info Card -->
<div class="panel" style="margin-top:16px">
  <div class="panel-header">
    <div class="panel-title"><i class="bi bi-info-circle"></i> معلومات النظام</div>
  </div>
  <div class="panel-body">
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px">
      <div style="text-align:center;padding:16px;background:var(--panel-body-bg);border-radius:10px;border:1px solid var(--border)">
        <div style="font-size:28px;margin-bottom:6px">💧</div>
        <div style="font-size:13px;color:var(--text-muted)">اسم النظام</div>
        <div class="fw-bold">Water-ERP</div>
      </div>
      <div style="text-align:center;padding:16px;background:var(--panel-body-bg);border-radius:10px;border:1px solid var(--border)">
        <div style="font-size:28px;margin-bottom:6px">📅</div>
        <div style="font-size:13px;color:var(--text-muted)">تاريخ اليوم</div>
        <div class="fw-bold"><?= date('d/m/Y') ?></div>
      </div>
      <div style="text-align:center;padding:16px;background:var(--panel-body-bg);border-radius:10px;border:1px solid var(--border)">
        <div style="font-size:28px;margin-bottom:6px">🗄️</div>
        <div style="font-size:13px;color:var(--text-muted)">قاعدة البيانات</div>
        <div class="fw-bold">MySQL / PostgreSQL</div>
      </div>
      <div style="text-align:center;padding:16px;background:var(--panel-body-bg);border-radius:10px;border:1px solid var(--border)">
        <div style="font-size:28px;margin-bottom:6px">⚙️</div>
        <div style="font-size:13px;color:var(--text-muted)">إصدار PHP</div>
        <div class="fw-bold"><?= PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION ?></div>
      </div>
    </div>
  </div>
</div>

<!-- Add User Modal -->
<div class="modal-overlay" id="addUserModal" style="display:none">
  <div class="modal-box" style="max-width:420px">
    <div class="modal-header">
      <span class="modal-title"><i class="bi bi-person-plus" style="color:var(--blue)"></i> إضافة مستخدم جديد</span>
      <button class="modal-close" onclick="closeModal('addUserModal')"><i class="bi bi-x-lg"></i></button>
    </div>
    <div class="modal-body">
      <div class="form-group">
        <label class="form-label">اسم المستخدم *</label>
        <input type="text" class="form-control" id="new_username" placeholder="username">
      </div>
      <div class="form-group">
        <label class="form-label">كلمة المرور *</label>
        <input type="password" class="form-control" id="new_password">
      </div>
      <div class="form-group">
        <label class="form-label">الدور</label>
        <select class="form-control" id="new_role">
          <option value="Accountant">محاسب</option>
          <option value="Admin">مدير</option>
        </select>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeModal('addUserModal')">إلغاء</button>
      <button class="btn btn-primary" onclick="addUser()"><i class="bi bi-check-lg"></i> إضافة</button>
    </div>
  </div>
</div>

<!-- Change Password Modal -->
<div class="modal-overlay" id="changePwModal" style="display:none">
  <div class="modal-box" style="max-width:380px">
    <div class="modal-header">
      <span class="modal-title"><i class="bi bi-key" style="color:var(--orange)"></i> تغيير كلمة المرور</span>
      <button class="modal-close" onclick="closeModal('changePwModal')"><i class="bi bi-x-lg"></i></button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="pw_uid">
      <div style="margin-bottom:14px;font-size:13px;color:var(--text-muted)">
        المستخدم: <strong id="pw_uname"></strong>
      </div>
      <div class="form-group">
        <label class="form-label">كلمة المرور الجديدة *</label>
        <input type="password" class="form-control" id="new_pw" placeholder="أدخل كلمة المرور الجديدة">
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeModal('changePwModal')">إلغاء</button>
      <button class="btn btn-warning" onclick="changePassword()"><i class="bi bi-key"></i> تغيير</button>
    </div>
  </div>
</div>

<script>
async function saveSettings() {
  const form = document.getElementById('settingsForm');
  const fd   = new FormData(form);
  const {ok, data} = await postForm('/settings/update', fd);
  showToast(data.message, ok ? 'success' : 'error');
}

async function addUser() {
  const fd = new FormData();
  fd.append('username', document.getElementById('new_username').value);
  fd.append('password', document.getElementById('new_password').value);
  fd.append('role',     document.getElementById('new_role').value);
  const {ok, data} = await postForm('/settings/user/store', fd);
  showToast(data.message, ok ? 'success' : 'error');
  if(ok) setTimeout(() => location.reload(), 800);
}

function openChangePassword(uid, uname) {
  document.getElementById('pw_uid').value        = uid;
  document.getElementById('pw_uname').textContent = uname;
  document.getElementById('new_pw').value         = '';
  openModal('changePwModal');
}

async function changePassword() {
  const fd = new FormData();
  fd.append('user_id',  document.getElementById('pw_uid').value);
  fd.append('password', document.getElementById('new_pw').value);
  const {ok, data} = await postForm('/settings/user/password', fd);
  showToast(data.message, ok ? 'success' : 'error');
  if(ok) closeModal('changePwModal');
}

async function toggleUser(uid, active) {
  const fd = new FormData();
  fd.append('user_id',   uid);
  fd.append('is_active', active);
  const {ok, data} = await postForm('/settings/user/toggle', fd);
  showToast(data.message, ok ? 'success' : 'error');
  if(ok) setTimeout(() => location.reload(), 800);
}
</script>
