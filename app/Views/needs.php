<?php
// বাংলা মন্তব্য: প্রয়োজনের তালিকার পেজ। কাজ বদলানো হয়নি, শুধু মন্তব্য যোগ করা হয়েছে।
declare(strict_types=1); $csrf=\Shongjog\Core\Session::csrf();
$icon=fn(string $n): string => '<svg class="ic" aria-hidden="true"><use href="'.url('assets/brand/icons.svg').'#i-'.$n.'"/></svg>';
$totalGap=0; foreach($rows as $g) $totalGap+=(float)$g['gap'];
?>
<div class="pagehead">
  <div>
    <div class="eyebrow">The ledger · Shortages in the open</div>
    <h1><?=t('needs')?></h1>
    <p class="lede">Remaining gap equals approved need minus verified delivered minus qualifying incoming. Pledges and reserved stock do not reduce the gap.</p>
  </div>
  <div class="head-figure"><div class="fig"><?=num($totalGap)?></div><div class="fig-label">Total remaining gap<br>(mixed units. See rows)</div></div>
</div>
<div class="cat-grid" data-reveal aria-label="Need categories"><article class="cat-card"><figure class="photo bare"><div class="ph"><img class="crop-food" src="<?=url('assets/images/food-distribution-900.webp')?>" srcset="<?=url('assets/images/food-distribution-480.webp')?> 480w, <?=url('assets/images/food-distribution-900.webp')?> 900w" sizes="(max-width:700px) 100vw, 25vw" width="900" height="600" alt="Relief food sacks being handed to a resident" loading="lazy" decoding="async"></div></figure><div class="cc-body"><div class="cc-k">Food security</div><h3>Food packs</h3><p>Dry food and cooked meals, counted by verified receipt. Not by sacks loaded.</p></div></article><article class="cat-card"><figure class="photo bare"><div class="ph"><img class="crop-water" src="<?=url('assets/images/tube-well-900.webp')?>" srcset="<?=url('assets/images/tube-well-480.webp')?> 480w, <?=url('assets/images/tube-well-900.webp')?> 900w" sizes="(max-width:700px) 100vw, 25vw" width="900" height="600" alt="Families collecting safe water at a tube well" loading="lazy" decoding="async"></div></figure><div class="cc-body"><div class="cc-k">WASH</div><h3>Drinking water</h3><p>Safe water points, purification and hygiene kits where sources are contaminated.</p></div></article><article class="cat-card"><figure class="photo bare"><div class="ph"><img class="crop-medical" src="<?=url('assets/images/medical-nurse-900.webp')?>" srcset="<?=url('assets/images/medical-nurse-480.webp')?> 480w, <?=url('assets/images/medical-nurse-900.webp')?> 900w" sizes="(max-width:700px) 100vw, 25vw" width="900" height="600" alt="A nurse preparing an IV drip in a clinic" loading="lazy" decoding="async"></div></figure><div class="cc-body"><div class="cc-k">Health</div><h3>Medical aid</h3><p>Mobile teams, essential medicine and referral support for flood related illness.</p></div></article><article class="cat-card"><figure class="photo bare"><div class="ph"><img class="crop-shelter" src="<?=url('assets/images/cyclone-shelter-900.webp')?>" srcset="<?=url('assets/images/cyclone-shelter-480.webp')?> 480w, <?=url('assets/images/cyclone-shelter-900.webp')?> 900w" sizes="(max-width:700px) 100vw, 25vw" width="900" height="600" alt="A raised cyclone shelter building in Bangladesh" loading="lazy" decoding="async"></div></figure><div class="cc-body"><div class="cc-k">Shelter</div><h3>Shelter</h3><p>Raised shelters and dry sleeping space, with capacity stated before people move.</p></div></article></div>
<section aria-label="Needs ledger">
  <?php if(!$rows): ?>
    <div class="empty state-empty compact"><?=$icon('scale')?><h3>No needs recorded</h3><p>Assessed needs appear here once recorded, and count as approved demand only after command approval.</p><p class="empty-action"><a class="btn primary sm" href="<?=url('/report')?>">Report an incident</a> <a class="btn ghost sm" href="<?=url('/command')?>">Open command center</a></p></div>
  <?php else: ?>
  <div class="tablewrap"><table>
    <thead><tr><th>Area / Event</th><th>Item &amp; shortage</th><th class="num">Approved</th><th class="num">Delivered</th><th class="num">Incoming</th><th class="num">Pledged*</th><th class="num">Gap</th><th>Status</th><th>Action</th></tr></thead>
    <tbody>
    <?php foreach($rows as $g): $n=$g['need'];
      $ap=(float)$g['approved']; $w=fn(float $v): string => $ap>0 ? rtrim(rtrim(number_format(min(100,max(0,$v/$ap*100)),1,'.',''),'0'),'.') : '0'; ?>
    <tr>
      <td><strong><?=e($n['area_name'])?></strong><br><span class="small mut"><?=e($n['event_title'])?></span></td>
      <td><?=e($n['item_name'])?><br><span class="small mut"><?=e($n['sector'])?> · <?=badge($n['priority'])?></span>
        <div class="cellbar"><div class="segbar" role="img" aria-label="Approved <?=num($ap)?>, delivered <?=num($g['delivered'])?>, incoming <?=num($g['incoming'])?>, gap <?=num($g['gap'])?> <?=e($n['unit'])?>"><i class="seg-delivered" style="width:<?=$w((float)$g['delivered'])?>%"></i><i class="seg-incoming" style="width:<?=$w((float)$g['incoming'])?>%"></i><i class="seg-gap" style="width:<?=$w((float)$g['gap'])?>%"></i></div></div></td>
      <td class="num"><?=num($g['approved'])?></td>
      <td class="num"><?=num($g['delivered'])?></td>
      <td class="num"><?=num($g['incoming'])?></td>
      <td class="num mut"><?=num($g['pledged_not_counted'])?></td>
      <td class="num"><strong style="color:var(--red-ink)"><?=num($g['gap'])?> <?=e($n['unit'])?></strong></td>
      <td><?=badge($n['status'])?><br><span class="small mut">v<?=e($n['version'])?> · by <?=e($n['deadline']??'Not set')?></span></td>
      <td><?php if($user && in_array($user['role'],['command','admin'],true) && $n['status']!=='approved'): ?><form method="post" action="<?=url('/needs/approve')?>"><input type="hidden" name="_csrf" value="<?=e($csrf)?>"><input type="hidden" name="id" value="<?=e($n['id'])?>"><button class="btn primary sm">Approve</button></form><?php endif; ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <div class="seg-legend"><span><i class="seg-delivered"></i>Verified delivered</span><span><i class="seg-incoming"></i>Qualifying incoming</span><span><i class="seg-gap"></i>Remaining gap</span></div>
  <p class="hint">* Pledged quantity for the item, shown for transparency, never counted in the gap.</p>
  <?php endif; ?>
</section>
<?php if($user && in_array($user['role'],['command','responder','focal','admin'],true)): ?>
<details class="panel mt"><summary class="panel-head"><span class="idx">+</span><h2>Record needs assessment</h2></summary>
  <form method="post" action="<?=url('/needs')?>"><input type="hidden" name="_csrf" value="<?=e($csrf)?>"><div class="formgrid">
    <div class="field"><label>Event</label><select name="event_id" required><?php foreach($events as $ev): ?><option value="<?=e($ev['id'])?>"><?=e($ev['title'])?></option><?php endforeach; ?></select></div>
    <?=area_picker($divisions,'area_id',true)?>
    <div class="field"><label>Item</label><select name="item_id" required><?php foreach($items as $it): ?><option value="<?=e($it['id'])?>"><?=e($it['name_en'])?> (<?=e($it['unit'])?>)</option><?php endforeach; ?></select></div>
    <div class="field"><label>Quantity</label><input type="number" step="any" min="0.01" name="quantity" required></div>
    <div class="field"><label>Priority</label><select name="priority"><option value="critical">Critical</option><option value="high" selected>High</option><option value="medium">Medium</option><option value="low">Low</option></select></div>
    <div class="field"><label>Required by</label><input type="date" name="deadline" aria-describedby="deadline-hint"><p class="field-hint" id="deadline-hint">Date format dd/mm/yyyy.</p></div>
    <div class="field"><label>Affected households</label><input type="number" min="0" name="affected_households"></div>
    <div class="field"><label>Affected population</label><input type="number" min="0" name="affected_population"></div>
  </div>
  <div class="field"><label>Evidence note</label><textarea name="evidence_note" rows="3"></textarea></div>
  <button class="btn primary">Submit assessment</button>
  <p class="hint">Command approval is required before it counts as approved demand.</p></form>
</details>
<?php endif; ?>
