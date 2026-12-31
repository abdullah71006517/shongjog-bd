<?php
// বাংলা মন্তব্য: অ্যাপ চালুর প্রথম কাজ, ক্লাস লোড আর নিরাপত্তা হেডার। কাজ বদলানো হয়নি, শুধু মন্তব্য যোগ করা হয়েছে।
declare(strict_types=1);
spl_autoload_register(function(string $class): void {
    $prefix='Shongjog\\'; if(!str_starts_with($class,$prefix)) return;
    $rel=str_replace('\\','/',substr($class,strlen($prefix))).'.php';
    $file=__DIR__.'/'.$rel; if(is_file($file)) require $file;
});
require __DIR__.'/Core/helpers.php';
error_reporting(E_ALL);
ini_set('display_errors',PHP_SAPI==='cli'?'1':'0'); ini_set('log_errors','1');
$logDir=__DIR__.'/../storage/logs'; if(is_dir($logDir)) ini_set('error_log',$logDir.'/php-error.log');
date_default_timezone_set('UTC');
\Shongjog\Core\Session::start();
header('X-Content-Type-Options: nosniff'); header('X-Frame-Options: SAMEORIGIN'); header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: https://tile.openstreetmap.org; style-src 'self' 'unsafe-inline' https://unpkg.com https://fonts.googleapis.com; script-src 'self' 'unsafe-inline' https://unpkg.com https://cdn.jsdelivr.net; connect-src 'self'; font-src 'self' data: https://fonts.gstatic.com");
