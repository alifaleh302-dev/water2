<?php $page_title='شجرة الحسابات'; $breadcrumb='المحاسبة > شجرة الحسابات'; $breadcrumb_icon='bi-diagram-3'; ?>
<div class="panel">
  <div class="panel-header"><div class="panel-title"><i class="bi bi-diagram-3"></i> شجرة الحسابات</div></div>
  <div class="panel-body-np table-wrap"><table>
    <thead><tr><th>الكود</th><th>اسم الحساب</th><th>النوع</th><th>الحساب الأب</th><th>الرصيد الحالي</th><th>نهائي</th></tr></thead>
    <tbody>
    <?php foreach($accounts as $a): ?>
    <tr>
      <td><code style="color:var(--blue)"><?= e($a['account_code']) ?></code></td>
      <td class="fw-bold" style="padding-right:<?= (substr_count($a['account_code'],'') > 2 ? 20 : 0) ?>px"><?= e($a['account_name']) ?></td>
      <td>
        <?php $types=['Asset'=>'badge-info','Liability'=>'badge-danger','Equity'=>'badge-warning','Revenue'=>'badge-success','Expense'=>'badge-muted'];?>
        <span class="badge <?= $types[$a['account_type']]??'badge-muted' ?>"><?= e($a['account_type']) ?></span>
      </td>
      <td style="color:var(--text-dim)"><?= e($a['parent_name']??'—') ?></td>
      <td class="fw-bold <?= $a['current_balance']>0?'text-green':($a['current_balance']<0?'text-red':'') ?>"><?= number_format($a['current_balance'],2) ?></td>
      <td><?= $a['is_leaf'] ? '<i class="bi bi-check-circle text-green"></i>' : '<i class="bi bi-dash-circle text-muted"></i>' ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
