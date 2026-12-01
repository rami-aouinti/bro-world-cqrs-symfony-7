<?php
declare(strict_types=1);
namespace App\User\Application;
use App\Shared\Application\Query\QueryInterface;
final readonly class GetProfileQuery implements QueryInterface
{
    public function __construct(public string $issuer,public string $subject) {}
}
