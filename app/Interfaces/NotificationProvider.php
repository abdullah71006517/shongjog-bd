<?php
declare(strict_types=1);
namespace Shongjog\Interfaces;
/** SMS/IVR adapter contract. No provider is connected by default; notifications inside the app work without one. */
interface NotificationProvider { public function send(string $to,string $message): bool; }
