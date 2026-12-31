<?php
// বাংলা মন্তব্য: কমান্ড সেন্টার পেজ। কাজ বদলানো হয়নি, শুধু মন্তব্য যোগ করা হয়েছে।
declare(strict_types=1);
$icon=fn(string $n): string => '<svg class="ic" aria-hidden="true"><use href="'.url('assets/brand/icons.svg').'#i-'.$n.'"/></svg>';
$seg=function(float $approved,float $delivered,float $incoming,float $gap): string {
  if($approved<=0) return '';
  $w=fn(float $v): string => rtrim(rtrim(number_format(min(100,max(0,$v/$approved*100)),1,'.',''),'0'),'.');
  return '<div class="segbar" role="img" aria-label="Approved '.num($approved).', delivered '.num($delivered).', incoming '.num($incoming).', gap '.num($gap).'">'
    .'<i class="seg-delivered" style="width:'.$w($delivered).'%"></i><i class="seg-incoming" style="width:'.$w($incoming).'%"></i><i class="seg-gap" style="width:'.$w($gap).'%"></i></div>';
};
?>
<div class="pagehead">
  <div>
    <div class="eyebrow"><?=num($geography['divisions'])?> divisions · <?=num($geography['districts'])?> districts · <?=num($geography['upazilas'])?> upazilas · <?=num($geography['unions'])?> unions</div>
    <h1><?=t('command')?></h1>
    <p class="lede">Approved need, verified delivery, qualifying incoming and remaining gap. Public locations are rounded.</p>
  </div>
  <div class="head-figure"><div class="fig"><?=num($totalGap)?></div><div class="fig-label">Total remaining gap<br>(mixed units. See ledger)</div></div>
</div>

<div class="statrow mb" data-reveal>
  <div class="cell"><div class="stat"><?=num($stats['active_events'])?></div><div class="stat-label">Active events</div></div>
  <div class="cell"><div class="stat"><?=num($stats['approved_needs'])?></div><div class="stat-label">Approved needs</div></div>
  <div class="cell"><div class="stat"><?=num($stats['in_transit'])?></div><div class="stat-label">Dispatches in transit</div></div>
  <div class="cell"><div class="stat"><?=num($stats['open_feedback'])?></div><div class="stat-label">Open feedback cases</div></div>
</div>

<form class="filters command-filters" method="get" action="<?=url('/command')?>">
  <div><label for="f-event">Event</label><select id="f-event" name="event"><option value="">All events</option><?php foreach($events as $ev): ?><option value="<?=e($ev['id'])?>" <?=($filterEvent==(string)$ev['id'])?'selected':''?>><?=e($ev['title'])?></option><?php endforeach; ?></select></div>
  <div><label for="f-sector">Sector</label><select id="f-sector" name="sector"><option value="">All sectors</option><?php foreach(['Food Security'=>'Food security','WASH'=>'WASH','Health'=>'Health','Shelter'=>'Shelter','Logistics'=>'Logistics','Protection'=>'Protection'] as $sv=>$sl): ?><option value="<?=e($sv)?>" <?=($filterSector===$sv)?'selected':''?>><?=e($sl)?></option><?php endforeach; ?></select></div>
  <button class="btn primary filter-submit"><?=$icon('search')?><?=t('search')?></button>
</form>

<?php $bnCmd=($lang??'en')==='bn'; $withRecords=(int)$poster['withRecords']; ?>
<div class="command-map-grid">
<?php $posterCompact=false; require __DIR__.'/poster.php'; ?>
<div class="coverage-panel">
<p class="eyebrow"><?=$bnCmd?'জেলা অনুযায়ী কভারেজ':'Coverage by district'?></p>
<h2><?=$withRecords===0?($bnCmd?'প্রতিটি জেলা এখনো নিরপেক্ষ':'Every district is still neutral'):($bnCmd?'জেলার রঙ ঘাটতি দেখায়':'District colour shows the gap')?></h2>
<p><?=$withRecords===0?($bnCmd?'কার্যকর রেকর্ড খালি, তাই ৬৪টি জেলার সবকটিই বালির রঙে আছে। অনুমোদিত চাহিদা এলে জেলার রঙ অর্থ বহন করবে। সবুজ মানে ঘাটতি নেই। হলুদ মানে বড় ঘাটতি। লাল মানে গুরুতর ঘাটতি।':'Operational records are empty, so all 64 districts stay in neutral sand. Once an approved need exists, district colour carries meaning. Green means covered. Amber means high gap. Red means critical gap.'):($bnCmd?'সবুজ মানে ঘাটতি নেই। হলুদ মানে বড় ঘাটতি। লাল মানে গুরুতর ঘাটতি। বালির রঙ মানে অনুমোদিত চাহিদা নেই।':'Green means covered. Amber means high gap. Red means critical gap. Neutral sand means no approved need.')?></p>
<p><?=$bnCmd?'নিচের কার্যকর মানচিত্রে ইউনিয়নের বিন্দু থাকে। এই পোস্টার মানচিত্র জেলা ধরে পুরো দেশের অবস্থা এক নজরে দেখায়।':'The operational map below keeps the union points. This poster map shows the whole country by district at one glance.'?></p>
<div class="division-chips" aria-label="Districts with records by division">
<?php foreach($poster['divisions'] as $dv): ?><div class="division-chip"><span><?=e($dv['name'])?></span><span><?=$dv['records']?> / <?=$dv['total']?></span></div><?php endforeach; ?>
</div>
</div>
</div>

<section class="map-shell" aria-label="Crisis command map">
  <div class="map-head">
    <h2>Crisis command map</h2>
    <span class="small mut">Union points from BBS geocodes. Not official boundaries.</span>
    <span class="sp"></span>
    <span class="mono small mut">BANGLADESH</span>
  </div>
  <div id="map" role="application" aria-label="Crisis map. Area figures are also listed in text below the map."></div>
  <div class="map-bar">
    <div class="legend" aria-label="Map legend">
      <span class="li"><i class="dot dot-red"></i>Critical gap</span>
      <span class="li"><i class="dot dot-amber"></i>High gap / pending</span>
      <span class="li"><i class="dot dot-blue"></i>In transit</span>
      <span class="li"><i class="dot dot-green"></i>Verified delivery / no gap</span>
      <span class="li"><i class="dot dot-grey"></i>Stale / unknown</span>
    </div>
    <div class="layer-toggles" role="group" aria-label="Map layers">
      <label><input type="checkbox" data-layer="areas" checked> Areas</label>
      <label><input type="checkbox" data-layer="incidents" checked> Incidents</label>
      <label><input type="checkbox" data-layer="facilities" checked> Facilities</label>
    </div>
  </div>
<div class="map-fallback" id="mapFallback" hidden>
<h3>Map tiles unavailable. Area list</h3>
<p class="mut"><?=$areas?'Approved areas are listed in the area summaries below.':'Approved need is zero in every division. Areas appear here once a real assessment is approved.'?></p>
<div class="rows" id="fallbackRows"><?php foreach($areas as $a): ?><div class="erow"><div class="no">·</div><div><h3><?=e($a['name'])?></h3><div class="meta"><?=e($a['path'])?> · Gap <?=num($a['gap'])?></div></div></div><?php endforeach; ?></div>
</div>
</section>
<p class="hint">Aggregated areas only. Household locations are never published.<?=$areas?'':' No incident, facility or approved need is recorded yet, so every union point is grey.'?></p>

<div class="context-band mt"><figure class="photo bare"><div class="ph"><img src="<?=url('assets/images/river-boat-900.webp')?>" srcset="<?=url('assets/images/river-boat-480.webp')?> 480w, <?=url('assets/images/river-boat-900.webp')?> 900w" sizes="(max-width:700px) 100vw, 300px" width="900" height="600" alt="A crowded boat crossing the flooded Teesta river" loading="lazy" decoding="async"></div><figcaption><span>Teesta river, flood season</span><span class="credit">Photo: Kayser Ahmad, CC BY SA 3.0</span></figcaption></figure><div class="cb-body"><div class="eyebrow">Field context</div><h2>River access decides the last mile</h2><p>When roads go under, boats become the supply line. Area summaries below carry the figures; this is the terrain those figures have to cross. Aggregated areas only. Household locations are never published.</p><div class="cb-cap">Documentary archive photo. Not an operation record.</div></div></div>
<?=str_replace('class="picker"','class="picker mb"',area_picker($divisions,'area_id',false,'Union',true))?>
<div class="split command-split">

  <section aria-label="Priority needs">
    <div class="panel-head"><span class="idx">01</span><h2 style="font-size:22px">Priority needs</h2><span class="sp"></span><a class="btn ghost sm" href="<?=url('/needs')?>">Full ledger <?=$icon('arrow')?></a></div>
    <?php if(!$priority): ?>
      <div class="empty state-empty compact"><?=$icon('scale')?><h3>No priority needs match</h3><p>Nothing approved is outstanding under the current filter. Clear the sector filter or check the needs ledger.</p><p class="empty-action"><a class="btn ghost sm" href="<?=url('/command')?>">Clear filters</a></p></div>
    <?php else: ?>
    <div class="tablewrap"><table>
      <thead><tr><th>Area</th><th>Item</th><th class="num">Approved</th><th class="num">Delivered</th><th class="num">Incoming</th><th class="num">Gap</th><th>Priority</th></tr></thead>
      <tbody>
      <?php foreach($priority as $g): $n=$g['need']; ?>
      <tr>
        <td><strong><?=e($n['area_name'])?></strong></td>
        <td><?=e($n['item_name'])?><div class="cellbar"><?=$seg((float)$g['approved'],(float)$g['delivered'],(float)$g['incoming'],(float)$g['gap'])?></div></td>
        <td class="num"><?=num($g['approved'])?></td>
        <td class="num"><?=num($g['delivered'])?></td>
        <td class="num"><?=num($g['incoming'])?></td>
        <td class="num"><strong style="color:var(--red-ink)"><?=num($g['gap'])?> <?=e($n['unit'])?></strong></td>
        <td><?=badge($n['priority'])?></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <div class="seg-legend"><span><i class="seg-delivered"></i>Verified delivered</span><span><i class="seg-incoming"></i>Qualifying incoming</span><span><i class="seg-gap"></i>Remaining gap</span></div>
    <?php endif; ?>
  </section>

  <aside aria-label="Area summaries">
    <div class="panel-head"><span class="idx">02</span><h2 style="font-size:22px">Area summaries</h2></div>
    <?php if(!$areas): ?>
      <div class="empty state-empty compact"><?=$icon('pin')?><h3>No approved needs yet</h3><p>Areas appear here once a needs assessment is approved by command.</p><p class="empty-action"><a class="btn ghost sm" href="<?=url('/needs')?>">Open needs ledger</a></p></div>
    <?php endif; ?>
    <?php foreach($areas as $a): ?>
    <article class="area-row" id="area-<?=e($a['id'])?>">
      <div class="a-top"><h3><?=e($a['name'])?></h3><div class="meta"><?=e($a['path'])?><?php if($a['bbs_code']): ?> · <?=e($a['bbs_code'])?><?php endif; ?></div><?=badge($a['priority'])?><?=$a['stale']?badge('stale'):''?></div>
      <div class="a-figs">
        <span>Approved <b><?=num($a['approved'])?></b></span>
        <span>Delivered <b><?=num($a['delivered'])?></b></span>
        <span>Incoming <b><?=num($a['incoming'])?></b></span>
        <span class="gapfig">Gap <b><?=num($a['gap'])?></b></span>
      </div>
      <?=$seg((float)$a['approved'],(float)$a['delivered'],(float)$a['incoming'],(float)$a['gap'])?>
      <div class="meta"><?=e($a['event'])?> · Updated <?=e($a['updated'])?><?=$a['stale']?' · Stale. Treat with caution':''?></div>
      <?php if($a['top']): ?><div class="small mut"><?=e(implode(' · ',$a['top']))?></div><?php endif; ?>
    </article>
    <?php endforeach; ?>
  </aside>
</div>

<section class="mt" aria-label="Explainable suggestions">
  <div class="panel-head"><span class="idx">03</span><h2 style="font-size:22px">Explainable suggestions</h2><span class="sp"></span><span class="small mut">A person approves before anything moves.</span></div>
  <?php if(!$recs): ?>
    <div class="empty state-empty compact"><?=$icon('route')?><h3>No compatible stock match right now</h3><p>Suggestions appear when verified stock can cover part of an approved gap. Pledges never generate a suggestion.</p><p class="empty-action"><a class="btn ghost sm" href="<?=url('/needs')?>">Review approved needs</a></p></div>
  <?php endif; ?>
  <?php foreach($recs as $r): ?>
  <article class="rec-row">
    <div>
      <h3>Consider <?=num($r['suggested_qty'])?> <?=e($r['unit'])?> of <?=e($r['item'])?> for <?=e($r['area'])?></h3>
      <p class="why"><?=e($r['why'])?></p>
      <div class="meta">Source: <?=e($r['org'])?> · <?=e($r['warehouse'])?> · Data updated <?=fmt_dt($r['freshness'])?> · Score <?=e($r['score'])?></div>
    </div>
    <div>
      <?php if($user && in_array($user['role'],['command','admin'],true)): ?>
      <form method="post" action="<?=url('/allocations/request')?>"><input type="hidden" name="_csrf" value="<?=e(\Shongjog\Core\Session::csrf())?>"><input type="hidden" name="need_id" value="<?=e($r['need_id'])?>"><input type="hidden" name="lot_id" value="<?=e($r['lot_id'])?>"><input type="hidden" name="quantity" value="<?=e($r['suggested_qty'])?>"><button class="btn primary sm">Create allocation request</button></form>
      <?php else: ?><p class="small mut">Log in as command user to act on this suggestion.</p><?php endif; ?>
    </div>
  </article>
  <?php endforeach; ?>
</section>
<script>window.MAP_DATA=<?=json_encode($mapData,JSON_UNESCAPED_UNICODE)?>;</script>
