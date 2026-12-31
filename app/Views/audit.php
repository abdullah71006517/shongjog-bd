<?php
// বাংলা মন্তব্য: হিসাব যাচাইয়ের পেজ। কাজ বদলানো হয়নি, শুধু মন্তব্য যোগ করা হয়েছে।
declare(strict_types=1);
$icon=fn(string $n): string => '<svg class="ic" aria-hidden="true"><use href="'.url('assets/brand/icons.svg').'#i-'.$n.'"/></svg>';
?>
<div class="pagehead">
  <div>
    <div class="eyebrow">Oversight · Permanent record</div>
    <h1><?=t('audit')?> log</h1>
    <p class="lede">Permanent record for ordinary users. Every critical action records actor, target and time.</p>
  </div>
  <div class="head-figure"><div class="fig" style="color:var(--ink)"><?=num(count($rows))?></div><div class="fig-label">Entries shown<br>(most recent first)</div></div>
</div>
<div class="ops-band"><span class="ob-k">Permanent record</span><span class="ob-t">Approvals, dispatches, verifications and role changes are written once and read many times. Ordinary users cannot edit this record.</span><span class="ob-route">Actor · Target · <b>Time</b></span></div>
<section aria-label="Audit log">
  <?php if(!$rows): ?>
    <div class="empty state-empty"><?=$icon('scroll')?><h3>No audit entries yet</h3><p>Critical actions. Approvals, dispatches, verifications, role changes. Will be recorded here.</p></div>
  <?php else: ?>
  <div class="tablewrap"><table>
    <thead><tr><th>Time (Dhaka)</th><th>Actor</th><th>Action</th><th>Target</th><th>Before → After</th><th>Reason</th></tr></thead>
    <tbody>
    <?php foreach($rows as $r): ?>
    <tr>
      <td class="small num"><?=fmt_dt($r['created_at'])?></td>
      <td><strong><?=e($r['actor_name']??'system')?></strong></td>
      <td><span class="kbd"><?=e($r['action'])?></span></td>
      <td><?=e($r['target_type'])?> #<?=e($r['target_id'])?></td>
      <td class="small"><?=e($r['before_ref'])?> → <?=e($r['after_ref'])?></td>
      <td><?=e($r['reason'])?></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
