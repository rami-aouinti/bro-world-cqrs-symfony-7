<?php

declare(strict_types=1);

namespace UI\Http\Rest\Controller;

use App\Reporting\Application\Analytics\GetAnalytics;
use App\Reporting\Infrastructure\Analytics\AnalyticsExport;
use App\Shared\Application\Query\QueryBusInterface;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;

final readonly class AnalyticsController
{
    public function __construct(
        private QueryBusInterface $queries,
        private AnalyticsExport $exports,
        private string $directory,
    ) {}

    #[Route('/reporting/admin/analytics/archive/{name}', requirements: [
        'name' => '(?:day|month|year)-[0-9]{4}-[0-9]{2}-[0-9]{2}-(?:all|[A-Z]{3})\.(?:csv|xlsx|pdf)',
    ], methods: ['GET'])]
    public function archive(string $name): Response
    {
        $path = rtrim($this->directory, '/').'/'.$name;
        if (!is_file($path) || is_link($path)) {
            return new JsonResponse(['error' => 'Report archive not found.'], 404);
        }

        $response = new BinaryFileResponse($path, headers: [
            'Content-Type' => AnalyticsExport::contentType(pathinfo($name, PATHINFO_EXTENSION)),
        ]);
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $name);
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-store');

        return $response;
    }

    #[Route('/reporting/admin/analytics', methods: ['GET'])]
    public function read(Request $request): Response
    {
        try {
            return new JsonResponse($this->queries->ask(GetAnalytics::fromParameters($request->query->all())));
        } catch (\InvalidArgumentException $exception) {
            return new JsonResponse(['error' => $exception->getMessage()], 400);
        }
    }

    #[Route('/reporting/admin/analytics/export/{format}', requirements: ['format' => 'csv|xlsx|pdf'], methods: ['GET'])]
    public function export(Request $request, string $format): Response
    {
        try {
            $query = GetAnalytics::fromParameters($request->query->all());
        } catch (\InvalidArgumentException $exception) {
            return new JsonResponse(['error' => $exception->getMessage()], 400);
        }

        [$type, $body] = $this->exports->render($this->queries->ask($query), $format);

        return new Response($body, 200, [
            'Content-Type' => $type,
            'Content-Disposition' => 'attachment; filename="analytics.'.$format.'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
