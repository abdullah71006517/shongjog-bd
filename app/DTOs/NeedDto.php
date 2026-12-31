<?php
declare(strict_types=1);
namespace Shongjog\DTOs;
final class NeedDto {
    public function __construct(public readonly int $eventId,public readonly int $areaId,public readonly int $itemId,public readonly float $quantity,public readonly string $priority,public readonly ?string $deadline) {}
}
