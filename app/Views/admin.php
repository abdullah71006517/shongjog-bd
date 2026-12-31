<?php
// বাংলা মন্তব্য: অ্যাডমিন পেজ। কাজ বদলানো হয়নি, শুধু মন্তব্য যোগ করা হয়েছে।
declare(strict_types=1); $csrf=\Shongjog\Core\Session::csrf();
$icon=fn(string $n): string => '<svg class="ic" aria-hidden="true"><use href="'.url('assets/brand/icons.svg').'#i-'.$n.'"/></svg>';
?>
<div class="pagehead">
  <div>
    <div class="eyebrow">Administration · Every change is audited</div>
    <h1><?=t('admin')?></h1>
    <p class="lede">Roles, crisis events, item taxonomy and your own MFA. Operational roles are granted here, after verification.</p>
  </div>
  <div class="head-figure"><div class="fig" style="color:var(--ink)"><?=num(count($users))?></div><div class="fig-label">User accounts<br>registered</div></div>
</div>
<div class="ops-band"><span class="ob-k">Granted, not assumed</span><span class="ob-t">Operational roles are assigned here after verification. Every change on this page lands in the audit log with your name on it.</span><span class="ob-route">Verify → Grant → <b>Audit</b></span></div>
<section aria-label="Users and roles">
  <div class="panel-head"><span class="idx">01</span><h2 style="font-size:22px">Users &amp; roles</h2></div>
  <?php if(!$users): ?>
    <div class="empty state-empty"><?=$icon('users')?><h3>No users yet</h3><p>Registered accounts will appear here for role assignment.</p></div>
  <?php else: ?>
  <div class="tablewrap"><table>
    <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Organization</th><th>MFA</th><th>Change role</th></tr></thead>
    <tbody>
    <?php foreach($users as $u): ?>
    <tr>
      <td><strong><?=e($u['name'])?></strong></td>
      <td class="small"><?=e($u['email'])?></td>
      <td><?=badge($u['role'])?></td>
      <td><?=e($u['org_name']??'Not set')?></td>
      <td><?=$u['mfa_enabled']?badge('verified'):'<span class="mut">Off</span>'?></td>
      <td><form method="post" action="<?=url('/admin/role')?>"><input type="hidden" name="_csrf" value="<?=e($csrf)?>"><input type="hidden" name="id" value="<?=e($u['id'])?>"><select name="role" aria-label="Role for <?=e($u['name'])?>"><?php foreach($roles as $r): ?><option <?=($u['role']===$r)?'selected':''?>><?=e($r)?></option><?php endforeach; ?></select><select name="org_id" aria-label="Organization for <?=e($u['name'])?>"><option value="">No organization</option><?php foreach($organizations as $org): ?><option value="<?=e($org['id'])?>" <?=((int)($u['org_id']??0)===(int)$org['id'])?'selected':''?>><?=e($org['name'])?></option><?php endforeach; ?></select><button class="btn sm">Save</button></form></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
<div class="grid g2 mt">
  <section class="panel" aria-label="Create crisis event">
    <div class="panel-head"><span class="idx">02</span><h2>Create crisis event</h2></div>
    <form method="post" action="<?=url('/events')?>"><input type="hidden" name="_csrf" value="<?=e($csrf)?>">
    <div class="field"><label>Title</label><input name="title" required maxlength="255"></div>
    <div class="field"><label>Hazard</label><select name="hazard"><?php foreach(['flood','cyclone','landslide','earthquake','fire','other'] as $h): ?><option><?=e($h)?></option><?php endforeach; ?></select></div>
    <?=area_picker($divisions,'area_id',false,'Union (optional)')?>
    <div class="field"><label>Status</label><select name="status"><option>draft</option><option>active</option><option>closed</option></select></div>
    <div class="field"><label>Source</label><input name="source" maxlength="255" placeholder="Authorizing source"></div>
    <div class="field"><label>Description</label><textarea name="description" rows="3"></textarea></div>
    <button class="btn primary">Create event</button>
    <p class="hint">Draft events stay off the public picture until activated.</p></form>
  </section>
  <section class="panel" aria-label="Item taxonomy">
    <div class="panel-head"><span class="idx">03</span><h2>Item taxonomy</h2></div>
    <?php if(!$items): ?>
      <div class="empty state-empty"><?=$icon('box')?><h3>No items defined</h3><p>Add the first relief item below so needs and stock can reference it.</p></div>
    <?php else: ?>
    <div class="tablewrap"><table>
      <thead><tr><th>Item</th><th>Sector</th><th>Unit</th></tr></thead>
      <tbody>
      <?php foreach($items as $it): ?><tr><td><strong><?=e($it['name_en'])?></strong> · <?=e($it['name_bn'])?></td><td><?=e($it['sector'])?></td><td class="num"><?=e($it['unit'])?></td></tr><?php endforeach; ?>
      </tbody>
    </table></div>
    <?php endif; ?>
    <h3 class="mt" style="font-size:16px">Add item</h3>
    <form method="post" action="<?=url('/admin/item')?>" class="mt"><input type="hidden" name="_csrf" value="<?=e($csrf)?>">
    <div class="formgrid">
      <div class="field"><label>Code</label><input name="code" required pattern="[a-z0-9_]+" placeholder="water_kit"></div>
      <div class="field"><label>Name (English)</label><input name="name_en" required></div>
      <div class="field"><label>Name (Bangla)</label><input name="name_bn"></div>
      <div class="field"><label>Sector</label><input name="sector" required></div>
      <div class="field"><label>Unit</label><input name="unit" required placeholder="kits"></div>
    </div>
    <button class="btn">Add item</button></form>
  </section>
</div>
<div class="grid g2 mt">
  <section class="panel" aria-label="Create role account">
    <div class="panel-head"><span class="idx">05</span><h2>Create role account</h2></div>
    <p class="mut">For operational roles such as command, responder and ngo. Choose the password yourself and share it through a safe channel. Link ngo, warehouse, supplier and hospital accounts to their verified organization so stock entry works.</p>
    <form method="post" action="<?=url('/admin/user')?>"><input type="hidden" name="_csrf" value="<?=e($csrf)?>">
    <div class="formgrid">
      <div class="field"><label>Full name</label><input name="name" required maxlength="190" autocomplete="off"></div>
      <div class="field"><label>Email</label><input type="email" name="email" required autocomplete="off"></div>
      <div class="field"><label>Password, 10 or more characters</label><input type="password" name="password" required minlength="10" autocomplete="new-password"></div>
      <div class="field"><label>Role</label><select name="role"><?php foreach($roles as $r): ?><option><?=$r?></option><?php endforeach; ?></select></div>
      <div class="field"><label>Organization</label><select name="org_id"><option value="">No organization</option><?php foreach($organizations as $org): ?><option value="<?=e($org['id'])?>"><?=e($org['name'])?></option><?php endforeach; ?></select></div>
      <div class="field"><label>Phone, optional</label><input name="phone" maxlength="40" autocomplete="off"></div>
    </div>
    <button class="btn">Create account</button></form>
  </section>
</div>
<section class="panel mt" aria-label="Your MFA">
  <div class="panel-head"><span class="idx">06</span><h2>Your MFA</h2></div>
  <p class="mut">Privileged roles should enable MFA. Add the secret to an authenticator app, then confirm a code.</p>
  <?php if(!empty($mfaSecret)): ?>
  <p>Secret: <span class="kbd"><?=e($mfaSecret)?></span></p>
  <form method="post" action="<?=url('/mfa/confirm')?>" style="max-width:360px"><input type="hidden" name="_csrf" value="<?=e($csrf)?>">
  <div class="field"><label>6 digit code</label><input name="code" required inputmode="numeric" autocomplete="one-time-code"></div>
  <button class="btn primary">Confirm &amp; enable MFA</button></form>
  <?php else: ?>
  <form method="post" action="<?=url('/mfa/setup')?>"><input type="hidden" name="_csrf" value="<?=e($csrf)?>"><button class="btn">Set up MFA</button></form>
  <?php endif; ?>
</section>
