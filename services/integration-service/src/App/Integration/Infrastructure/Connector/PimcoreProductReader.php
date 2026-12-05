<?php
declare(strict_types=1);
namespace App\Integration\Infrastructure\Connector;

final readonly class PimcoreProductReader
{
    public function __construct(private ExternalJsonClient $http) {}

    public static function validateCredentials(array $credentials): void
    {
        if (!is_string($credentials['configuration'] ?? null) || !preg_match('/^[A-Za-z0-9_-]{1,128}$/D', $credentials['configuration'])
            || !is_string($credentials['api_key'] ?? null) || !preg_match('/^[!-~]{1,512}$/D', $credentials['api_key'])) {
            throw new \InvalidArgumentException('Invalid Pimcore Datahub credentials');
        }
    }

    public function products(string $endpoint, array $credentials, int $page, int $limit): array
    {
        self::validateCredentials($credentials);
        if ($page < 1 || $page > 1000 || $limit < 1 || $limit > 50) {
            throw new \InvalidArgumentException('Invalid page');
        }
        $path = '/pimcore-graphql-webservices/'.$credentials['configuration'].'?apikey='.rawurlencode($credentials['api_key']);
        $query = '{ getProductListing(first: '.$limit.', after: '.(($page-1)*$limit).', sortBy: "id", sortOrder: "ASC") { edges { node { id sku name } } } }';
        return self::normalize($this->http->request($endpoint, $path, ['query'=>$query]), $limit);
    }

    public static function normalize(array $response, int $limit): array
    {
        if (!empty($response['errors'])) throw new \RuntimeException('Pimcore GraphQL query failed');
        $rows = $response['data']['getProductListing']['edges'] ?? null;
        if (!is_array($rows) || !array_is_list($rows) || count($rows)>$limit) throw new \RuntimeException('Invalid Pimcore collection');
        return array_map(static function (mixed $edge): array {
            $node = is_array($edge) ? ($edge['node'] ?? null) : null;
            if (!is_array($node)) return [];
            $id = $node['id'] ?? null;
            if ((!is_int($id) && !is_string($id)) || !preg_match('/^[1-9][0-9]*$/D', (string)$id)) return [];
            return ['id'=>AdditionalProductReaders::externalId('pimcore',(string)$id), 'productNumber'=>$node['sku']??null, 'name'=>$node['name']??null];
        }, $rows);
    }
}
