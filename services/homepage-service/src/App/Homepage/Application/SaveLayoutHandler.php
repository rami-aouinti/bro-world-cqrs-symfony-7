<?php
declare(strict_types=1);
namespace App\Homepage\Application;
use App\Shared\Application\Command\CommandHandlerInterface;
use App\Homepage\Infrastructure\LayoutRepository;
use App\Homepage\Domain\Layout;
final readonly class SaveLayoutHandler implements CommandHandlerInterface {
 public function __construct(private LayoutRepository $layouts){}
 public function __invoke(SaveLayout $command):void{if(!$this->layouts->save($command->version,Layout::validate($command->layout)))throw new \Symfony\Component\HttpKernel\Exception\ConflictHttpException('Layout changed; reload before saving');}
}
