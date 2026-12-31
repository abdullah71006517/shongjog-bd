<?php
// বাংলা মন্তব্য: ফর্মের তথ্য ঠিক আছে কিনা যাচাই করে। কাজ বদলানো হয়নি, শুধু মন্তব্য যোগ করা হয়েছে।
declare(strict_types=1);
namespace Shongjog\Validators;
final class Validator {
    public static function str(array $in,string $k,int $max=255,bool $req=false): string { $v=trim((string)($in[$k]??'')); if($req&&$v==='') throw new \InvalidArgumentException("$k is required"); if(mb_strlen($v)>$max) throw new \InvalidArgumentException("$k is too long"); return $v; }
    public static function int(array $in,string $k,bool $req=false,int $min=PHP_INT_MIN,int $max=PHP_INT_MAX): ?int { $v=$in[$k]??''; if($v===''||$v===null){ if($req) throw new \InvalidArgumentException("$k is required"); return null;} if(filter_var($v,FILTER_VALIDATE_INT)===false) throw new \InvalidArgumentException("$k must be an integer"); $i=(int)$v; if($i<$min||$i>$max) throw new \InvalidArgumentException("$k out of range"); return $i; }
    public static function qty(array $in,string $k='quantity'): float { $v=$in[$k]??''; if(!is_numeric($v)) throw new \InvalidArgumentException("$k must be a number"); $f=(float)$v; if($f<=0||$f>10000000) throw new \InvalidArgumentException("$k must be greater than zero"); return $f; }
    public static function enum(array $in,string $k,array $allowed,string $default): string { $v=(string)($in[$k]??$default); if(!in_array($v,$allowed,true)) throw new \InvalidArgumentException("$k is not supported"); return $v; }
    public static function email(string $v): string { $v=strtolower(trim($v)); if(!filter_var($v,FILTER_VALIDATE_EMAIL)) throw new \InvalidArgumentException('Valid email is required'); return $v; }
    public static function coord(array $in,string $k,float $min,float $max): ?float { $v=$in[$k]??''; if($v===''||$v===null) return null; if(!is_numeric($v)) throw new \InvalidArgumentException("$k must be a number"); $f=(float)$v; if($f<$min||$f>$max) throw new \InvalidArgumentException("$k out of range"); return $f; }
    public static function date(array $in,string $k): ?string { $v=trim((string)($in[$k]??'')); if($v==='') return null; $d=\DateTime::createFromFormat('Y-m-d',$v); if(!$d||$d->format('Y-m-d')!==$v) throw new \InvalidArgumentException("$k must be YYYY-MM-DD"); return $v; }
    public static function password(string $p): void { if(strlen($p)<10) throw new \InvalidArgumentException('Password must be at least 10 characters'); }
}
