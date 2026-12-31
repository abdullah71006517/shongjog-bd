<?php
// বাংলা মন্তব্য: সেটিংস পড়ার কাজ এখানে। কাজ বদলানো হয়নি, শুধু মন্তব্য যোগ করা হয়েছে।
declare(strict_types=1);
namespace Shongjog\Core;
final class Config {
    private static ?array $cfg=null;
    // বাংলা: all এর কাজ এখানে হয়।
    public static function all(): array {
        if(self::$cfg!==null) return self::$cfg;
        $file=__DIR__.'/../../config/config.php';
        self::$cfg=is_file($file)?(array)require $file:[];
        return self::$cfg;
    }
    // বাংলা: get এর কাজ এখানে হয়।
    public static function get(string $k,mixed $d=null): mixed { return self::all()[$k]??$d; }
    // বাংলা: installed এর কাজ এখানে হয়।
    public static function installed(): bool { return true; } // JSON build: first visit auto seeds, nothing to install.
    /** Installed means both the written config and the installer lock exist. */
    // বাংলা: installedAt এর কাজ এখানে হয়।
    public static function installedAt(string $root): bool {
        return is_file($root.'/config/config.php') && is_file($root.'/storage/install.lock');
    }
    // বাংলা: setForTest এর কাজ এখানে হয়।
    public static function setForTest(array $c): void { self::$cfg=$c; }
}
