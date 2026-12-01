<?php
declare(strict_types=1);
namespace BroWorld\Core\Http;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
final readonly class HealthController
{
    public function __construct(private Connection $connection, private string $serviceName) {}
    #[Route('/health/live', methods: ['GET'])]
    public function live(): JsonResponse { return new JsonResponse(['status'=>'up','service'=>$this->serviceName,'php'=>PHP_VERSION]); }
    #[Route('/health/ready', methods: ['GET'])]
    public function ready(): JsonResponse
    {
        try {
            $this->connection->fetchOne('SELECT 1');
            return new JsonResponse(['status'=>'ready','service'=>$this->serviceName]);
        } catch (\Throwable) {
            return new JsonResponse(['status'=>'unavailable','service'=>$this->serviceName],503);
        }
    }
}
