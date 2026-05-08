<?php $page_title='قيود اليومية'; $breadcrumb='المحاسبة > قيود اليومية'; $breadcrumb_icon='bi-journal-text'; ?>
<div class="panel" style="margin-bottom:16px">
  <div class="panel-header">
    <div class="panel-title"><i class="bi bi-funnel"></i> فلترة بالتاريخ</div>
  </div>
  <div class="panel-body">
    <form method="GET" style="display:flex;gap:12px;align-items:center">
      <div class="form-group" style="margin:0"><input type="date" name="from" class="form-control" value="<?= e($from) ?>"></div>
      <div class="form-group" style="margin:0"><input type="date" name="to" class="form-control" value="<?= e($to) ?>"></div>
      <button type="submit" class="btn btn-primary">بحث</button>
    </form>
  </div>
</div>
<div class="panel">
  <div class="panel-header"><div class="panel-title"><i class="bi bi-journal-text"></i> قيود اليومية (<?= count($entries) ?>)</div></div>
  <div class="panel-body-np table-wrap"><table>
    <thead><tr><th>#</th><th>التاريخ</th><th>الوصف</th><th>المصدر</th><th>مجموع المدين</th><th>مجموع الدائن</th></tr></thead>
    <tbody>
    <?php foreach($entries as $e): ?>
    <tr>
      <td style="color:var(--text-dim)">#<?= $e['id'] ?></td>
      <td style="font-size:12px"><?= date('d/m/Y H:i', strtotime($e['entry_date'])) ?></td>
      <td><?= htmlspecialchars($e['description']) ?></td>
      <td><span class="badge badge-info"><?= htmlspecialchars($e['reference_type']??'') ?></span></td>
      <td class="text-blue fw-bold"><?= number_format($e['total_debit'],2) ?></td>
      <td class="text-green fw-bold"><?= number_format($e['total_credit'],2) ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
