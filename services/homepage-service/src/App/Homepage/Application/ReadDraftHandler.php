<?php
declare(strict_types=1);
namespace App\Homepage\Application;
use App\Shared\Application\Query\QueryHandlerInterface;
use App\Homepage\Infrastructure\LayoutRepository;
final readonly class ReadDraftHandler implements QueryHandlerInterface {
 public function __construct(private LayoutRepository $layouts){}
 public function __invoke(ReadDraft $query):array{return $this->layouts->read();}
}
