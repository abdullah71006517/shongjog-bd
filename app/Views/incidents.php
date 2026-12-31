<?php
// বাংলা মন্তব্য: ঘটনার তালিকার পেজ। কাজ বদলানো হয়নি, শুধু মন্তব্য যোগ করা হয়েছে।
declare(strict_types=1); $csrf=\Shongjog\Core\Session::csrf(); $canVerify=$user&&in_array($user['role'],['command','responder','admin'],true);
$icon=fn(string $n): string => '<svg class="ic" aria-hidden="true"><use href="'.url('assets/brand/icons.svg').'#i-'.$n.'"/></svg>';
$verified=0; foreach($rows as $r) if($r['status']==='verified') $verified++;
?>
<div class="pagehead">
  <div>
    <div class="eyebrow">Verification queue</div>
    <h1><?=t('incidents')?></h1>
    <p class="lede">Reported is not verified. Duplicate suggestions never delete the original, and evidence stays private.</p>
  </div>
  <div class="head-figure"><div class="fig" style="color:var(--ink)"><?=num($verified)?><span class="mut"> / <?=num(count($rows))?></span></div><div class="fig-label">Verified / listed<br>incidents</div></div>
</div>
<div class="context-band" data-reveal><figure class="photo bare"><div class="ph"><img src="<?=url('assets/images/urban-flood-900.webp')?>" srcset="<?=url('assets/images/urban-flood-480.webp')?> 480w, <?=url('assets/images/urban-flood-900.webp')?> 900w" sizes="(max-width:700px) 100vw, 300px" width="900" height="600" alt="A flooded street with a rickshaw van in Bahaddarhat, Chattogram" loading="lazy" decoding="async"></div><figcaption><span>Bahaddarhat, Chattogram, 2024</span><span class="credit"></span></figcaption></figure><div class="cb-body"><div class="eyebrow">Field context</div><h2>Categories, not evidence</h2><p>Flood · fire · landslide · cyclone · medical · road blocked · shelter · water · food. The photo here is a public documentary image of a flooded street. Reporter evidence attached to an incident stays private and is never shown on this page.</p><div class="cb-cap">Documentary archive photo. Not an operation record.</div></div></div>
<section aria-label="Incidents">
  <?php if(!$rows): ?>
    <div class="empty state-empty"><?=$icon('alert')?><h3>No incidents listed</h3><p>Reports submitted through the public intake will appear here for triage and verification.</p>
    <p class="mt"><a class="btn" href="<?=url('/report')?>"><?=t('report')?></a></p></div>
  <?php else: ?>
  <div class="tablewrap"><table>
    <thead><tr><th>Reference</th><th>Category / Area</th><th>Description</th><th>Status</th><th>Freshness</th><?php if($canVerify): ?><th>Verify</th><?php endif; ?></tr></thead>
    <tbody>
    <?php foreach($rows as $r): ?>
    <tr>
      <td><span class="kbd"><?=e($r['reference'])?></span><?php if($r['duplicate_of_id']): ?><br><span class="small mut">Possible duplicate of #<?=e($r['duplicate_of_id'])?></span><?php endif; ?></td>
      <td><strong><?=e($r['category'])?></strong><br><span class="small mut"><?=e($r['area_name']??'')?> · <?=e($r['source'])?></span></td>
      <td><?=e($r['description'])?><?php if($r['evidence_path']&&$canVerify): ?><br><a href="<?=url('/evidence?f='.urlencode($r['evidence_path']))?>">Private evidence</a><?php endif; ?></td>
      <td><?=badge($r['status'])?><br><?=badge($r['severity'])?></td>
      <td class="small"><?=fmt_dt($r['updated_at'])?><?=is_stale($r['updated_at'])?'<br>'.badge('stale'):''?></td>
      <?php if($canVerify): ?><td><form method="post" action="<?=url('/incidents/verify')?>"><input type="hidden" name="_csrf" value="<?=e($csrf)?>"><input type="hidden" name="id" value="<?=e($r['id'])?>">
        <select name="status" aria-label="Decision"><option value="verified">Verified</option><option value="triage">Triage</option><option value="needs_clarification">Needs clarification</option><option value="rejected">Rejected</option><option value="closed">Closed</option></select>
        <input name="reason" placeholder="Reason" aria-label="Reason"><button class="btn primary sm">Save decision</button></form></td><?php endif; ?>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
