<?php

declare(strict_types=1);

namespace UI\Http\Rest\Controller;

use App\Reporting\Application\Payments\GetPaymentSummary;
use App\Shared\Application\Query\QueryBusInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final readonly class PaymentSummaryController
{
    public function __construct(private QueryBusInterface $queries) {}

    #[Route('/reporting/admin/payments/summary', methods: ['GET'])]
    public function __invoke(Request $request): JsonResponse
    {
        $params = $request->query->all();
        try {
            $from = $params['from'] ?? null;
            $to = $params['to'] ?? null;
            if (!is_string($from) || !is_string($to)) {
                throw new \InvalidArgumentException('Provide from and to in YYYY-MM-DD format.');
            }
            $query = new GetPaymentSummary($from, $to);
        } catch (\InvalidArgumentException $exception) {
            return new JsonResponse(['error' => $exception->getMessage()], 400);
        }

        $summary = $this->queries->ask($query);

        return new JsonResponse([
            'from' => $from,
            'to' => $to,
            'timezone' => 'UTC',
            'latestIngestedAt' => $summary->latestIngestedAt,
            'days' => $summary->days,
        ]);
    }
}
