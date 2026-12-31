<?php
// বাংলা মন্তব্য: ঘটনা রিপোর্ট করার পেজ। কাজ বদলানো হয়নি, শুধু মন্তব্য যোগ করা হয়েছে।
declare(strict_types=1);
$icon=fn(string $n): string => '<svg class="ic" aria-hidden="true"><use href="'.url('assets/brand/icons.svg').'#i-'.$n.'"/></svg>';
?>
<div class="pagehead">
  <div>
    <div class="eyebrow">Public intake · No account needed</div>
    <h1><?=t('report')?> <span class="bn-inline" lang="bn">ঘটনা জানান</span></h1>
    <p class="lede">Tell us what happened and what help is needed. Your report starts as <strong>unverified</strong> and is checked before anything appears on the public map.</p>
  </div>
</div>
<div class="split report-split">
<section class="panel report-panel" aria-label="Report form">
  <div class="note-band red mb"><?=$icon('phone')?><span>Do not approach danger to submit a report. Call <strong>999</strong> for immediate danger. Give an approximate area. Never publish your exact home location.</span></div>
  <form method="post" action="<?=url('/report')?>" enctype="multipart/form-data" data-offline="incident"><input type="hidden" name="_csrf" value="<?=e(\Shongjog\Core\Session::csrf())?>">
  <div class="formgrid">
    <div class="field"><label for="r-event">Event</label><select id="r-event" name="event_id"><option value="">Unknown / not listed</option><?php foreach($events as $ev): ?><option value="<?=e($ev['id'])?>"><?=e($ev['title'])?></option><?php endforeach; ?></select></div>
    <?=area_picker($divisions,'area_id',true)?>
    <div class="field"><label for="r-cat">Category</label><select id="r-cat" name="category"><?php foreach(['flood','fire','landslide','cyclone','earthquake','medical','road_blocked','shelter','water','food','other'] as $c): ?><option value="<?=e($c)?>"><?=e(ucwords(str_replace('_',' ',$c)))?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="r-obs">Observed at</label><input id="r-obs" type="datetime-local" name="observed_at" aria-describedby="r-obs-hint"><p class="field-hint" id="r-obs-hint">Date format dd/mm/yyyy, then time.</p></div>
    <div class="field"><label for="r-lat">Approximate latitude (optional)</label><input id="r-lat" name="lat" inputmode="decimal" placeholder="Optional"></div>
    <div class="field"><label for="r-lng">Approximate longitude (optional)</label><input id="r-lng" name="lng" inputmode="decimal" placeholder="Optional"></div>
    <div class="field"><label for="r-name">Your name (optional)</label><input id="r-name" name="reporter_name" maxlength="190" autocomplete="name"></div>
    <div class="field"><label for="r-contact">Contact (optional, never public)</label><input id="r-contact" name="reporter_contact" maxlength="190"></div>
  </div>
  <div class="field"><label for="r-desc">Description / বিবরণ <span class="req">*</span></label><textarea id="r-desc" name="description" rows="5" required maxlength="3000" placeholder="What happened, who is affected, what help is needed?"></textarea></div>
  <div class="field"><label for="r-ev">Evidence photo or PDF (optional, max 5 MB, private)</label><input id="r-ev" type="file" name="evidence" accept=".jpg,.jpeg,.png,.webp,.pdf"></div>
  <div class="submit-row"><button class="btn signal"><?=$icon('siren')?><?=t('submit')?></button>
  <p class="offline-note"><strong>Offline?</strong> Submit anyway. It will queue on this device and sync later. Queued is not confirmed by the server.</p></div>
  </form>
</section>
<aside aria-label="What happens next">
  <figure class="photo side-photo bare"><div class="ph"><img src="<?=url('assets/images/boat-ghat-900.webp')?>" srcset="<?=url('assets/images/boat-ghat-480.webp')?> 480w, <?=url('assets/images/boat-ghat-900.webp')?> 900w" sizes="(max-width:1024px) 100vw, 38vw" width="900" height="600" alt="People boarding a boat at a village ghat beside a bamboo bridge" loading="lazy" decoding="async"></div><figcaption><span>Village ghat. How help often arrives</span><span class="credit">Photo: Khokarahman, CC BY SA 4.0</span></figcaption></figure>

  <div class="panel-head"><span class="idx">→</span><h2 style="font-size:22px">What happens next?</h2></div>
  <ol class="steps">
    <li><div><h3>Reference issued</h3><p>You receive a reference and a private tracking code. Keep both.</p></div></li>
    <li><div><h3>Triage</h3><p>A triage user checks duplicates and evidence. Originals are never deleted by a duplicate suggestion.</p></div></li>
    <li><div><h3>Verification</h3><p>An authorized verifier confirms, asks for clarification, or rejects with a reason.</p></div></li>
    <li><div><h3>Public picture</h3><p>Only verified, aggregated information appears on the public map.</p></div></li>
  </ol>
  <p class="mt"><a class="btn" href="<?=url('/track')?>"><?=$icon('search')?><?=t('track')?></a></p>
  <div class="note-band mt"><?=$icon('shield')?><span>Assistance is free. If anyone demands payment, report it through the <a href="<?=url('/feedback')?>">feedback page</a>.</span></div>
</aside>
</div>
