<?php
// বাংলা মন্তব্য: মতামতের পেজ। কাজ বদলানো হয়নি, শুধু মন্তব্য যোগ করা হয়েছে।
declare(strict_types=1); $csrf=\Shongjog\Core\Session::csrf();
$icon=fn(string $n): string => '<svg class="ic" aria-hidden="true"><use href="'.url('assets/brand/icons.svg').'#i-'.$n.'"/></svg>';
?>
<div class="pagehead">
  <div>
    <div class="eyebrow">Accountability · Assistance is free</div>
    <h1><?=t('feedback')?> / complaints</h1>
    <p class="lede">Sensitive protection reports are restricted to designated reviewers and never appear on the public map.</p>
  </div>
</div>
<div class="ops-band"><span class="ob-k">Accountability</span><span class="ob-t">Missing aid, diversion and safeguarding cases go to designated reviewers only. Assistance is free. Demanding payment is itself a reportable case.</span><span class="ob-route">Case → Review → <b>Recorded outcome</b></span></div>
<div class="split">
<section class="panel" aria-label="Feedback form">
  <div class="panel-head"><span class="idx">01</span><h2>Raise a case</h2></div>
  <form method="post" action="<?=url('/feedback')?>"><input type="hidden" name="_csrf" value="<?=e($csrf)?>">
  <div class="field"><label for="fb-cat">Category</label><select id="fb-cat" name="category"><?php foreach(['feedback','missing_aid','delivery_complaint','suspected_diversion','organization_dispute','safeguarding'] as $c): ?><option><?=e($c)?></option><?php endforeach; ?></select></div>
  <?=area_picker($divisions,'area_id',false,'Union (optional)')?>
  <div class="field"><label for="fb-desc">Description</label><textarea id="fb-desc" name="description" rows="5" required maxlength="3000" placeholder="What happened? Who demanded payment, what aid was missing, where and when?"></textarea></div>
  <div class="field"><label for="fb-contact">Contact (optional, private)</label><input id="fb-contact" name="contact" maxlength="190"></div>
  <button class="btn primary"><?=$icon('message')?><?=t('submit')?></button>
  <p class="hint">Safeguarding cases are visible only to designated reviewers.</p></form>
</section>
<section aria-label="Cases you may review">
  <div class="panel-head"><span class="idx">02</span><h2 style="font-size:22px">Cases you may review</h2></div>
  <?php if(!$rows): ?>
    <div class="empty state-empty"><?=$icon('shield')?><h3>No cases visible to your role</h3><p>Cases appear here only for the roles allowed to review them. Sensitive reports stay restricted.</p></div>
  <?php endif; ?>
  <?php foreach($rows as $r): ?>
  <article class="area-row">
    <div class="a-top"><span class="kbd"><?=e($r['reference'])?></span><?=badge($r['status'])?><span class="small mut"><?=e($r['category'])?></span><?=$r['is_sensitive']?badge('critical'):''?></div>
    <p class="small" style="margin-top:8px"><?=e($r['description'])?></p>
    <div class="meta"><?=fmt_dt($r['created_at'])?></div>
    <?php if($user&&in_array($user['role'],['command','responder','admin'],true)): ?>
    <form method="post" action="<?=url('/feedback/review')?>" style="display:grid;gap:8px;margin-top:12px;max-width:420px"><input type="hidden" name="_csrf" value="<?=e($csrf)?>"><input type="hidden" name="id" value="<?=e($r['id'])?>">
      <select name="status" aria-label="Review status"><option>in_review</option><option>resolved</option><option>closed</option></select>
      <input name="resolution" placeholder="Resolution" aria-label="Resolution">
      <button class="btn sm" style="justify-self:start">Save review</button></form>
    <?php endif; ?>
  </article>
  <?php endforeach; ?>
</section>
</div>
