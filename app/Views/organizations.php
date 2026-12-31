<?php
// বাংলা মন্তব্য: সংস্থার পেজ। কাজ বদলানো হয়নি, শুধু মন্তব্য যোগ করা হয়েছে।
declare(strict_types=1); $csrf=\Shongjog\Core\Session::csrf();
$icon=fn(string $n): string => '<svg class="ic" aria-hidden="true"><use href="'.url('assets/brand/icons.svg').'#i-'.$n.'"/></svg>';
$verified=0; foreach($rows as $r) if($r['status']==='verified') $verified++;
?>
<div class="pagehead">
  <div>
    <div class="eyebrow">Who may publish and confirm</div>
    <h1><?=t('organizations')?></h1>
    <p class="lede">Unverified organizations cannot publish trusted inventory or confirm official delivery.</p>
  </div>
  <div class="head-figure"><div class="fig" style="color:var(--ink)"><?=num($verified)?><span class="mut"> / <?=num(count($rows))?></span></div><div class="fig-label">Verified / registered<br>organizations</div></div>
</div>
<div class="context-band" data-reveal><figure class="photo bare"><div class="ph"><img src="<?=url('assets/images/relief-box-900.webp')?>" srcset="<?=url('assets/images/relief-box-480.webp')?> 480w, <?=url('assets/images/relief-box-900.webp')?> 900w" sizes="(max-width:700px) 100vw, 300px" width="900" height="600" alt="A relief box being handed over at a shelter centre in Noakhali" loading="lazy" decoding="async"></div><figcaption><span>Noakhali shelter centre, 2024</span><span class="credit"></span></figcaption></figure><div class="cb-body"><div class="eyebrow">Field context</div><h2>Verified hands, accountable delivery</h2><p>A relief box changing hands at a shelter centre is the moment this page governs: only verified organizations publish trusted stock and confirm that delivery actually happened.</p><div class="cb-cap">Documentary archive photo. Not an operation record.</div></div></div>
<section aria-label="Organizations">
  <?php if(!$rows): ?>
    <div class="empty state-empty"><?=$icon('building')?><h3>No organizations registered</h3><p>Register below. An administrator verifies each organization before it can publish trusted stock.</p></div>
  <?php else: ?>
  <div class="tablewrap"><table>
    <thead><tr><th>Name</th><th>Type</th><th>Status</th><th>Service area</th><th>Sectors</th><?php if($user&&$user['role']==='admin'): ?><th>Admin</th><?php endif; ?></tr></thead>
    <tbody>
    <?php foreach($rows as $r): ?>
    <tr>
      <td><?php $parts=preg_split('/\s+/',trim((string)$r['name']))?:[]; $ini=''; foreach(array_slice($parts,0,2) as $w) $ini.=mb_strtoupper(mb_substr($w,0,1)); ?><span class="org-mark" aria-hidden="true"><?=e($ini?:'Not set')?></span><strong><?=e($r['name'])?></strong></td>
      <td><?=e($r['type'])?></td>
      <td><?=badge($r['status'])?></td>
      <td><?=e($r['service_area']??'Not set')?></td>
      <td><?=e($r['sectors']??'Not set')?></td>
      <?php if($user&&$user['role']==='admin'): ?><td><form method="post" action="<?=url('/organizations/status')?>"><input type="hidden" name="_csrf" value="<?=e($csrf)?>"><input type="hidden" name="id" value="<?=e($r['id'])?>"><select name="status" aria-label="Organization status"><option>verified</option><option>pending</option><option>suspended</option></select><button class="btn sm">Save</button></form></td><?php endif; ?>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
<details class="panel mt"><summary class="panel-head"><span class="idx">+</span><h2>Register organization</h2></summary>
  <form method="post" action="<?=url('/organizations')?>"><input type="hidden" name="_csrf" value="<?=e($csrf)?>"><div class="formgrid">
    <div class="field"><label>Name</label><input name="name" required maxlength="190"></div>
    <div class="field"><label>Type</label><select name="type"><?php foreach(['ngo','government','business','hospital','university','community','supplier','logistics','volunteer_group'] as $t): ?><option><?=e($t)?></option><?php endforeach; ?></select></div>
    <div class="field"><label>Contact email</label><input type="email" name="contact_email"></div>
    <div class="field"><label>Service area</label><input name="service_area" maxlength="190"></div>
    <div class="field"><label>Sectors</label><input name="sectors" placeholder="WASH, Food, Shelter"></div>
  </div>
  <button class="btn primary">Submit for verification</button>
  <p class="hint">Registration starts as pending. Trusted inventory and delivery confirmation unlock after verification.</p></form>
</details>
