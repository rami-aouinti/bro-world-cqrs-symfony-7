<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use App\Integration\Application\ConnectorRegistry;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final readonly class ConnectorController
{
    public function __construct(private ConnectorRegistry $registry) {}

    #[Route('/integration/admin/connectors', methods:['GET'])]
    public function list(): JsonResponse
    {
        $items = [];
        foreach ($this->registry->all() as $id => $definition) {
            $items[] = ['id'=>$id, ...$definition, 'status'=>'planned'];
        }
        return new JsonResponse(['items'=>$items],200,['Cache-Control'=>'no-store']);
    }
}
