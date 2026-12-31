<?php
// বাংলা মন্তব্য: লগইন আর রেজিস্টার পেজ। কাজ বদলানো হয়নি, শুধু মন্তব্য যোগ করা হয়েছে।
declare(strict_types=1); $mode=$mode??'login';
$icon=fn(string $n): string => '<svg class="ic" aria-hidden="true"><use href="'.url('assets/brand/icons.svg').'#i-'.$n.'"/></svg>';
$heads=[
 'login'=>['Operations sign in','Welcome back.','Verify incidents, approve allocations, confirm deliveries.'],
 'register'=>['Public registration','Join as a reporter.','New accounts start as public reporters. Operational roles are granted by an administrator after verification.'],
 'forgot'=>['Password reset','Locked out?','We will email a reset link where mail is configured. It works for one hour.'],
];
[$eyebrow,$h1,$sub]=$heads[$mode]??$heads['login'];
?>
<div class="auth-split">
  <aside class="auth-art" aria-hidden="true">
    <?php $art=['login'=>['shelter-raft','480,900,1600,1920','Documentary archive photo. Moving to shelter, Sylhet. Photo: Nayeemibnmatiur, CC BY SA 4.0.'],'register'=>['volunteers-collection','480,900,1920','Documentary archive photo. Volunteers sorting relief, Dhaka. Photo: Wasiul Bahar, CC BY SA 4.0.'],'forgot'=>['boat-ghat','480,900','Documentary archive photo. Boat at a village ghat. Photo: Khokarahman, CC BY SA 4.0.']][$mode]??['shelter-raft','480,900,1600,1920','Documentary archive photo. Moving to shelter, Sylhet. Photo: Nayeemibnmatiur, CC BY SA 4.0.']; $artSrcset=implode(', ',array_map(fn($w)=>url('assets/images/'.$art[0].'-'.$w.'.webp').' '.$w.'w',explode(',',$art[1]))); ?>
    <img class="auth-photo" src="<?=url('assets/images/'.$art[0].'-900.webp')?>" srcset="<?=$artSrcset?>" sizes="(max-width:900px) 100vw, 50vw" alt="" fetchpriority="high" decoding="async">
    <div class="a-eyebrow a-panel">SHONGJOG BD</div>
    <h2 class="a-panel">One crisis.<br>One shared picture.<br><span class="a-accent">Coordinated aid.</span></h2>
    <p class="a-lede a-panel">Verified need, available stock, approved allocation, dispatch, verified delivery. And the shortage that remains, stated plainly.</p>
    <svg class="contours" viewBox="0 0 800 420" fill="none" aria-hidden="true">
      <g stroke="#27473c" stroke-width="1.2">
        <path d="M-40 380 C160 320 260 392 440 330 S700 240 860 280"/>
        <path d="M-40 340 C170 282 280 352 460 292 S710 204 860 242"/>
        <path d="M-40 300 C180 244 300 312 480 254 S720 168 860 204"/>
        <path d="M-40 260 C190 206 320 272 500 216 S730 132 860 166"/>
        <path d="M-40 220 C200 168 340 232 520 178 S740 96 860 128"/>
      </g>
      <path d="M70 352 C230 300 330 330 470 262 C580 208 660 196 742 150" stroke="#e8e2d2" stroke-width="2.4" stroke-dasharray="2 8" stroke-linecap="round"/>
      <circle cx="70" cy="352" r="8" fill="#0c1f1a" stroke="#e8e2d2" stroke-width="2.5"/>
      <circle cx="330" cy="314" r="8" fill="#2e8f6e"/>
      <circle cx="560" cy="222" r="8" fill="#7d9ccb"/>
      <circle cx="742" cy="150" r="12" fill="#c1272d"/><circle cx="742" cy="150" r="4" fill="#fff"/>
      <g font-family="IBM Plex Mono,monospace" font-size="12" letter-spacing="2" fill="#a7b8ac">
        <text x="70" y="386" text-anchor="middle">NEED</text>
        <text x="330" y="348" text-anchor="middle">STOCK</text>
        <text x="560" y="256" text-anchor="middle">DISPATCH</text>
        <text x="742" y="122" text-anchor="middle" fill="#ff8f8f">GAP</text>
      </g>
    </svg>
    <div class="a-ledger">
      <div><div class="v">8</div><div class="k">Divisions</div></div>
      <div><div class="v">64</div><div class="k">Districts</div></div>
      <div><div class="v red">4,540</div><div class="k">Unions</div></div>
    </div>
    <div class="a-credit a-panel"><?=e($art[2])?></div>
  </aside>
  <section class="auth-form">
    <div class="eyebrow"><?=e($eyebrow)?></div>
    <h1><?=e($h1)?></h1>
    <p class="sub"><?=e($sub)?></p>
    <?php if($mode==='login'): ?>
    <form method="post" action="<?=url('/login')?>"><input type="hidden" name="_csrf" value="<?=e(\Shongjog\Core\Session::csrf())?>">
    <div class="field"><label for="a-email">Email</label><input id="a-email" type="email" name="email" required autocomplete="email" placeholder="you@example.org"></div>
    <div class="field"><label for="a-pass">Password</label><span class="password-wrap"><input id="a-pass" type="password" name="password" required autocomplete="current-password"><button class="password-toggle" type="button" data-password-toggle="a-pass" aria-pressed="false">Show</button></span></div>
    <div class="field"><label for="a-mfa">MFA code (only if enabled)</label><input id="a-mfa" name="mfa" inputmode="numeric" autocomplete="one-time-code" placeholder="6 digit code"></div>
    <button class="btn primary">Sign in <?=$icon('arrow')?></button></form>
    <div class="auth-alt"><a href="<?=url('/forgot')?>">Forgot password?</a><a href="<?=url('/register')?>">Create a public account</a><a href="<?=url('/report')?>">Report without an account</a></div>
    <?php elseif($mode==='register'): ?>
    <form method="post" action="<?=url('/register')?>"><input type="hidden" name="_csrf" value="<?=e(\Shongjog\Core\Session::csrf())?>">
    <div class="field"><label for="a-name">Full name</label><input id="a-name" name="name" required maxlength="190" autocomplete="name"></div>
    <div class="field"><label for="a-email">Email</label><input id="a-email" type="email" name="email" required autocomplete="email"></div>
    <div class="field"><label for="a-phone">Phone (optional)</label><input id="a-phone" name="phone" maxlength="40" autocomplete="tel"></div>
    <div class="field"><label for="a-pass">Password (10 or more characters)</label><span class="password-wrap"><input id="a-pass" type="password" name="password" required minlength="10" autocomplete="new-password"><button class="password-toggle" type="button" data-password-toggle="a-pass" aria-pressed="false">Show</button></span></div>
    <button class="btn primary">Create account <?=$icon('arrow')?></button>
    </form>
    <div class="auth-alt"><a href="<?=url('/login')?>">Already have an account? Log in</a></div>
    <?php else: ?>
    <form method="post" action="<?=url('/forgot')?>"><input type="hidden" name="_csrf" value="<?=e(\Shongjog\Core\Session::csrf())?>">
    <div class="field"><label for="a-email">Email</label><input id="a-email" type="email" name="email" required autocomplete="email"></div>
    <button class="btn primary">Send reset link <?=$icon('arrow')?></button>
    <p class="hint">If the account exists, a one hour reset link is emailed where mail is configured.</p></form>
    <div class="auth-alt"><a href="<?=url('/login')?>">Back to sign in</a></div>
    <?php endif; ?>

    <?php if($mode==='login'): ?>
    <div class="access-note">
      <h2>Access</h2>
      <p class="small mut">Sign in with the account created for you. New public accounts start as reporters. An administrator grants operational roles after verification. Public reporting needs no account.</p>
    </div>
    <?php endif; ?>
  </section>
</div>
