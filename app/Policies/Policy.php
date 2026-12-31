<?php
// বাংলা মন্তব্য: কে কোন কাজ করতে পারবে তার নিয়ম। কাজ বদলানো হয়নি, শুধু মন্তব্য যোগ করা হয়েছে।
declare(strict_types=1);
namespace Shongjog\Policies;
final class Policy {
    public const ROLES=['public','resident','focal','responder','command','ngo','warehouse','supplier','logistics','hospital','volunteer','donor','auditor','admin'];
    public static function isPrivileged(?array $u): bool { return $u && in_array($u['role'],['admin','command','responder','auditor'],true); }
    public static function can(?array $u,string $action,?array $resource=null): bool {
        if(!$u) return in_array($action,['public.view','incident.create','feedback.create','report.track'],true);
        $r=$u['role'];
        if($r==='admin') return true;
        return match($action){
            'public.view','incident.create','feedback.create','report.track','dashboard.view'=>true,
            'event.create','event.activate','allocation.approve','need.approve','org.verify','recommendation.approve'=>in_array($r,['command'],true),
            'incident.verify','need.create','task.create'=>in_array($r,['command','responder','focal'],true),
            'inventory.manage'=>in_array($r,['ngo','warehouse','supplier','hospital'],true) && ($resource===null || (int)($resource['org_id']??0)===(int)($u['org_id']??-1)),
            'allocation.request'=>in_array($r,['command','ngo','warehouse'],true),
            'allocation.dispatch'=>in_array($r,['ngo','warehouse','logistics','command'],true) && ($resource===null || $r==='command' || (int)($resource['org_id']??0)===(int)($u['org_id']??-1)),
            'delivery.receive'=>in_array($r,['command','responder','focal','ngo'],true),
            'delivery.verify'=>in_array($r,['command','responder'],true),
            'audit.view'=>in_array($r,['command','auditor'],true),
            'feedback.review'=>in_array($r,['command','responder'],true),
            'feedback.sensitive'=>in_array($r,['command'],true),
            'task.assign'=>in_array($r,['command','responder'],true),
            'report.export'=>in_array($r,['command','auditor','ngo','responder'],true),
            default=>false,
        };
    }
    public static function require(?array $u,string $action,?array $resource=null): void { if(!self::can($u,$action,$resource)) throw new \RuntimeException('Forbidden',403); }
}
