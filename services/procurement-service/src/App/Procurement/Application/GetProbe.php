<?php
declare(strict_types=1);
namespace App\Procurement\Application;
use App\Shared\Application\Query\QueryInterface;
final readonly class GetProbe implements QueryInterface {public function __construct(public string $id){}}
