<?php $page_title='أداء السائقين'; $breadcrumb='التقارير > السائقون'; $breadcrumb_icon='bi-bar-chart'; ?>
<div class="panel"><div class="panel-body-np table-wrap"><table>
  <thead><tr><th>السائق</th><th>الهاتف</th><th>الرحلات</th><th>العمولات</th><th>إجمالي مبيعاته</th></tr></thead>
  <tbody>
  <?php foreach($rows as $r): ?>
  <tr>
    <td class="fw-bold"><?= e($r['name']) ?></td>
    <td style="direction:ltr"><?= e($r['phone']??'') ?></td>
    <td><?= $r['trips'] ?></td>
    <td class="text-yellow"><?= number_format($r['commissions'],2) ?></td>
    <td class="text-green fw-bold"><?= number_format($r['sales'],2) ?></td>
  </tr>
  <?php endforeach; ?>
  </tbody>
</table></div></div>
