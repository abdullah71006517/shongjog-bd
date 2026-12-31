<?php
// বাংলা মন্তব্য: দুই ধাপের লগইন কোডের কাজ। কাজ বদলানো হয়নি, শুধু মন্তব্য যোগ করা হয়েছে।
declare(strict_types=1);
namespace Shongjog\Services;
final class TotpService {
    // বাংলা: গোপন কোড বানায়।
    public static function secret(): string { $a='ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'; $s=''; foreach(str_split(random_bytes(20)) as $b) $s.=$a[ord($b)%32]; return $s; }
    // বাংলা: যাচাই করে।
    public static function verify(string $secret,string $code): bool {
        $code=preg_replace('/\D/','',$code); if(strlen($code)!==6) return false;
        foreach([-1,0,1] as $w){ if(hash_equals(self::codeAt($secret,time()+$w*30),$code)) return true; } return false;
    }
    // বাংলা: codeAt এর কাজ এখানে হয়।
    private static function codeAt(string $secret,int $time): string {
        $map=array_flip(str_split('ABCDEFGHIJKLMNOPQRSTUVWXYZ234567')); $bits='';
        foreach(str_split(strtoupper($secret)) as $c){ if(isset($map[$c])) $bits.=str_pad(decbin($map[$c]),5,'0',STR_PAD_LEFT); }
        $key=''; foreach(str_split($bits,8) as $chunk){ if(strlen($chunk)===8) $key.=chr(bindec($chunk)); }
        $counter=pack('N*',0).pack('N*',intdiv($time,30)); $hash=hash_hmac('sha1',$counter,$key,true);
        $o=ord($hash[19])&0x0f; $v=((ord($hash[$o])&0x7f)<<24)|((ord($hash[$o+1])&0xff)<<16)|((ord($hash[$o+2])&0xff)<<8)|(ord($hash[$o+3])&0xff);
        return str_pad((string)($v%1000000),6,'0',STR_PAD_LEFT);
    }
}
