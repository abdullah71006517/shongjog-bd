<?php
// বাংলা মন্তব্য: প্রয়োজনের তথ্য বহন করার ছোট ক্লাস। কাজ বদলানো হয়নি, শুধু মন্তব্য যোগ করা হয়েছে।
declare(strict_types=1);
namespace Shongjog\DTOs;
final class NeedDto {
    public function __construct(public readonly int $eventId,public readonly int $areaId,public readonly int $itemId,public readonly float $quantity,public readonly string $priority,public readonly ?string $deadline) {}
}
