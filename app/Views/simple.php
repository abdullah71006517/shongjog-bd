<?php
// বাংলা মন্তব্য: সাধারণ বার্তার পেজ। কাজ বদলানো হয়নি, শুধু মন্তব্য যোগ করা হয়েছে।
declare(strict_types=1);
$icon=fn(string $n): string => '<svg class="ic" aria-hidden="true"><use href="'.url('assets/brand/icons.svg').'#i-'.$n.'"/></svg>';
$isGuidance=str_contains((string)$heading,'guidance')||str_contains((string)$heading,'নির্দেশনা');
?>
<div class="pagehead">
  <div>
    <div class="eyebrow"><?=$isGuidance?'Emergency guidance · জরুরি নির্দেশনা':'SHONGJOG BD'?></div>
    <h1><?php if($isGuidance): ?>Emergency guidance <span class="bn-inline" lang="bn">জরুরি নির্দেশনা</span><?php else: ?><?=e($heading)?><?php endif; ?></h1>
  </div>
</div>
<div class="split guidance-split">
  <section class="panel prose<?=$isGuidance?' guidance-prose':''?>" aria-label="<?=e($heading)?>">
    <?=$bodyHtml?>
  </section>
  <aside class="guidance-side" aria-label="Related">
    <?php if($isGuidance): ?><figure class="photo side-photo bare"><div class="ph"><img src="<?=url('assets/images/haor-home-900.webp')?>" srcset="<?=url('assets/images/haor-home-480.webp')?> 480w, <?=url('assets/images/haor-home-900.webp')?> 900w" sizes="(max-width:1024px) 100vw, 38vw" width="900" height="600" alt="Homes surrounded by haor floodwater at Tanguar Haor" loading="lazy" decoding="async"></div><figcaption><span>Tanguar Haor. Living with seasonal water</span><span class="credit">Photo: Sumon Mallick, CC BY SA 4.0</span></figcaption></figure><?php endif; ?>

    <div class="panel-head"><span class="idx">→</span><h2 style="font-size:22px">Act on it</h2></div>
    <div class="rows">
      <article class="erow"><div class="no">01</div><div><h3><a class="act-link" href="<?=url('/report')?>"><span><?=t('report')?></span><?=$icon('arrow')?></a></h3><p>Report an incident or a need. No account needed; starts unverified.</p></div></article>
      <article class="erow"><div class="no">02</div><div><h3><a class="act-link" href="<?=url('/track')?>"><span><?=t('track')?></span><?=$icon('arrow')?></a></h3><p>Follow your report with its reference and private tracking code.</p></div></article>
      <article class="erow"><div class="no">03</div><div><h3><a class="act-link" href="<?=url('/command')?>"><span><?=t('command')?></span><?=$icon('arrow')?></a></h3><p>The shared operational picture: areas, gaps, assistance points.</p></div></article>
      <article class="erow"><div class="no">04</div><div><h3><a class="act-link" href="<?=url('/feedback')?>"><span><?=t('feedback')?></span><?=$icon('arrow')?></a></h3><p>Complaints and safeguarding reports. Assistance is free. Report anyone demanding payment.</p></div></article>
    </div>
  </aside>
</div>
