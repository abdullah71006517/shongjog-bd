<?php
// বাংলা মন্তব্য: জেলা পোস্টারের পেজ। কাজ বদলানো হয়নি, শুধু মন্তব্য যোগ করা হয়েছে।
declare(strict_types=1);
/* District poster map. Expects $poster from Queries::posterData and
   $posterCompact bool. Status colours come from approved needs only.
   Districts with no approved need stay neutral sand. */
$bnPoster=($lang??'en')==='bn';
$with=(int)($poster['withRecords']??0); $total=(int)($poster['total']??64);
$pctPoster=$total>0?(int)round($with/$total*100):0;
$bnNum=fn($v): string => $bnPoster?strtr((string)$v,['0'=>'০','1'=>'১','2'=>'২','3'=>'৩','4'=>'৪','5'=>'৫','6'=>'৬','7'=>'৭','8'=>'৮','9'=>'৯']):(string)$v;
$statusText=['none'=>'No records yet','covered'=>'Covered, no remaining gap','high'=>'High gap','critical'=>'Critical gap'];
$labels=[['Dhaka',292.9,364.1],['Chattogram',502.2,538.7],['Khulna',198.7,529.0],['Rajshahi',105.0,283.3],['Sylhet',509.2,233.1],['Barishal',308.6,495.0],['Rangpur',172.6,144.2],['Mymensingh',323.7,249.5],["Cox's Bazar",522.8,643.6]];
?>
<div class="map-poster<?=!empty($posterCompact)?' compact':''?>">
<div class="poster-head"><div><p class="poster-kicker">SHONGJOG BD</p><h3><?=$bnPoster?'বাংলাদেশের কভারেজ':'Bangladesh coverage'?></h3>
<p class="poster-sub"><?=$bnPoster?$bnNum($total).'টি জেলার মধ্যে '.$bnNum($with).'টিতে রেকর্ড আছে':$with.' of '.$total.' districts with records'?></p></div>
<div class="poster-badge"><b><?=$bnNum($total)?></b><span><?=$bnPoster?'জেলা':'Districts'?></span></div></div>
<svg class="bd-map" viewBox="0 0 620 780" role="img" aria-label="Map of the 64 districts of Bangladesh. <?=$with?> districts have approved need records.">
<defs><filter id="mapShadow<?=!empty($posterCompact)?'Home':'Command'?>" x="-5%" y="-5%" width="110%" height="110%"><feDropShadow dx="0" dy="7" stdDeviation="7" flood-color="#12211c" flood-opacity="0.18"/></filter></defs>
<g filter="url(#mapShadow<?=!empty($posterCompact)?'Home':'Command'?>)">
<?php foreach($poster['shapes'] as $shape): $st=$shape['status']; ?>
<path class="district<?=$st!=='none'?' st-'.$st:''?>" data-division="<?=e($shape['division'])?>" data-district="<?=e($shape['name'])?>" d="<?=e($shape['d'])?>"><title><?=e($shape['name'])?> district. <?=$st==='none'?'No records yet.':e($statusText[$st]).'. Approved '.num($shape['approved']).', verified delivered '.num($shape['delivered']).', qualifying incoming '.num($shape['incoming']).', remaining gap '.num($shape['gap']).'.'?></title></path>
<?php endforeach; ?>
</g>
<?php foreach($labels as [$lname,$lx,$ly]): ?><g class="map-label"><circle fill="#b4232a" stroke="#ffffff" stroke-width="1.4" cx="<?=$lx?>" cy="<?=$ly?>" r="3.4"/><text fill="#12211c" font-family="Inter,system-ui,sans-serif" font-size="17" font-weight="800" text-anchor="middle" x="<?=$lx?>" y="<?=$ly-10?>"><?=e($lname)?></text></g><?php endforeach; ?>
</svg>
<div class="poster-progress" role="img" aria-label="Coverage <?=$pctPoster?> percent"><i style="width:<?=$pctPoster?>%"></i></div>
<div class="poster-progress-line"><span><?=$bnPoster?'বাংলাদেশের '.$bnNum($pctPoster).' শতাংশে রেকর্ড আছে':$pctPoster.'% of Bangladesh has records'?></span><span><?=$bnPoster?$bnNum($total-$with).'টি জেলা বাকি':($total-$with).' districts to go'?></span></div>
<?php if(empty($posterCompact)): ?>
<div class="division-chips" aria-label="Districts with records by division">
<?php foreach($poster['divisions'] as $dv): ?><div class="division-chip"><span><?=e($dv['name'])?></span><span><?=$dv['records']?> / <?=$dv['total']?></span></div><?php endforeach; ?>
</div>
<?php endif; ?>
<div class="map-legend" aria-label="District status legend">
<span class="li"><i class="sw-none"></i><span><?=$bnPoster?'রেকর্ড নেই':'No records'?></span></span>
<span class="li"><i class="sw-covered"></i><span><?=$bnPoster?'ঘাটতি নেই':'Covered'?></span></span>
<span class="li"><i class="sw-high"></i><span><?=$bnPoster?'বড় ঘাটতি':'High gap'?></span></span>
<span class="li"><i class="sw-critical"></i><span><?=$bnPoster?'গুরুতর ঘাটতি':'Critical gap'?></span></span>
</div>
<p class="poster-source"><?=$bnPoster?'জেলার সীমানা nuhil এর bangladesh geocode ডেটাসেট থেকে, UN OCHA COD AB সীমানার ভিত্তিতে।':'District boundaries from the bangladesh geocode dataset by nuhil, based on UN OCHA COD AB boundaries.'?></p>
</div>
