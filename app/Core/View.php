<?php
declare(strict_types=1);
namespace Shongjog\Core;
final class View {
    public static function render(string $template,array $data=[],string $title='SHONGJOG BD'): void {
        extract($data,EXTR_SKIP); $user=Session::user(); $lang=I18n::lang();
        ob_start(); require __DIR__.'/../Views/'.$template.'.php'; $content=ob_get_clean();
        require __DIR__.'/../Views/layout.php';
    }
    public static function json(mixed $data,int $status=200,string $message='OK'): never {
        http_response_code($status); header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success'=>$status<400,'message'=>$message,'data'=>$data],JSON_UNESCAPED_UNICODE); exit;
    }
    public static function errorJson(string $code,string $message,int $status=400,array $fields=[]): never {
        http_response_code($status); header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success'=>false,'message'=>$message,'error_code'=>$code,'fields'=>$fields],JSON_UNESCAPED_UNICODE); exit;
    }
}
