<?php

declare(strict_types=1);

namespace App\Reporting\Application\Payments;

use App\Shared\Application\Query\QueryHandlerInterface;

final readonly class GetPaymentSummaryHandler implements QueryHandlerInterface
{
    public function __construct(private PaymentSummaryReader $reader) {}

    public function __invoke(GetPaymentSummary $query): PaymentSummary
    {
        return $this->reader->read($query);
    }
}
