<?php $page_title='تقرير الزبائن'; $breadcrumb='التقارير > الزبائن'; $breadcrumb_icon='bi-person-lines-fill'; ?>
<div class="panel"><div class="panel-body-np table-wrap"><table>
  <thead><tr><th>الاسم</th><th>الهاتف</th><th>الحي</th><th>الفواتير</th><th>إجمالي المبيعات</th><th>الدين الحالي</th></tr></thead>
  <tbody>
  <?php foreach($rows as $r): ?>
  <tr>
    <td class="fw-bold"><?= e($r['name']) ?></td>
    <td style="direction:ltr"><?= e($r['phone']??'') ?></td>
    <td><?= e($r['neighborhood']??'') ?></td>
    <td><?= $r['invoices'] ?></td>
    <td class="text-green"><?= number_format($r['total_sales'],2) ?></td>
    <td class="<?= $r['debt']>0?'text-red':'' ?>"><?= number_format($r['debt'],2) ?></td>
  </tr>
  <?php endforeach; ?>
  </tbody>
</table></div></div>
