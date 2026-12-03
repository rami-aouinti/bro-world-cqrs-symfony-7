<?php

declare(strict_types=1);

namespace UI\Http\Rest\Controller\Catalog;

use App\Catalog\Application\Command\CreateProduct\CreateProductCommand;
use App\Catalog\Application\Command\ChangeProductDetails\ChangeProductDetailsCommand;
use App\Catalog\Application\Command\ChangeProductPrice\ChangeProductPriceCommand;
use App\Catalog\Application\Command\PublishProduct\PublishProductCommand;
use App\Catalog\Application\Command\ArchiveProduct\ArchiveProductCommand;
use App\Catalog\Application\Query\GetProduct\GetProductQuery;
use App\Catalog\Application\Query\ListProducts\ListProductsQuery;
use App\Catalog\Application\Query\{ProductPageQuery, SearchProductsQuery};
use App\Shared\Application\Command\CommandBusInterface;
use App\Shared\Application\Query\QueryBusInterface;
use Ramsey\Uuid\Uuid;
use Symfony\Component\HttpFoundation\{JsonResponse, Request};
use Symfony\Component\Routing\Attribute\Route;

#[Route('/catalog/products')]
final class ProductController
{
    public function __construct(private readonly CommandBusInterface $commands, private readonly QueryBusInterface $queries) {}

    #[Route('', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = $request->toArray();
        if (!is_string($data['name'] ?? null)) { throw new \InvalidArgumentException('name is required'); }
        $id = Uuid::uuid4()->toString();
        $this->commands->handle(new CreateProductCommand($id, $data['name'], $this->cents($data), $this->currency($data)));
        return new JsonResponse(['id' => $id], 201, ['Location' => '/api/catalog/products/' . $id]);
    }

    #[Route('/{id}/details', methods: ['PATCH'])]
    public function details(string $id, Request $request): JsonResponse
    {
        $data = $request->toArray();
        if (!is_string($data['sku'] ?? null) || !is_string($data['description'] ?? null)) {
            throw new \InvalidArgumentException('sku and description are required.');
        }
        $this->commands->handle(new ChangeProductDetailsCommand($this->id($id), $data['sku'], $data['description']));
        return new JsonResponse(null, 204);
    }

    #[Route('/{id}/price', methods: ['PATCH'])]
    public function price(string $id, Request $request): JsonResponse
    {
        $data = $request->toArray();
        $this->commands->handle(new ChangeProductPriceCommand($this->id($id), $this->cents($data), $this->currency($data)));
        return new JsonResponse(null, 204);
    }

    #[Route('/{id}/publish', methods: ['POST'])]
    public function publish(string $id): JsonResponse
    {
        return new JsonResponse(['error'=>'Use the lifecycle approval and publication endpoint'],409);
    }

    #[Route('/{id}/archive', methods: ['POST'])]
    public function archive(string $id): JsonResponse
    {
        $this->commands->handle(new ArchiveProductCommand($this->id($id)));
        return new JsonResponse(null, 204);
    }

    #[Route('/page', methods: ['GET'], priority: 10)]
    public function page(Request $request): JsonResponse { return new JsonResponse($this->queries->ask($this->filters($request))); }

    #[Route('/search', methods: ['GET'], priority: 10)]
    public function search(Request $request): JsonResponse { return new JsonResponse($this->queries->ask(new SearchProductsQuery((string) $request->query->get('q', ''), $this->filters($request)))); }

    private function filters(Request $request): ProductPageQuery
    {
        $params = $request->query;
        $raw = $params->get('expression');
        if ($raw !== null && (!is_string($raw) || strlen($raw)>8192)) { throw new \InvalidArgumentException('Invalid filter expression'); }
        try { $expression = $raw === null ? null : json_decode($raw,true,16,JSON_THROW_ON_ERROR); }
        catch (\JsonException $e) { throw new \InvalidArgumentException('Invalid filter expression',0,$e); }
        if ($raw !== null && !is_array($expression)) { throw new \InvalidArgumentException('Invalid filter expression'); }
        return new ProductPageQuery(
            $params->getInt('page', 1), $params->getInt('limit', 20),
            $params->get('status'), $params->get('currency'),
            $params->has('minCents') ? $params->getInt('minCents') : null,
            $params->has('maxCents') ? $params->getInt('maxCents') : null,
            (string) $params->get('sort', 'name'), $expression
        );
    }

    #[\Symfony\Component\Security\Http\Attribute\IsGranted('ROLE_PLATFORM_ADMIN')]
    #[Route('/references', methods: ['GET'], priority: 30)]
    public function references(Request $request, \Doctrine\DBAL\Connection $db): JsonResponse
    {
        $ids=explode(',',(string)$request->query->get('ids',''));
        $headers=['Cache-Control'=>'private, no-store'];
        if(count($ids)>100||array_filter($ids,static fn($id)=>!Uuid::isValid($id)))return new JsonResponse(['error'=>'Invalid reference IDs'],400,$headers);
        $ids=array_values(array_unique(array_map('strtolower',$ids)));
        $items=$db->fetchAllAssociative('SELECT id,name,sku FROM catalog_products WHERE id IN ('.implode(',',array_fill(0,count($ids),'?')).')',$ids);
        return new JsonResponse(['items'=>$items],200,$headers);
    }

    #[Route('/{id}', methods: ['GET'])]
    public function get(string $id): JsonResponse { return new JsonResponse($this->queries->ask(new GetProductQuery($this->id($id)))); }

    #[Route('', methods: ['GET'])]
    public function list(): JsonResponse { return new JsonResponse($this->queries->ask(new ListProductsQuery())); }

    private function id(string $id): string { return Uuid::fromString($id)->toString(); }
    private function cents(array $data): int
    {
        if (!is_int($data['cents'] ?? null)) { throw new \InvalidArgumentException('cents must be an integer'); }
        return $data['cents'];
    }
    private function currency(array $data): string
    {
        if (!is_string($data['currency'] ?? null)) { throw new \InvalidArgumentException('currency must be a string'); }
        return $data['currency'];
    }
}
