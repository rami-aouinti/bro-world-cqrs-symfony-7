<?php
declare(strict_types=1);
namespace App\Procurement\Application;
use App\Shared\Application\Query\QueryHandlerInterface;
use App\Procurement\Infrastructure\RecordRepository;
final readonly class ReadRecordsHandler implements QueryHandlerInterface
{
    public function __construct(private RecordRepository $repository) {}
    public function __invoke(ReadRecords $query): ?array { return $query->id===null?$this->repository->page($query->page):$this->repository->find($query->id); }
}
