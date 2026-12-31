<?php
// বাংলা মন্তব্য: রিপোর্টের পেজ। কাজ বদলানো হয়নি, শুধু মন্তব্য যোগ করা হয়েছে।
declare(strict_types=1);
$icon=fn(string $n): string => '<svg class="ic" aria-hidden="true"><use href="'.url('assets/brand/icons.svg').'#i-'.$n.'"/></svg>';
$totalGap=0; foreach($rows as $g) $totalGap+=(float)$g['gap'];
?>
<div class="pagehead">
  <div>
    <div class="eyebrow">Accountability · Verified and pending kept separate</div>
    <h1><?=t('reports')?></h1>
    <p class="lede">Verified values, pending values, estimates and unresolved gaps are kept separate. Never blended into one reassuring number.</p>
  </div>
  <div class="head-figure"><div class="fig"><?=num($totalGap)?></div><div class="fig-label">Unresolved gap<br>(mixed units. See rows)</div></div>
</div>
<div class="ops-band"><span class="ob-k">No blended numbers</span><span class="ob-t">Verified, pending, estimated and unresolved figures stay in separate columns. A reassuring total that hides the gap helps no one standing in floodwater.</span><span class="ob-route">Verified · Pending · <b>Gap</b></span></div>
<div class="statrow mb" data-reveal>
  <div class="cell"><div class="stat"><?=num($stats['active_events'])?></div><div class="stat-label">Active events</div></div>
  <div class="cell"><div class="stat"><?=num($stats['verified_incidents'])?></div><div class="stat-label">Verified incidents</div></div>
  <div class="cell"><div class="stat"><?=num($stats['approved_needs'])?></div><div class="stat-label">Approved needs</div></div>
  <div class="cell"><div class="stat"><?=num($stats['open_feedback'])?></div><div class="stat-label">Open complaints</div></div>
</div>
<section aria-label="Needs ledger report">
  <div class="panel-head"><span class="idx">01</span><h2 style="font-size:22px">Needs ledger</h2><span class="sp"></span>
  <a class="btn primary sm" href="<?=url('/reports/export.csv')?>"><?=$icon('download')?>Download needs ledger CSV</a></div>
  <?php if(!$rows): ?>
    <div class="empty state-empty"><?=$icon('chart')?><h3>No approved needs to report</h3><p>The ledger export will contain rows once needs are assessed and approved.</p></div>
  <?php else: ?>
  <div class="tablewrap"><table>
    <thead><tr><th>Area</th><th>Item &amp; shortage</th><th class="num">Approved</th><th class="num">Verified delivered</th><th class="num">Incoming</th><th class="num">Unresolved gap</th></tr></thead>
    <tbody>
    <?php foreach($rows as $g): $n=$g['need'];
      $ap=(float)$g['approved']; $w=fn(float $v): string => $ap>0 ? rtrim(rtrim(number_format(min(100,max(0,$v/$ap*100)),1,'.',''),'0'),'.') : '0'; ?>
    <tr>
      <td><strong><?=e($n['area_name'])?></strong></td>
      <td><?=e($n['item_name'])?>
        <div class="cellbar"><div class="segbar" role="img" aria-label="Approved <?=num($ap)?>, delivered <?=num($g['delivered'])?>, incoming <?=num($g['incoming'])?>, gap <?=num($g['gap'])?> <?=e($n['unit'])?>"><i class="seg-delivered" style="width:<?=$w((float)$g['delivered'])?>%"></i><i class="seg-incoming" style="width:<?=$w((float)$g['incoming'])?>%"></i><i class="seg-gap" style="width:<?=$w((float)$g['gap'])?>%"></i></div></div></td>
      <td class="num"><?=num($g['approved'])?></td>
      <td class="num"><?=num($g['delivered'])?></td>
      <td class="num"><?=num($g['incoming'])?></td>
      <td class="num"><strong style="color:var(--red-ink)"><?=num($g['gap'])?> <?=e($n['unit'])?></strong></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <div class="seg-legend"><span><i class="seg-delivered"></i>Verified delivered</span><span><i class="seg-incoming"></i>Qualifying incoming</span><span><i class="seg-gap"></i>Unresolved gap</span></div>
  <?php endif; ?>
</section>
