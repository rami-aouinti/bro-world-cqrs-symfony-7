<?php
declare(strict_types=1);
namespace App\Homepage\Application;
use App\Shared\Application\Command\CommandInterface;
final readonly class SaveLayout implements CommandInterface {public function __construct(public int $version,public array $layout){}}
