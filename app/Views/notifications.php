<?php
// বাংলা মন্তব্য: নোটিফিকেশনের পেজ। কাজ বদলানো হয়নি, শুধু মন্তব্য যোগ করা হয়েছে।
declare(strict_types=1); $csrf=\Shongjog\Core\Session::csrf();
$icon=fn(string $n): string => '<svg class="ic" aria-hidden="true"><use href="'.url('assets/brand/icons.svg').'#i-'.$n.'"/></svg>';
$unread=0; foreach($rows as $r) if(!$r['is_read']) $unread++;
?>
<div class="pagehead">
  <div>
    <div class="eyebrow">For your role · Newest first</div>
    <h1><?=t('notifications')?></h1>
    <p class="lede">Assignments, approvals and verification outcomes addressed to you or your role.</p>
  </div>
  <div class="head-figure"><div class="fig" style="color:<?=$unread?'var(--red-ink)':'var(--ink)'?>"><?=num($unread)?></div><div class="fig-label">Unread<br>notifications</div></div>
</div>
<div class="ops-band"><span class="ob-k">Addressed to your role</span><span class="ob-t">Assignments and decisions that need your attention, newest first. Nothing here is published to the public map.</span><span class="ob-route">Assigned → Acted → <b>Confirmed</b></span></div>
<section aria-label="Notifications">
  <?php if(!$rows): ?>
    <div class="empty state-empty"><?=$icon('bell')?><h3>No notifications</h3><p>When work is assigned to you or a decision needs your attention, it will appear here.</p></div>
  <?php endif; ?>
  <?php foreach($rows as $r): ?>
  <article class="notif-row<?=$r['is_read']?'':' unread'?>">
    <div>
      <h3><?=e($r['title'])?> <?=$r['is_read']?'':badge('pending')?></h3>
      <p class="small" style="margin-top:5px"><?=e($r['body'])?></p>
      <div class="meta mono small mut"><?=fmt_dt($r['created_at'])?></div>
    </div>
    <div>
      <?php if(!$r['is_read']): ?><form method="post" action="<?=url('/notifications/read')?>"><input type="hidden" name="_csrf" value="<?=e($csrf)?>"><input type="hidden" name="id" value="<?=e($r['id'])?>"><button class="btn ghost sm">Mark read</button></form><?php endif; ?>
    </div>
  </article>
  <?php endforeach; ?>
</section>
