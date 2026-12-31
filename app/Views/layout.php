<?php
// বাংলা মন্তব্য: সব পেজের উপরের আর নিচের অংশ। কাজ বদলানো হয়নি, শুধু মন্তব্য যোগ করা হয়েছে।
declare(strict_types=1);
$u=$user??null; $path='/'.trim((string)($_GET['r']??''),'/'); if($path==='//')$path='/';
$langNow=$lang??'en'; $bn=$langNow==='bn';
$icon=fn(string $n): string => '<svg class="ic" aria-hidden="true"><use href="'.url('assets/brand/icons.svg').'#i-'.$n.'"/></svg>';
$publicNav=[['/',t('home')],['/command',t('command')],['/report',$bn?'রিপোর্ট':'Report'],['/track',$bn?'ট্র্যাক':'Track'],['/needs',$bn?'চাহিদা':'Needs'],['/guidance',$bn?'নির্দেশনা':'Guidance'],['/feedback',t('feedback')]];
$opsNav=[
  'Overview'=>[['/','home',t('home')],['/command','map',t('command')],['/notifications','bell',t('notifications')]],
  'Operations'=>[['/incidents','alert',t('incidents')],['/needs','scale',t('needs')],['/inventory','box',t('inventory')],['/allocations','route',t('allocations')],['/organizations','building',t('organizations')],['/tasks','list',$bn?'কাজ ও স্বেচ্ছাসেবী':'Tasks and volunteers']],
  'Public intake'=>[['/report','siren',$bn?'রিপোর্ট':'Report'],['/track','search',$bn?'ট্র্যাক':'Track'],['/feedback','message',t('feedback')],['/guidance','shield',$bn?'নির্দেশনা':'Guidance']],
  'Oversight'=>[['/reports','chart',t('reports')]],
];
if($u && in_array($u['role'],['admin','command','auditor'],true)) $opsNav['Oversight'][]=['/audit','scroll',$bn?'অডিট লগ':'Audit log'];
if($u && $u['role']==='admin') $opsNav['Oversight'][]=['/admin','shield',t('admin')];
$groupBn=['Overview'=>'সারসংক্ষেপ','Operations'=>'কার্যক্রম','Public intake'=>'সরকারি ইনটেক','Oversight'=>'তদারকি'];
?>
<!doctype html><html lang="<?=e($langNow)?>"><head><meta charset="utf-8"><meta name="description" content="SHONGJOG BD. Verified needs, stock, dispatch, verified delivery and remaining shortage across Bangladesh."><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="color-scheme" content="light">
<title><?=e($title??'SHONGJOG BD')?> · SHONGJOG BD</title>
<link rel="icon" href="<?=url('assets/brand/favicon.svg')?>"><link rel="manifest" href="<?=url('manifest.webmanifest')?>">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@350;400;500;600;700;800&family=IBM+Plex+Mono:wght@400;500;600;700&family=Hind+Siliguri:wght@400;500;600;700&family=Noto+Sans+Bengali:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<?php if($path==='/'): ?><link rel="preload" as="image" href="<?=url('assets/images/hero-responders-1280.webp')?>" imagesrcset="<?=url('assets/images/hero-responders-480.webp')?> 480w, <?=url('assets/images/hero-responders-900.webp')?> 900w, <?=url('assets/images/hero-responders-1280.webp')?> 1280w, <?=url('assets/images/hero-responders-1920.webp')?> 1920w" imagesizes="100vw" fetchpriority="high"><?php endif; ?>
<link rel="stylesheet" href="<?=url('assets/css/app.css')?>">
</head><body>



<span class="sp"></span>

</div></div>
<?php if($u): ?>
<div class="ops">
<aside class="sidebar" id="sidebar" aria-label="Operations">
  <a class="brand" href="<?=url('/')?>"><img src="<?=url('assets/brand/logo.svg')?>" alt=""><span><span class="bname">SHONGJOG <b>BD</b></span><small><?=$bn?'জাতীয় সংকট সমন্বয়':'National Crisis Coordination'?></small></span></a>
  <?php foreach($opsNav as $group=>$links): ?>
  <div class="side-group"><?=e($bn?($groupBn[$group]??$group):$group)?></div>
  <nav aria-label="<?=e($group)?>">
    <?php foreach($links as [$href,$ic,$label]): ?><a href="<?=url($href)?>" class="<?=$path===$href?'on':''?>"<?=$path===$href?' aria-current="page"':''?>><?=$icon($ic)?><?=e($label)?></a><?php endforeach; ?>
  </nav>
  <?php endforeach; ?>
  <div class="side-note"><strong>999<span>.</span></strong><?=$bn?'বিপদে আছেন? আগে 999 নম্বরে কল করুন।':'In danger? Call 999 first.'?></div>
</aside>
<div class="ops-main">
<header class="topbar">
  <button class="iconbtn" id="menuBtn" aria-label="Open operations menu" aria-expanded="false" aria-controls="sidebar"><?=$icon('menu')?></button>
  <div class="crumb"><strong><?=e($title??'SHONGJOG BD')?></strong></div>
  <div class="top-actions">
    <a class="lang" href="<?=url('/lang?l='.($bn?'en':'bn'))?>"><?=$bn?'English':'বাংলা'?></a>
    <span class="userchip"><?=e($u['name'])?> · <b><?=e($u['role'])?></b></span>
    <a class="btn ghost sm" href="<?=url('/')?>"><?=$bn?'সরকারি সাইট':'Public site'?></a>
    <form method="post" action="<?=url('/logout')?>"><input type="hidden" name="_csrf" value="<?=e(\Shongjog\Core\Session::csrf())?>"><button class="btn ghost sm"><?=t('logout')?></button></form>
  </div>
</header>
<main id="main" tabindex="-1"<?=$path==='/'?' class="home-main"':''?>>
<?php foreach(flashes() as $f): ?><div class="alert <?=e($f[0])?>" role="status"><span><?=e($f[1])?></span><button class="x" type="button" data-dismiss aria-label="Dismiss"><?=$icon('x')?></button></div><?php endforeach; ?>
<?=$content??''?>
</main>
<?php else: ?>
<?php if(!in_array($path,['/login','/register','/forgot','/reset'],true)): ?>
<header class="masthead"><div class="masthead-in">
  <div class="brandrow">
    <a class="brand" href="<?=url('/')?>"><img src="<?=url('assets/brand/logo.svg')?>" alt=""><span><span class="bname">SHONGJOG <b>BD</b></span></span></a>
    <span class="brand-actions"><a class="call999" href="tel:999" aria-label="Call 999 for immediate danger"><b>999</b></a>
    <button class="menu-toggle" id="menuBtn" type="button" aria-label="Open menu" aria-expanded="false" aria-controls="pubNav"><?=$icon('menu')?><span><?=$bn?'মেনু':'Menu'?></span></button></span>
  </div>
  <nav class="pubnav" id="pubNav" aria-label="Main">
    <?php foreach($publicNav as [$href,$label]): ?><a href="<?=url($href)?>" class="<?=$path===$href?'on':''?>"<?=$path===$href?' aria-current="page"':''?>><?=e($label)?></a><?php endforeach; ?>
    <a class="nav999" href="tel:999" aria-label="Call 999 for immediate danger"><b><?=$bn?'৯৯৯':'999'?></b><span><?=$bn?'জরুরি':'Emergency'?></span></a>
    <span class="nav-actions">
      <a class="lang" href="<?=url('/lang?l='.($bn?'en':'bn'))?>"><?=$bn?'English':'বাংলা'?></a>
      <a class="nav-signin" href="<?=url('/login')?>"><?=$bn?'সাইন ইন':'Sign in'?></a>
      <a class="btn primary sm" href="<?=url('/register')?>"><?=t('register')?></a>
    </span>
  </nav>
</div></header>
<?php endif; ?>
<main id="main" tabindex="-1"<?=$path==='/'?' class="home-main"':''?>>
<?php foreach(flashes() as $f): ?><div class="alert <?=e($f[0])?>" role="status"><span><?=e($f[1])?></span><button class="x" type="button" data-dismiss aria-label="Dismiss"><?=$icon('x')?></button></div><?php endforeach; ?>
<?=$content??''?>
</main>
<?php endif; ?>
<footer class="site"><div class="footer-in footer-slim">
  <span class="footer-note"><b>SHONGJOG BD.</b> <?=$bn?'শুধু সমন্বয়। বিপদে সবার আগে':'Coordination only. In danger call'?> <a class="footer999" href="tel:999"><b><?=$bn?'৯৯৯':'999'?></b></a> <?=$bn?'নম্বরে কল করুন।':'first.'?></span>
  <a class="footer-credits-link" href="<?=url('/credits')?>"><span><?=$bn?'কৃতিত্ব':t('credits')?></span> <?=$icon('arrow')?></a>
</div></footer>
<?php if($u): ?></div></div><?php endif; ?>
<div id="offlineBar" class="offline" hidden>Offline. Drafts stay on this device until sync succeeds. <span id="queueCount"></span></div>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js"></script>
<script>window.SHONGJOG={csrf:<?=json_encode(\Shongjog\Core\Session::csrf())?>,base:<?=json_encode(rtrim(dirname((string)($_SERVER['SCRIPT_NAME']??'/index.php')),'/'))?>,lang:<?=json_encode($langNow)?>};</script>
<?php if($bn): ?><script src="<?=url('assets/js/i18n-bn.js')?>"></script><?php endif; ?>
<script src="<?=url('assets/js/app.js')?>"></script>
</body></html>
