<?php
declare(strict_types=1);
namespace App\Support\Application;
use App\Shared\Application\Command\CommandInterface;
final readonly class RecordProbe implements CommandInterface {public function __construct(public string $id){}}
