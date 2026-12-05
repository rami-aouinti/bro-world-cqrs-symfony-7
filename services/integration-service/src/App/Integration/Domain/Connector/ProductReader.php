<?php
declare(strict_types=1);
namespace App\Integration\Domain\Connector;
interface ProductReader
{
    /** @return list<array> */
    public function products(string $endpoint,array $credentials,int $page,int $limit,?array $window=null): array;
}
