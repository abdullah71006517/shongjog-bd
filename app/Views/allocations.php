<?php
// বাংলা মন্তব্য: বরাদ্দের পেজ। কাজ বদলানো হয়নি, শুধু মন্তব্য যোগ করা হয়েছে।
declare(strict_types=1); $csrf=\Shongjog\Core\Session::csrf();
$icon=fn(string $n): string => '<svg class="ic" aria-hidden="true"><use href="'.url('assets/brand/icons.svg').'#i-'.$n.'"/></svg>';
$stages=['requested'=>'Requested','reserved'=>'Reserved','dispatched'=>'Dispatched','in_transit'=>'In transit','received_pending_verification'=>'Received','verified_delivered'=>'Verified'];
$stageIdx=array_flip(array_keys($stages));
$lifecycle=function(string $status) use ($stages,$stageIdx): string {
  if($status==='cancelled') return '<div class="small mut">Cancelled. Stock released.</div>';
  $now=$stageIdx[$status]??0; $html='<div class="lifecycle" role="img" aria-label="Stage: '.e($stages[$status]??$status).'">';
  $i=0; foreach($stages as $key=>$label){
    if($i>0) $html.='<div class="link'.($i<=$now?' done':'').'"></div>';
    $cls=$i<$now?'done':($i===$now?'now':'');
    $html.='<div class="node '.$cls.'"><i></i><span>'.$label.'</span></div>';
    $i++;
  }
  return $html.'</div>';
};
?>
<div class="pagehead">
  <div>
    <div class="eyebrow">Delivery ledger · Dispatch is not delivery</div>
    <h1><?=t('allocations')?></h1>
    <p class="lede">Every allocation travels one route, and only a verified receipt reduces the shortage.</p>
    <p class="chain-strip mt"><b>Requested</b><span class="arr">→</span><b>Approved / reserved</b><span class="arr">→</span><b>Dispatched</b><span class="arr">→</span><b>In transit</b><span class="arr">→</span><b>Received pending verification</b><span class="arr">→</span><b>Verified delivered</b></p>
  </div>
  <div class="head-figure"><div class="fig" style="color:var(--ink)"><?=num(count($rows))?></div><div class="fig-label">Allocations<br>in the ledger</div></div>
</div>
<section aria-label="Allocations">
  <?php if(!$rows): ?>
    <div class="empty state-empty"><?=$icon('route')?><h3>No allocations yet</h3><p>Allocations start as requests against an approved need and a verified stock lot. A human approves before anything is reserved or dispatched.</p></div>
  <?php else: ?>
  <div class="tablewrap"><table>
    <thead><tr><th># / Need</th><th>Organization</th><th class="num">Quantity</th><th>Status &amp; route</th><th>Dispatch</th><th>Receipts</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach($rows as $r): ?>
    <tr>
      <td><span class="kbd">#<?=e($r['id'])?></span> <strong><?=e($r['item_name'])?></strong><br><span class="small mut"><?=e($r['area_name'])?> · need #<?=e($r['need_id'])?></span></td>
      <td><?=e($r['org_name'])?></td>
      <td class="num"><strong><?=num($r['quantity'])?> <?=e($r['unit'])?></strong></td>
      <td><?=badge($r['status'])?><?=$lifecycle((string)$r['status'])?></td>
      <td class="small"><?=e($r['dispatch_ref']??'Not set')?><br><?=e($r['carrier']??'')?> ETA <?=e($r['eta']??'Not set')?><br>Dispatched <?=num($r['dispatched_qty'])?></td>
      <td class="small">Verified <strong><?=num($r['verified_qty'])?></strong><br>Pending <?=num($r['pending_qty'])?></td>
      <td>
        <?php if($user&&in_array($user['role'],['command','admin'],true)&&$r['status']==='requested'): ?><form method="post" action="<?=url('/allocations/approve')?>"><input type="hidden" name="_csrf" value="<?=e($csrf)?>"><input type="hidden" name="id" value="<?=e($r['id'])?>"><button class="btn primary sm">Approve &amp; reserve</button></form><?php endif; ?>
        <?php if($user&&$r['status']==='reserved'): ?><form method="post" action="<?=url('/allocations/dispatch')?>"><input type="hidden" name="_csrf" value="<?=e($csrf)?>"><input type="hidden" name="id" value="<?=e($r['id'])?>"><input name="carrier" placeholder="Carrier" aria-label="Carrier"><input type="date" name="eta" aria-label="ETA"><button class="btn primary sm">Dispatch</button></form><?php endif; ?>
        <?php if($user&&in_array($r['status'],['dispatched','in_transit','received_pending_verification'],true)): ?><form method="post" action="<?=url('/allocations/receive')?>"><input type="hidden" name="_csrf" value="<?=e($csrf)?>"><input type="hidden" name="id" value="<?=e($r['id'])?>"><input type="number" step="any" min="0.01" name="quantity" placeholder="Qty received" aria-label="Quantity received" required><input name="note" placeholder="Evidence note" aria-label="Evidence note"><button class="btn sm">Record receipt</button></form><?php endif; ?>
        <?php foreach($r['receipts'] as $rc): if($rc['status']==='received_pending_verification'&&$user&&in_array($user['role'],['command','responder','admin'],true)): ?><form method="post" action="<?=url('/allocations/verify-receipt')?>"><input type="hidden" name="_csrf" value="<?=e($csrf)?>"><input type="hidden" name="receipt_id" value="<?=e($rc['id'])?>"><button class="btn primary sm">Verify receipt <?=num($rc['received_qty'])?></button></form><?php endif; endforeach; ?>
        <?php if($user&&in_array($user['role'],['command','admin'],true)&&!in_array($r['status'],['verified_delivered','cancelled'],true)): ?><form method="post" action="<?=url('/allocations/cancel')?>" data-confirm="Cancel this allocation?"><input type="hidden" name="_csrf" value="<?=e($csrf)?>"><input type="hidden" name="id" value="<?=e($r['id'])?>"><button class="btn danger sm">Cancel</button></form><?php endif; ?>
      </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
<?php if($user&&in_array($user['role'],['command','ngo','warehouse','admin'],true)): ?>
<details class="panel mt"><summary class="panel-head"><span class="idx">+</span><h2>Request allocation</h2></summary>
  <form method="post" action="<?=url('/allocations/request')?>"><input type="hidden" name="_csrf" value="<?=e($csrf)?>"><div class="formgrid">
    <div class="field"><label>Approved need</label><select name="need_id"><?php foreach($needs as $n): ?><option value="<?=e($n['id'])?>">#<?=e($n['id'])?> <?=e($n['item_name'])?> · <?=e($n['area_name'])?> (<?=num($n['quantity'])?> <?=e($n['unit'])?>)</option><?php endforeach; ?></select></div>
    <div class="field"><label>Stock lot</label><select name="lot_id"><?php foreach($lots as $l): ?><option value="<?=e($l['id'])?>">#<?=e($l['id'])?> <?=e($l['item_name'])?> · <?=e($l['org_name'])?> (<?=num($l['quantity_available'])?> available)</option><?php endforeach; ?></select></div>
    <div class="field"><label>Quantity</label><input type="number" step="any" min="0.01" name="quantity" required></div>
    <div class="field"><label>ETA</label><input type="date" name="eta"></div>
  </div>
  <button class="btn primary">Create request</button>
  <p class="hint">Item must match the need. Approval reserves stock in one guarded step. It cannot exceed available stock.</p></form>
</details>
<?php endif; ?>
