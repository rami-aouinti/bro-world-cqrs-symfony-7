<?php
declare(strict_types=1);
namespace App\Recommendation\Application;
use App\Shared\Application\Query\QueryInterface;
final readonly class ReadRecords implements QueryInterface
{
    public function __construct(public ?string $id=null, public int $page=1) {}
}
