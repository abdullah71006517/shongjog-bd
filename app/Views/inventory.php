<?php
// বাংলা মন্তব্য: মজুদের তালিকার পেজ। কাজ বদলানো হয়নি, শুধু মন্তব্য যোগ করা হয়েছে।
declare(strict_types=1); $csrf=\Shongjog\Core\Session::csrf();
$icon=fn(string $n): string => '<svg class="ic" aria-hidden="true"><use href="'.url('assets/brand/icons.svg').'#i-'.$n.'"/></svg>';
?>
<div class="pagehead">
  <div>
    <div class="eyebrow">Supply side · Trusted stock only</div>
    <h1><?=t('inventory')?> &amp; offers</h1>
    <p class="lede">Only verified organizations publish trusted stock. Expired or damaged stock is excluded from matches. A pledge is not stock and does not reduce a shortage.</p>
  </div>
  <div class="head-figure"><div class="fig" style="color:var(--ink)"><?=num(count($lots))?></div><div class="fig-label">Stock lots<br>listed</div></div>
</div>
<div class="context-band" data-reveal><figure class="photo bare"><div class="ph"><img src="<?=url('assets/images/relief-sacks-900.webp')?>" srcset="<?=url('assets/images/relief-sacks-480.webp')?> 480w, <?=url('assets/images/relief-sacks-900.webp')?> 900w" sizes="(max-width:700px) 100vw, 300px" width="900" height="600" alt="Relief sacks stacked under cover at a collection point in Dhaka" loading="lazy" decoding="async"></div><figcaption><span>TSC, University of Dhaka</span><span class="credit"></span></figcaption></figure><div class="cb-body"><div class="eyebrow">Field context</div><h2>Stock you can point to</h2><p>Relief sacks stacked at a collection point in Dhaka. A lot enters the ledger only when a verified organization publishes it with quantity, location and expiry. A pledge is recorded separately and never counted as stock.</p><div class="cb-cap">Documentary archive photo. Not an operation record.</div></div></div>
<section aria-label="Stock lots">
  <div class="panel-head"><span class="idx">01</span><h2 style="font-size:22px">Available stock</h2></div>
  <?php if(!$lots): ?>
    <div class="empty state-empty"><?=$icon('box')?><h3>No stock lots published</h3><p>Verified organizations publish lots here. Until then, no suggestion can match stock to a gap.</p></div>
  <?php else: ?>
  <div class="tablewrap"><table>
    <thead><tr><th>Organization</th><th>Item</th><th class="num">Available</th><th class="num">Reserved</th><th>Warehouse</th><th>Expiry</th><th>Condition</th></tr></thead>
    <tbody>
    <?php foreach($lots as $l): ?>
    <tr>
      <td><strong><?=e($l['org_name'])?></strong> <?=badge($l['org_status']==='verified'?'verified':'pending')?></td>
      <td><?=e($l['item_name'])?></td>
      <td class="num"><strong><?=num($l['quantity_available'])?> <?=e($l['unit'])?></strong></td>
      <td class="num"><?=num($l['quantity_reserved'])?></td>
      <td><?=e($l['warehouse_name']??'Not set')?></td>
      <td class="num"><?=e($l['expiry_date']??'Not set')?><?=($l['expiry_date']&&$l['expiry_date']<date('Y-m-d'))?' '.badge('rejected'):''?></td>
      <td><?=badge($l['condition_status']==='good'?'verified':$l['condition_status'])?></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
<section class="mt" aria-label="Pledges and offers">
  <div class="panel-head"><span class="idx">02</span><h2 style="font-size:22px">Pledges / offers</h2><span class="sp"></span><span class="small mut">Not counted in any gap</span></div>
  <?php if(!$offers): ?>
    <div class="empty state-empty"><?=$icon('message')?><h3>No pledges recorded</h3><p>Offers are recorded for transparency. They change no shortage figure until they become verified stock and delivered aid.</p></div>
  <?php else: ?>
  <div class="tablewrap"><table>
    <thead><tr><th>Organization</th><th>Item</th><th class="num">Quantity</th><th>Status</th><th>Available until</th></tr></thead>
    <tbody>
    <?php foreach($offers as $o): ?>
    <tr><td><strong><?=e($o['org_name'])?></strong></td><td><?=e($o['item_name'])?></td><td class="num"><?=num($o['quantity'])?> <?=e($o['unit'])?></td><td><?=badge($o['status'])?></td><td class="num"><?=e($o['available_until']??'Not set')?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
<?php if($user && $user['org_id']): ?>
<details class="panel mt"><summary class="panel-head"><span class="idx">+</span><h2>Add stock lot</h2></summary>
    <form method="post" action="<?=url('/inventory')?>"><input type="hidden" name="_csrf" value="<?=e($csrf)?>">
    <div class="field"><label>Item</label><select name="item_id"><?php foreach($items as $it): ?><option value="<?=e($it['id'])?>"><?=e($it['name_en'])?> (<?=e($it['unit'])?>)</option><?php endforeach; ?></select></div>
    <div class="field"><label>Quantity available</label><input type="number" step="any" min="0.01" name="quantity" required></div>
    <div class="field"><label>Warehouse name</label><input name="warehouse" maxlength="190"></div>
    <div class="field"><label>Expiry date</label><input type="date" name="expiry_date"></div>
    <button class="btn primary">Publish stock</button></form>
</details>
<details class="panel mt"><summary class="panel-head"><span class="idx">+</span><h2>Record pledge or offer</h2></summary>
    <form method="post" action="<?=url('/offers')?>"><input type="hidden" name="_csrf" value="<?=e($csrf)?>">
    <div class="field"><label>Item</label><select name="item_id"><?php foreach($items as $it): ?><option value="<?=e($it['id'])?>"><?=e($it['name_en'])?></option><?php endforeach; ?></select></div>
    <div class="field"><label>Quantity pledged</label><input type="number" step="any" min="0.01" name="quantity" required></div>
    <div class="field"><label>Available until</label><input type="date" name="available_until"></div>
    <button class="btn">Record pledge</button>
    <p class="hint">This will not change any shortage figure.</p></form>
</details>
<?php else: ?>
<p class="hint mt">Stock and pledge entry needs your account linked to a verified organization. An administrator links accounts in Admin, under Users and roles.</p>
<?php endif; ?>
