<?php
// বাংলা মন্তব্য: রিপোর্ট খোঁজার পেজ। কাজ বদলানো হয়নি, শুধু মন্তব্য যোগ করা হয়েছে।
declare(strict_types=1);
$icon=fn(string $n): string => '<svg class="ic" aria-hidden="true"><use href="'.url('assets/brand/icons.svg').'#i-'.$n.'"/></svg>';
?>
<div class="pagehead">
  <div>
    <div class="eyebrow">Public intake · Private code required</div>
    <h1><?=t('track')?></h1>
    <p class="lede">Enter the reference and the private tracking code you received when you submitted the report. Both are needed. A reference alone shows nothing.</p>
  </div>
</div>
<div class="split rev">
  <aside aria-label="How tracking works">
    <div class="panel-head"><span class="idx">→</span><h2 style="font-size:22px">Reading your status</h2></div>
    <ol class="steps">
      <li><div><h3>Submitted / triage</h3><p>Received and being checked for duplicates and evidence.</p></div></li>
      <li><div><h3>Needs clarification</h3><p>A verifier needs more detail. The reviewer note will say what.</p></div></li>
      <li><div><h3>Verified</h3><p>Confirmed. Aggregated information may now appear on the public map.</p></div></li>
      <li><div><h3>Rejected / closed</h3><p>Closed with a recorded reason, visible here with your code.</p></div></li>
    </ol>

    <div class="ops-band"><span class="ob-k">Private by design</span><span class="ob-t">Your tracking code is the key. Status moves submitted → triage → verified, with the reviewer reason recorded at each step.</span><span class="ob-route">Submitted → <b>Verified</b></span></div>
    <p class="hint mt">Lost your code? Submit a new report with the same details, or use the <a href="<?=url('/feedback')?>">feedback page</a>.</p>
  </aside>
  <section class="panel" aria-label="Track form">
    <form method="post" action="<?=url('/track')?>"><input type="hidden" name="_csrf" value="<?=e(\Shongjog\Core\Session::csrf())?>">
    <div class="field"><label for="t-ref">Reference</label><input id="t-ref" name="reference" required placeholder="SHG-2026-XXXXXX" value="<?=e($ref??'')?>" class="mono" autocomplete="off"></div>
    <div class="field"><label for="t-code">Tracking code</label><input id="t-code" name="code" required class="mono" autocomplete="off"></div>
    <button class="btn primary"><?=$icon('search')?><?=t('search')?></button></form>
    <?php if(!empty($result)): ?>
    <div class="track-result" role="status">
      <div class="eyebrow plain">Report status</div>
      <p style="margin-top:10px"><span class="ref"><?=e($result['reference'])?></span> <?=badge($result['status'])?></p>
      <p><?=e($result['category'])?> · <?=e($result['area_name']??'')?><br>
      <span class="mut small">Submitted <?=fmt_dt($result['created_at'])?> · Updated <?=fmt_dt($result['updated_at'])?></span></p>
      <?php if($result['review_reason']): ?><div class="note-band"><?=$icon('message')?><span><strong>Reviewer note:</strong> <?=e($result['review_reason'])?></span></div><?php endif; ?>
    </div>
    <?php endif; ?>
  </section>
</div>
