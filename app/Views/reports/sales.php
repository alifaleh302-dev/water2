<?php
// Stub views for remaining pages
?>
<?php $page_title='تقرير المبيعات'; $breadcrumb='التقارير > المبيعات'; $breadcrumb_icon='bi-graph-up-arrow'; ?>
<div class="panel" style="margin-bottom:16px"><div class="panel-body">
  <form method="GET" style="display:flex;gap:12px">
    <input type="date" name="from" class="form-control" value="<?= e($from) ?>">
    <input type="date" name="to" class="form-control" value="<?= e($to) ?>">
    <button type="submit" class="btn btn-primary">بحث</button>
  </form>
</div></div>
<div class="panel"><div class="panel-body-np table-wrap"><table>
  <thead><tr><th>اليوم</th><th>عدد الفواتير</th><th>إجمالي المبيعات</th><th>المحصل</th><th>المتبقي</th></tr></thead>
  <tbody>
  <?php foreach($rows as $r): ?>
  <tr>
    <td><?= e($r['day']) ?></td><td><?= $r['count'] ?></td>
    <td class="fw-bold text-green"><?= number_format($r['total'],2) ?></td>
    <td><?= number_format($r['paid'],2) ?></td>
    <td class="text-red"><?= number_format($r['due'],2) ?></td>
  </tr>
  <?php endforeach; ?>
  </tbody>
</table></div></div>
