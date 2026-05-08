<?php $page_title='مراقبة السوق'; $breadcrumb='التقارير > مراقبة السوق'; $breadcrumb_icon='bi-radar'; ?>
<div class="panel">
  <div class="panel-header">
    <div class="panel-title"><i class="bi bi-radar"></i> محفظة الزبائن (CRM)</div>
    <span class="badge badge-warning">تنبيه بعد <?= $inactiveDays ?> أيام خمول</span>
  </div>
  <div class="panel-body-np table-wrap"><table>
    <thead><tr><th>الزبون</th><th>الهاتف</th><th>الحي</th><th>السائق الرئيسي</th><th>عدد الخدمات</th><th>آخر خدمة</th><th>أيام الخمول</th></tr></thead>
    <tbody>
    <?php foreach($rows as $r): ?>
    <tr>
      <td class="fw-bold"><?= e($r['name']) ?></td>
      <td style="direction:ltr"><?= e($r['phone']??'') ?></td>
      <td><?= e($r['neighborhood']??'') ?></td>
      <td><?= e($r['primary_driver']??'') ?></td>
      <td><?= $r['total_services_count'] ?></td>
      <td style="font-size:12px"><?= $r['last_service_date'] ?? '—' ?></td>
      <td>
        <?php $days = (int)($r['days_since']??0); ?>
        <?php if($days >= $inactiveDays): ?>
          <span class="badge badge-danger"><?= $days ?> يوم ⚠️</span>
        <?php else: ?>
          <span class="badge badge-success"><?= $days ?> يوم</span>
        <?php endif; ?>
      </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
