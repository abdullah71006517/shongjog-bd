<?php
declare(strict_types=1);
namespace Shongjog\Core;
final class Config {
    private static ?array $cfg=null;
    public static function all(): array {
        if(self::$cfg!==null) return self::$cfg;
        $file=__DIR__.'/../../config/config.php';
        self::$cfg=is_file($file)?(array)require $file:[];
        return self::$cfg;
    }
    public static function get(string $k,mixed $d=null): mixed { return self::all()[$k]??$d; }
    public static function installed(): bool { return true; } // JSON build: first visit auto seeds, nothing to install.
    /** Installed means both the written config and the installer lock exist. */
    public static function installedAt(string $root): bool {
        return is_file($root.'/config/config.php') && is_file($root.'/storage/install.lock');
    }
    public static function setForTest(array $c): void { self::$cfg=$c; }
}
