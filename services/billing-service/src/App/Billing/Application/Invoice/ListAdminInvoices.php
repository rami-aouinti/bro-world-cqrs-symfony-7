<?php
declare(strict_types=1);
namespace App\Billing\Application\Invoice;
use App\Shared\Application\Query\QueryInterface;
final readonly class ListAdminInvoices implements QueryInterface
{
    public function __construct(public ?string $beforeId, public ?bool $ready, public string $number) {}
}
