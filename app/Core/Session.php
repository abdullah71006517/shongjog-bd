<?php
// বাংলা মন্তব্য: লগইন সেশন আর CSRF নিরাপত্তা এখানে। কাজ বদলানো হয়নি, শুধু মন্তব্য যোগ করা হয়েছে।
declare(strict_types=1);
namespace Shongjog\Core;
final class Session {
    // বাংলা: start এর কাজ এখানে হয়।
    public static function start(): void {
        if(session_status()===PHP_SESSION_ACTIVE) return;
        $https=(!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off');
        session_set_cookie_params(['lifetime'=>0,'path'=>'/','httponly'=>true,'secure'=>$https,'samesite'=>'Lax']);
        session_name('SHONGJOGSESSID'); session_start();
    }
    // বাংলা: user এর কাজ এখানে হয়।
    public static function user(): ?array { self::start(); return $_SESSION['user']??null; }
    // বাংলা: লগইন যাচাই করে।
    public static function login(array $u): void { self::start(); session_regenerate_id(true); $_SESSION['user']=['id'=>(int)$u['id'],'name'=>$u['name'],'email'=>$u['email'],'role'=>$u['role'],'org_id'=>$u['org_id']? (int)$u['org_id']:null,'area_id'=>$u['area_id']?(int)$u['area_id']:null]; }
    // বাংলা: লগইন থেকে বের করে।
    public static function logout(): void { self::start(); $_SESSION=[]; if(ini_get('session.use_cookies')){ $p=session_get_cookie_params(); setcookie(session_name(),'',time()-42000,$p['path'],$p['domain']??'',(bool)$p['secure'],(bool)$p['httponly']); } session_destroy(); }
    // বাংলা: csrf এর কাজ এখানে হয়।
    public static function csrf(): string { self::start(); if(empty($_SESSION['_csrf'])) $_SESSION['_csrf']=bin2hex(random_bytes(32)); return $_SESSION['_csrf']; }
    // বাংলা: checkCsrf এর কাজ এখানে হয়।
    public static function checkCsrf(?string $token): bool { self::start(); return is_string($token)&&!empty($_SESSION['_csrf'])&&hash_equals($_SESSION['_csrf'],$token); }
}
