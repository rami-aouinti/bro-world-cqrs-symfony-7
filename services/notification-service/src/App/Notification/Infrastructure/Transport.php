<?php
declare(strict_types=1);
namespace App\Notification\Infrastructure;
use App\Notification\Domain\Notification;
interface Transport { public function send(Notification $notification,string $id):void; }
