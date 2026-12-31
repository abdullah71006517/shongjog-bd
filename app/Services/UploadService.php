<?php
// বাংলা মন্তব্য: ছবি বা ফাইল আপলোডের কাজ। কাজ বদলানো হয়নি, শুধু মন্তব্য যোগ করা হয়েছে।
declare(strict_types=1);
namespace Shongjog\Services;
final class UploadService {
    // বাংলা: storeEvidence এর কাজ এখানে হয়।
    public static function storeEvidence(array $file): ?string {
        if(empty($file['tmp_name'])||($file['error']??UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_NO_FILE) return null;
        if(($file['error']??1)!==UPLOAD_ERR_OK) throw new \InvalidArgumentException('Upload failed');
        if(($file['size']??0)>5*1024*1024) throw new \InvalidArgumentException('Evidence file must be 5 MB or smaller');
        $mime=(new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $allowed=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','application/pdf'=>'pdf'];
        if(!isset($allowed[$mime])) throw new \InvalidArgumentException('Only JPG, PNG, WebP or PDF evidence is allowed');
        $name=bin2hex(random_bytes(16)).'.'.$allowed[$mime];
        $dir=__DIR__.'/../../storage/private/uploads'; if(!is_dir($dir)) mkdir($dir,0755,true);
        if(!move_uploaded_file($file['tmp_name'],$dir.'/'.$name)) throw new \RuntimeException('Could not store upload');
        return $name;
    }
}
