<?php
declare(strict_types=1);
namespace App\Notification\Application;
use App\Notification\Infrastructure\Queue;
final readonly class CommandHandler {
 public function __construct(private Queue $queue){}
 public function __invoke(SendNotification $command):array{return $this->queue->enqueue($command);}
}
