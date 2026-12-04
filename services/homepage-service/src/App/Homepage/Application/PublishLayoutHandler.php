<?php
declare(strict_types=1);
namespace App\Homepage\Application;
use App\Shared\Application\Command\CommandHandlerInterface;
use App\Homepage\Infrastructure\LayoutRepository;
use App\Homepage\Domain\Layout;
final readonly class PublishLayoutHandler implements CommandHandlerInterface {
 public function __construct(private LayoutRepository $layouts){}
 public function __invoke(PublishLayout $command):void{if(!$this->layouts->publish($command->version))throw new \Symfony\Component\HttpKernel\Exception\ConflictHttpException('Layout changed; reload before saving');}
}
