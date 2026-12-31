<?php
// বাংলা মন্তব্য: সাইট তৈরি আছে কিনা দেখার পেজ, কোনো ফর্ম লাগে না। কাজ বদলানো হয়নি, শুধু মন্তব্য যোগ করা হয়েছে।
declare(strict_types=1);
/** JSON build: nothing to install. Opening this page loads the shipped JSON operations data. */
require __DIR__ . '/app/bootstrap.php';
$error = null;
try { \Shongjog\Core\Database::store()->ping(); }
catch (Throwable $e) { $error = $e->getMessage(); }
function h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html><html lang="en"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>SHONGJOG BD ready</title>
<link rel="stylesheet" href="assets/css/app.css"></head><body>
<main style="max-width:860px"><section class="card">
<img src="assets/brand/logo.svg" width="54" alt="">
<h1>SHONGJOG BD is ready</h1>
<?php if ($error): ?><div class="alert error"><?=h($error)?></div>
<p class="mut">Fix: cPanel File Manager e database folder permission 755 dew, host chaile 775. Tarpor page reload koro.</p>
<?php else: ?><div class="alert success"><strong>Ready.</strong> Database is a JSON file. No MySQL, no MongoDB, no form, no config edit.</div>
<p>Admin sign in:<br><strong>admin@shongjog.org.bd</strong><br><strong>Admin@2026</strong></p><p>Command: command@shongjog.org.bd / Command@2026<br>Responder: responder@shongjog.org.bd / Responder@2026<br>NGO: ngo@shongjog.org.bd / Ngo@2026</p>
<p><a class="btn primary" href="./">Open SHONGJOG BD</a> <a class="btn" href="login">Log in</a></p>
<p class="mut small">Deploy: zip extract in subdomain root, folder 755, file 644. Data lives in database/data.json and is blocked from web access. Backup means downloading that one file.</p>
<?php endif; ?>
</section></main></body></html>
