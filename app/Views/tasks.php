<?php
// বাংলা মন্তব্য: কাজের তালিকার পেজ। কাজ বদলানো হয়নি, শুধু মন্তব্য যোগ করা হয়েছে।
declare(strict_types=1); $csrf=\Shongjog\Core\Session::csrf();
$icon=fn(string $n): string => '<svg class="ic" aria-hidden="true"><use href="'.url('assets/brand/icons.svg').'#i-'.$n.'"/></svg>';
$open=0; foreach($rows as $r) if(!in_array($r['status'],['completed','rejected'],true)) $open++;
?>
<div class="pagehead">
  <div>
    <div class="eyebrow">Field work · Minimum necessary detail</div>
    <h1><?=t('tasks')?> &amp; volunteers</h1>
    <p class="lede">Volunteers see only assigned work and minimum necessary location information. Safety notes travel with every task.</p>
  </div>
  <div class="head-figure"><div class="fig" style="color:var(--ink)"><?=num($open)?></div><div class="fig-label">Open tasks<br>of <?=num(count($rows))?> listed</div></div>
</div>
<div class="context-band" data-reveal><figure class="photo bare"><div class="ph"><img src="<?=url('assets/images/volunteers-collection-900.webp')?>" srcset="<?=url('assets/images/volunteers-collection-480.webp')?> 480w, <?=url('assets/images/volunteers-collection-900.webp')?> 900w" sizes="(max-width:700px) 100vw, 300px" width="900" height="600" alt="Volunteers sorting relief donations at a collection desk" loading="lazy" decoding="async"></div><figcaption><span>Relief collection, TSC Dhaka</span><span class="credit"></span></figcaption></figure><div class="cb-body"><div class="eyebrow">Field context</div><h2>Community hands, assigned work</h2><p>Volunteers sorting donations at a collection desk. Tasks here turn that energy into assigned, safety noted field work. With only the location detail each volunteer needs.</p><div class="cb-cap">Documentary archive photo. Not an operation record.</div></div></div>
<section aria-label="Tasks">
  <?php if(!$rows): ?>
    <div class="empty state-empty"><?=$icon('list')?><h3>No tasks assigned</h3><p>Tasks created by command or responders will appear here with area, assignee, due time and safety note.</p></div>
  <?php else: ?>
  <div class="tablewrap"><table>
    <thead><tr><th>Task</th><th>Area</th><th>Assignee</th><th>Status</th><th>Due</th><th>Action</th></tr></thead>
    <tbody>
    <?php foreach($rows as $r): ?>
    <tr>
      <td><strong><?=e($r['title'])?></strong><br><span class="small mut"><?=e($r['description'])?><br>Safety: <?=e($r['safety_note'])?></span></td>
      <td><?=e($r['area_name']??'Not set')?></td>
      <td><?=e($r['assignee_name']??'Unassigned')?></td>
      <td><?=badge($r['status'])?> <?=badge($r['priority'])?></td>
      <td class="small"><?=fmt_dt($r['due_at'])?></td>
      <td><?php if($user): ?><form method="post" action="<?=url('/tasks/status')?>"><input type="hidden" name="_csrf" value="<?=e($csrf)?>"><input type="hidden" name="id" value="<?=e($r['id'])?>"><select name="status" aria-label="Task status"><option>accepted</option><option>in_progress</option><option>completed</option><option>rejected</option><option>escalated</option></select><button class="btn sm">Update</button></form><?php endif; ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
<?php if($user&&in_array($user['role'],['command','responder','admin'],true)): ?>
<details class="panel mt"><summary class="panel-head"><span class="idx">+</span><h2>Create task</h2></summary>
  <form method="post" action="<?=url('/tasks')?>"><input type="hidden" name="_csrf" value="<?=e($csrf)?>"><div class="formgrid">
    <div class="field"><label>Title</label><input name="title" required maxlength="255"></div>
    <?=area_picker($divisions,'area_id',false,'Union (optional)')?>
    <div class="field"><label>Assign to</label><select name="assignee_id"><option value="">Unassigned</option><?php foreach($users as $u): ?><option value="<?=e($u['id'])?>"><?=e($u['name'])?> (<?=e($u['role'])?>)</option><?php endforeach; ?></select></div>
    <div class="field"><label>Priority</label><select name="priority"><option>critical</option><option selected>high</option><option>medium</option><option>low</option></select></div>
  </div>
  <div class="field"><label>Description</label><textarea name="description" rows="3"></textarea></div>
  <div class="field"><label>Safety note</label><textarea name="safety_note" rows="2"></textarea></div>
  <button class="btn primary">Create task</button></form>
</details>
<?php endif; ?>
