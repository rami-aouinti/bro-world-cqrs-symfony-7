<?php
declare(strict_types=1);
namespace App\Recommendation\Application;
use App\Shared\Application\Command\CommandHandlerInterface;
use App\Recommendation\Infrastructure\RecordRepository;
final readonly class ChangeRecordHandler implements CommandHandlerInterface
{
    public function __construct(private RecordRepository $repository) {}
    public function __invoke(ChangeRecord $command): void { $this->repository->change($command); }
}
