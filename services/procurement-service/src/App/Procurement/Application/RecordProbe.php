<?php
declare(strict_types=1);
namespace App\Procurement\Application;
use App\Shared\Application\Command\CommandInterface;
final readonly class RecordProbe implements CommandInterface {public function __construct(public string $id){}}
