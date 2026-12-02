<?php
declare(strict_types=1);
namespace App\Notification\Application;
use App\Notification\Domain\Notification;
final readonly class SendNotification {
 public function __construct(public string $id,public string $actor,public Notification $notification){}
}
