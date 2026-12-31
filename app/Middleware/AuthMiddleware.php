<?php
// বাংলা মন্তব্য: লগইন ছাড়া ঢোকা আটকায়। কাজ বদলানো হয়নি, শুধু মন্তব্য যোগ করা হয়েছে।
declare(strict_types=1);
namespace Shongjog\Middleware;
use Shongjog\Core\Session;
use Shongjog\Policies\Policy;
final class AuthMiddleware {
    public static function requireRole(string $action): array {
        $u=Session::user(); if(!$u) throw new \RuntimeException('Log in required',401);
        Policy::require($u,$action); return $u;
    }
}
