<?php
// বাংলা মন্তব্য: হোম পেজের ডিজাইন। কাজ বদলানো হয়নি, শুধু মন্তব্য যোগ করা হয়েছে।
declare(strict_types=1);
$icon=fn(string $n): string => '<svg class="ic" aria-hidden="true"><use href="'.url('assets/brand/icons.svg').'#i-'.$n.'"/></svg>';
$bn=($lang??'en')==='bn';
$approved=(float)$ledger['approvedNeed']; $delivered=(float)$ledger['verifiedDelivered'];
$incoming=(float)$ledger['qualifyingIncoming']; $pledged=(float)$ledger['pledged']; $gap=(float)$ledger['gap'];
$unit=(string)$ledger['unit']; $pct=$approved>0?(int)round(min(100,$delivered/$approved*100)):0;
$slides=[
 ['hero-responders','480,900,1280,1920','Responders on foot. Photo: Editorstandard, CC BY SA 4.0.'],
 ['food-distribution','480,900,1600','Relief food handover. Photo: Needy Foundation, CC BY SA 4.0.'],
 ['relief-box','480,900,1920','Relief box handover. Photo: Press Information Department, public domain.'],
 ['volunteers-collection','480,900,1920','Volunteers sorting donations. Photo: Wasiul Bahar, CC BY SA 4.0.'],
 ['tube-well','480,900,1920','Safe water at a tube well. Photo: Needy Foundation, CC BY SA 4.0.'],
 ['river-boat','480,900,1920','Boat on the flooded Teesta. Photo: Kayser Ahmad, CC BY SA 3.0.'],
];
$srcset=function(string $base,string $widths): string {
  $out=[]; foreach(explode(',',$widths) as $w) $out[]=url('assets/images/'.$base.'-'.$w.'.webp').' '.$w.'w'; return implode(', ',$out);
};
$img=function(string $base,string $widths,string $sizes,string $alt,string $cls='') use ($srcset): string {
  $ws=explode(',',$widths); $src=$ws[count($ws)>1?1:0];
  return '<img'.($cls?' class="'.$cls.'"':'').' src="'.url('assets/images/'.$base.'-'.$src.'.webp').'" srcset="'.$srcset($base,$widths).'" sizes="'.$sizes.'" alt="'.e($alt).'" loading="lazy" decoding="async">';
};
?>
<div class="cine-hero">
<div class="cine-media" aria-hidden="true">
<?php foreach($slides as $i=>[$base,$widths,$credit]): ?>
<img class="cine-slide s<?=$i+1?>" src="<?=url('assets/images/'.$base.'-900.webp')?>" srcset="<?=$srcset($base,$widths)?>" sizes="100vw" alt="" <?=$i===0?'loading="eager" fetchpriority="high" decoding="sync"':'loading="lazy" decoding="async"'?>>
<?php endforeach; ?>
</div>
<div class="cine-scrim" aria-hidden="true"></div>
<div class="cine-inner">
<div class="cine-copy">
<p class="eyebrow"><?=$bn?'SHONGJOG BD · ৪,৫৪০টি ইউনিয়ন':'SHONGJOG BD · '.num($geography['unions']).' unions'?></p>
<h1><span class="thin"><?=$bn?'যাচাই করা চাহিদা।':'Verified need.'?></span> <span><?=$bn?'পৌঁছানো সহায়তা।':'Delivered aid.'?></span> <span class="gapword"><?=$bn?'বাকি ঘাটতি।':'Remaining shortage.'?></span></h1>
<p class="cine-lede"><span><?=$bn?'একটি সংকট। একটি যৌথ চিত্র। সমন্বিত সহায়তা। ঘটনা জানান এবং দেখুন কোথায় সাহায্য এখনো দরকার।':'One crisis. One shared picture. Coordinated assistance. Report an incident and see where help is still missing.'?></span></p>
<div class="cine-ctas">
<a class="btn signal" href="<?=url('/report')?>"><?=$icon('siren')?><span><?=$bn?'ঘটনা জানান':'Report incident'?></span><?=$icon('arrow')?></a>
<a class="btn ghost" href="<?=url('/needs')?>"><?=$icon('scale')?><span><?=$bn?'হিসাব দেখুন':'View the ledger'?></span></a>
</div>
<p class="cine-note"><?=$icon('phone')?><span><span><?=$bn?'বিপদে আছেন? সবার আগে':'In danger? Call'?></span> <strong><?=$bn?'৯৯৯':'999'?></strong> <span><?=$bn?'নম্বরে কল করুন।':'first.'?></span></span></p>
</div>
<aside class="ledger cine-ledger ref-ledger aid-card" id="aidCard" aria-label="Aid ledger" data-ledger-card data-ledger-endpoint="<?=url('/api/v1/ledger')?>" data-ledger-initial="<?=e(json_encode($ledger,JSON_UNESCAPED_UNICODE))?>">
<div class="aid-head"><h3><span class="aid-shield"><?=$icon('shield')?></span><span><?=$bn?'সহায়তার হিসাব':'Aid ledger'?></span></h3><span class="live"><i aria-hidden="true"></i><span><?=$bn?'বর্তমান অবস্থা':'Current status'?></span></span></div>
<p class="aid-status" id="ledgerStatus" role="status"<?=$approved>0?' hidden':''?>><?=$bn?'এখনো অনুমোদিত চাহিদা রেকর্ড হয়নি। যাচাইয়ের পর সংখ্যা এখানে দেখা যাবে।':'No approved need recorded yet. Figures will appear here after verification.'?></p>
<p class="aid-status" id="ledgerContext"<?=$approved>0?'':' hidden'?>><?=e(trim(($ledger['item']??'').' · '.($ledger['area']??''),' ·'))?></p>
<div class="stats">
<div class="stat green"><span class="stat-ic"><?=$icon('scale')?></span><div><b><span data-ledger="approvedNeed"><?=num($approved)?></span><small data-ledger-unit><?=e($unit)?></small></b><span class="stat-label"><?=$bn?'অনুমোদিত চাহিদা':'Approved need'?></span></div></div>
<div class="stat green"><span class="stat-ic"><?=$icon('check')?></span><div><b><span data-ledger="verifiedDelivered"><?=num($delivered)?></span><small data-ledger-unit><?=e($unit)?></small></b><span class="stat-label"><?=$bn?'যাচাই করা বিতরণ':'Verified delivered'?></span></div></div>
<div class="stat orange"><span class="stat-ic"><?=$icon('box')?></span><div><b><span data-ledger="qualifyingIncoming"><?=num($incoming)?></span><small data-ledger-unit><?=e($unit)?></small></b><span class="stat-label"><?=$bn?'যোগ্য আগত সহায়তা':'Qualifying incoming'?></span></div></div>
<div class="stat blue"><span class="stat-ic"><?=$icon('users')?></span><div><b><span data-ledger="pledged"><?=num($pledged)?></span><small data-ledger-unit><?=e($unit)?></small></b><span class="stat-label"><?=$bn?'প্রতিশ্রুতি গণনায় নয়':'Pledged, not counted'?></span></div></div>
</div>
<h4><?=$icon('chart')?><span><?=$bn?'বিতরণের অগ্রগতি':'Delivery progress'?></span></h4>
<div class="bar" id="ledgerBar" role="progressbar" aria-label="<?=$bn?'বিতরণের অগ্রগতি':'Delivery progress'?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?=$pct?>"><div id="ledgerBarFill" style="width:<?=$pct?>%"></div></div>
<div class="ends"><span id="ledgerDeliveredPct"><?=$bn?'বিতরণ হয়েছে ':'Delivered '?><?=$pct?>%</span><span id="ledgerRemaining"><?=$approved>0?($bn?'অবশিষ্ট ':'Remaining ').num($gap).' '.e($unit):($bn?'অনুমোদনের পর ঘাটতি দেখা যাবে':'Gap appears after approval')?></span></div>
<p class="note"><span class="check-ic"><?=$icon('check')?></span><span><?=$bn?'যাচাই করা রেকর্ডের ওপর ভিত্তি করে হিসাব।':'Figures rest on verified records only.'?></span></p>
</aside>
</div>
<div class="cine-geo-band"><div class="cine-geo-in">
<div class="cine-geo" aria-label="National geography">
<div class="geo-item"><?=$icon('layers')?><span><span class="gv" data-count="8"><?=num($geography['divisions'])?></span><span class="gk"><?=$bn?'বিভাগ':'Divisions'?></span></span></div>
<div class="geo-item"><?=$icon('map')?><span><span class="gv" data-count="64"><?=num($geography['districts'])?></span><span class="gk"><?=$bn?'জেলা':'Districts'?></span></span></div>
<div class="geo-item"><?=$icon('pin')?><span><span class="gv" data-count="495"><?=num($geography['upazilas'])?></span><span class="gk"><?=$bn?'উপজেলা':'Upazilas'?></span></span></div>
<div class="geo-item"><?=$icon('home')?><span><span class="gv" data-count="4540"><?=num($geography['unions'])?></span><span class="gk"><?=$bn?'ইউনিয়ন':'Unions'?></span></span></div>
</div>
<p class="cine-credits"><?php foreach($slides as $i=>[$base,$widths,$credit]): ?><span class="c<?=$i+1?>"><?=e($credit)?></span><?php endforeach; ?></p>
</div></div>
<div class="cine-progress" aria-hidden="true"><i></i></div>
</div>

<section class="gap-section" aria-label="How the gap closes"><div class="chain-head"><div class="chain-head-copy"><span class="chain-pill"><?=$bn?'যাচাই করা সহায়তা পর্যবেক্ষণ':'Verified aid tracking'?></span><h2 class="chain-title"><span><?=$bn?'ঘাটতি কীভাবে':'How the gap'?></span><span class="closes"><?=$bn?'কমে।':'closes.'?></span></h2><p><?=$bn?'পরের সংখ্যা বদলানোর আগে প্রতিটি ধাপ ঘটতে হয়। যাচাই ছাড়া কোনো সংখ্যা বদলায় না।':'Each step must happen before the next figure can change. No figure moves without verification.'?></p></div><figure class="photo bare chain-photo"><div class="ph"><?=$img('food-distribution','480,900,1600','(max-width: 960px) 100vw, 58vw','Relief food sacks being handed to a resident at a distribution point')?></div><figcaption><span><?=$bn?'বিতরণ কেন্দ্রে ত্রাণ হস্তান্তর':'Relief handover at a distribution point'?></span><span class="credit">Photo: Needy Foundation, CC BY SA 4.0</span></figcaption></figure></div><div class="chain" aria-label="How the ledger works"><?php
$steps=[
 ['shelter-raft','480,900','pos-need','A woman and child on a makeshift raft in floodwater moving to shelter','Verified need','যাচাই করা চাহিদা','Assessed, approved by command.','মূল্যায়ন করা, কমান্ডের অনুমোদন পাওয়া।'],
 ['relief-sacks','480,900','pos-stock','Relief sacks stacked under cover at a collection point','Available stock','উপলব্ধ মজুত','From verified organizations only.','শুধু যাচাই করা সংগঠন থেকে।'],
 ['volunteers-collection','480,900','pos-alloc','Volunteers sorting relief donations at a collection desk','Approved allocation','অনুমোদিত বরাদ্দ','A human approves. Stock is reserved.','একজন মানুষ অনুমোদন করেন। মজুত সংরক্ষিত হয়।'],
 ['boat-ghat','480,900','pos-dispatch','People boarding a boat at a village ghat beside a bamboo bridge','Dispatch','পাঠানো','In transit. Not delivered yet.','পথে আছে। এখনো বিতরণ হয়নি।'],
 ['relief-box','480,900','pos-delivery','A relief box being handed over at a shelter centre','Verified delivery','যাচাই করা বিতরণ','Receipt confirmed by a verifier.','যাচাইকারী প্রাপ্তি নিশ্চিত করেন।'],
 ['haor-home','480,900','pos-shortage','Homes surrounded by floodwater at Tanguar Haor','Remaining shortage','বাকি ঘাটতি','What is still missing, in the open.','যা এখনো নেই, প্রকাশ্যেই।'],
];
foreach($steps as $i=>[$base,$widths,$pos,$alt,$h,$hbn,$p,$pbn]): ?>
<div class="step"><div class="step-photo"><?=$img($base,$widths,'(max-width: 560px) 38vw, (max-width: 1180px) 30vw, 17vw',$alt,$pos)?></div><div class="step-body"><span class="n"><?=$bn?'ধাপ ০'.($i+1):'Step 0'.($i+1)?></span><h3><?=$bn?$hbn:$h?></h3><p><?=$bn?$pbn:$p?></p></div></div>
<?php endforeach; ?></div><p class="chain-source"><span><?=$bn?'ছবি কৃতিত্বপ্রাপ্ত প্রামাণ্য উৎস থেকে।':'Photos from credited documentary sources.'?></span> <a href="<?=url('/credits')?>"><?=$bn?'কৃতিত্ব দেখুন।':'See Credits.'?></a></p></section>

<?php $opsTotal=(int)$stats['active_events']+(int)$stats['approved_needs']+(int)$stats['orgs_verified']+(int)$stats['incidents']; ?>
<p class="status-line"><?=$icon('shield')?><span><?php if($opsTotal===0): ?><strong><?=$bn?'কার্যকর রেকর্ড খালি।':'Operational records are empty.'?></strong> <span><?=$bn?'এখনো কোনো সক্রিয় ঘটনা, অনুমোদিত চাহিদা, যাচাই করা সংগঠন বা ঘটনার রিপোর্ট রেকর্ড হয়নি।':'No active event, approved need, verified organization or incident report is recorded yet.'?></span><?php else: ?><strong><?=$bn?'বর্তমান রেকর্ড।':'Current record.'?></strong> <?=num($stats['active_events'])?> active events, <?=num($stats['approved_needs'])?> approved needs, <?=num($stats['verified_incidents'])?> verified incidents from <?=num($stats['incidents'])?> reports, and <?=num($stats['orgs_verified'])?> verified organizations.<?php endif; ?></span></p>

<div class="story-grid">
<figure class="photo bare"><div class="ph"><?=$img('flood-aerial','480,900,1920','(max-width: 900px) 100vw, 58vw','Aerial view of flooded settlements and fields in Bangladesh')?></div>
<figcaption><span><?=$bn?'বন্যাকবলিত জনপদ, উপর থেকে':'Flooded settlements from above'?></span><span class="credit">Photo: Ashraful Islam Shimul, CC BY 4.0</span></figcaption></figure><figure class="photo bare story-photo-2"><div class="ph"><?=$img('cyclone-shelter','480,900','(max-width: 900px) 100vw, 58vw','People on the ramp of a raised cyclone shelter in Bangladesh')?></div><figcaption><span><?=$bn?'উঁচু ঘূর্ণিঝড় আশ্রয়কেন্দ্র':'Raised cyclone shelter'?></span><span class="credit">Photo: Helena Wright, CC BY 2.0</span></figcaption></figure>
<div class="story-rows">
<article><span class="n"><span class="n-pill">01</span> <span><?=$bn?'পুরো চিত্র দেখুন':'See the whole picture'?></span></span><h3><?=$bn?'এক ঘটনা, অনেক ইউনিয়ন, এক হিসাব':'One event, many unions, one ledger'?></h3>
<p><?=$bn?'বন্যার পানি প্রশাসনিক সীমানা মানে না। প্রতিটি অনুমোদিত চাহিদা, মজুত আর পাঠানো সহায়তা এক যৌথ চিত্রে থাকে, যাতে দুটি সংগঠন একই গ্রামে না যায় আর পাশের গ্রাম অপেক্ষা না করে।':'Floodwater does not respect administrative lines. Every approved need, stock lot and dispatch for an event stays in one shared picture, so two organizations do not deliver to the same village while the next one waits.'?></p></article>
<article><span class="n"><span class="n-pill">02</span> <span><?=$bn?'শুধু যা পৌঁছেছে তাই গুনুন':'Count only what arrived'?></span></span><h3><?=$bn?'পাঠানো মানেই বিতরণ নয়':'Dispatch is not delivery'?></h3>
<p><?=$bn?'গুদাম থেকে ট্রাক বের হলে পানিতে দাঁড়ানো পরিবারের কিছু বদলায় না। প্রাপ্তি যাচাই হলেই ঘাটতি কমে। প্রতিশ্রুতি আর সংরক্ষিত মজুত দেখা যায়, কিন্তু কাগজে ঘাটতি কমায় না।':'A truck leaving a warehouse changes nothing for a family standing in water. The gap falls only when receipt is verified. Pledges and reserved stock stay visible, but they never shrink the shortage on paper.'?></p></article>
<article><span class="n"><span class="n-pill">03</span> <span><?=$bn?'যা নেই তা বলুন':'Say what is missing'?></span></span><h3><?=$bn?'ঘাটতি প্রকাশ্যেই থাকে':'The shortage stays in the open'?></h3>
<p><?=$bn?'বাকি ঘাটতি প্রকাশ করা হয়, লুকানো হয় না। তাতেই নতুন সংগঠন, বিশ্ববিদ্যালয়ের দল বা স্থানীয় স্বেচ্ছাসেবীরা ঠিক কোথায় সাহায্য দরকার তা দেখতে পায়।':'Remaining gap is published, not buried. That is what lets a new organization, a university team or a local volunteer group see exactly where help is still needed.'?></p></article>
</div>
</div>

<div class="touch-grid" aria-label="People at the centre of the work">
<figure class="photo bare"><div class="ph"><?=$img('shelter-raft','480,900,1600,1920','(max-width: 900px) 100vw, 33vw','A woman and child on a makeshift raft moving to shelter during Sylhet flash flood')?></div>
<figcaption><span><?=$bn?'আশ্রয়ের পথে, সিলেট':'Moving to shelter, Sylhet'?></span><span class="credit">Photo: Nayeemibnmatiur, CC BY SA 4.0</span></figcaption></figure>
<figure class="photo bare"><div class="ph"><?=$img('medical-nurse','480,900','(max-width: 900px) 100vw, 33vw','A Bangladeshi nurse preparing an IV drip in a clinic')?></div>
<figcaption><span><?=$bn?'চিকিৎসা সহায়তা, কক্সবাজার':'Medical care, Cox’s Bazar'?></span><span class="credit">Photo: DFID, CC BY 2.0</span></figcaption></figure>
<figure class="photo bare"><div class="ph"><?=$img('boat-ghat','480,900','(max-width: 900px) 100vw, 33vw','People boarding a boat at a village ghat beside a bamboo bridge')?></div>
<figcaption><span><?=$bn?'গ্রামের ঘাটে নৌকা':'Boat at a village ghat'?></span><span class="credit">Photo: Khokarahman, CC BY SA 4.0</span></figcaption></figure>
</div>

<div class="section-head"><div><p class="eyebrow"><?=$bn?'ভূগোল':'Geography'?></p><h2><?=$bn?'আপনার ইউনিয়ন খুঁজুন':'Find your union'?></h2></div><span class="sp"></span>
<p class="mut small" style="max-width:44ch"><?=$bn?'জাতীয় মোট ৮টি বিভাগ, ৬৪টি জেলা, ৪৯৫টি উপজেলা ও ৪,৫৪০টি ইউনিয়ন। প্রতিটি ইউনিয়ন খোঁজা যায়।':'National totals are 8 divisions, 64 districts, 495 upazilas and 4,540 unions. Every union is searchable.'?></p></div>
<div class="home-map-grid"><?php $posterCompact=true; require __DIR__.'/poster.php'; ?><div><?=area_picker($divisions,'area_id',false,'Union',true)?></div></div>

<div class="section-head"><div><p class="eyebrow"><?=$bn?'পরিস্থিতি':'Situation'?></p><h2><?=$bn?'ঘটনা, হালনাগাদ, সহায়তা কেন্দ্র':'Events, updates, assistance points'?></h2></div><span class="sp"></span>
<a class="btn ghost sm" href="<?=url('/command')?>"><span><?=$bn?'কমান্ড সেন্টার খুলুন':'Open command center'?></span> <?=$icon('arrow')?></a></div>
<div class="split">
<section aria-label="Active events and public updates">
<div class="rows">
<?php if(!$events && !$updates): ?>
<div class="empty state-empty compact"><?=$icon('alert')?><h3><?=$bn?'প্রকাশিত সক্রিয় ঘটনা নেই':'No active events published'?></h3><p><?=$bn?'ঘটনা সক্রিয় হলে এবং সরকারি হালনাগাদ অনুমোদিত হলে প্রকাশক ও সময়সহ এখানে আসবে।':'When an event is activated and public updates are approved, they will appear here with their issuer and time.'?></p><p class="empty-action"><a class="btn primary sm" href="<?=url('/report')?>"><?=$bn?'ঘটনা জানান':'Report an incident'?></a></p></div>
<?php endif; ?>
<?php $i=0; foreach($events as $ev): $i++; ?>
<article class="erow"><div class="no"><?=str_pad((string)$i,2,'0',STR_PAD_LEFT)?></div>
<div><h3><?=e($ev['title'])?> <?=badge($ev['status'])?><?=is_stale($ev['updated_at'])?' '.badge('stale'):''?></h3>
<div class="meta"><?=e($ev['hazard'])?> · <?=e($ev['area_name']??'')?> · Updated <?=fmt_dt($ev['updated_at'])?></div>
<p><?=e($ev['description'])?></p></div>
</article>
<?php endforeach; ?>
<?php foreach($updates as $up): $i++; ?>
<article class="erow"><div class="no"><?=str_pad((string)$i,2,'0',STR_PAD_LEFT)?></div>
<div><h3><?=e($up['title'])?></h3>
<div class="meta">Issuer: <?=e($up['issuer'])?> · <?=fmt_dt($up['created_at'])?></div>
<p><?=e($up['body'])?></p></div>
</article>
<?php endforeach; ?>
</div>
</section>
<section aria-label="Approved assistance points">
<div class="panel-head"><h2><?=$bn?'অনুমোদিত সহায়তা কেন্দ্র':'Approved assistance points'?></h2></div>
<div class="rows">
<?php if(!$facilities): ?>
<div class="empty state-empty compact"><?=$icon('pin')?><h3><?=$bn?'তালিকাভুক্ত সহায়তা কেন্দ্র নেই':'No assistance points listed'?></h3><p><?=$bn?'অনুমোদিত আশ্রয়কেন্দ্র ও বিতরণ কেন্দ্র যাচাই হলে এখানে তালিকাভুক্ত হবে। তাৎক্ষণিক বিপদে 999 নম্বরে কল করুন।':'Approved shelters and distribution points will be listed here once verified. For immediate danger, call 999.'?></p><p class="empty-action"><a class="btn ghost sm" href="<?=url('/guidance')?>"><?=$bn?'জরুরি নির্দেশনা':'Emergency guidance'?></a></p></div>
<?php endif; ?>
<?php $j=0; foreach($facilities as $f): $j++; ?>
<article class="erow"><div class="no"><?=str_pad((string)$j,2,'0',STR_PAD_LEFT)?></div>
<div><h3><?=e($f['name'])?> <?=badge($f['status'])?></h3>
<div class="meta"><?=e($f['type'])?> · <?=e($f['area_name']??'')?><?=$f['capacity']?' · Capacity '.num($f['capacity']):''?> · Updated <?=fmt_dt($f['updated_at'])?></div></div>
</article>
<?php endforeach; ?>
</div>
<p class="mt"><a class="btn" href="<?=url('/feedback')?>"><?=$icon('message')?><span><?=$bn?'মতামত বা অভিযোগ':'Feedback or complaint'?></span></a></p>
<p class="hint"><?=$bn?'সহায়তা বিনামূল্যে। কেউ টাকা চাইলে মতামত পৃষ্ঠা দিয়ে রিপোর্ট করুন।':'Assistance is free. Report anyone demanding payment through the feedback page.'?></p>
</section>
</div>

<div class="emergency-band"><span class="n999">999</span>
<p><strong><?=$bn?'বিপদে আছেন? 999 নম্বরে কল করুন।':'In danger? Call 999.'?></strong> <span><?=$bn?'সরকারি সতর্কবার্তা মেনে চলুন। বন্যার পানি ও পড়ে থাকা বিদ্যুতের লাইন থেকে দূরে থাকুন।':'Follow official warnings. Keep away from floodwater and fallen power lines.'?></span></p>
<a class="btn ghost" href="<?=url('/guidance')?>"><span><?=$bn?'জরুরি নির্দেশনা':'Emergency guidance'?></span> <?=$icon('arrow')?></a></div>
