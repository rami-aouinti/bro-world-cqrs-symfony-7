<?php

declare(strict_types=1);

namespace App\Catalog\Infrastructure\ReadModel;

use App\Catalog\Application\Query\ProductReadRepositoryInterface;
use App\Shared\Domain\Exception\NotFoundException;
use Doctrine\DBAL\Connection;
use App\Catalog\Application\Query\{ProductPageQuery,ProductFilterExpression};

final class ProductReadRepository implements ProductReadRepositoryInterface
{
    public function __construct(private readonly Connection $connection, private readonly ProductCache $cache, private readonly ProductListingCache $listings) {}

    public function find(string $id): array
    {
        $version = $this->connection->fetchOne('SELECT version FROM catalog_products WHERE id = ?', [$id]);
        if ($version === false) { throw new NotFoundException(); }
        return $this->cache->remember($id, (int) $version, function () use ($id): array {
            $row = $this->connection->fetchAssociative('SELECT * FROM catalog_products WHERE id = ?', [$id]);
            if ($row === false) { throw new NotFoundException(); }
            return $row;
        });
    }

    public function page(ProductPageQuery $query): array
    {
        return $this->listings->remember('sql', get_object_vars($query), fn(): array => $this->loadPage($query));
    }

    private function loadPage(ProductPageQuery $query): array
    {
        [$conditions,$params] = $this->conditions($query);
        $where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
        $order = match ($query->sort) { 'price_asc' => 'cents ASC, id ASC', 'price_desc' => 'cents DESC, id ASC', 'name_desc' => 'name DESC, id ASC', default => 'name ASC, id ASC' };
        $offset = ($query->page - 1) * $query->limit;
        $total = (int) $this->connection->fetchOne('SELECT COUNT(*) FROM catalog_products' . $where, $params);
        $items = $this->connection->fetchAllAssociative('SELECT id, name, sku, cents, currency, status, version FROM catalog_products' . $where . ' ORDER BY ' . $order . ' LIMIT ' . $query->limit . ' OFFSET ' . $offset, $params);
        return ['items' => $items, 'total' => $total, 'page' => $query->page, 'limit' => $query->limit];
    }

    private function conditions(ProductPageQuery $query): array
    {
        $conditions = [];
        $params = [];
        foreach (['status' => $query->status, 'currency' => $query->currency] as $column => $value) {
            if ($value !== null) { $conditions[] = $column . ' = ?'; $params[] = $value; }
        }
        if ($query->minCents !== null) { $conditions[] = 'cents >= ?'; $params[] = $query->minCents; }
        if ($query->maxCents !== null) { $conditions[] = 'cents <= ?'; $params[] = $query->maxCents; }
        if ($query->expression !== null) { $conditions[] = ProductFilterExpression::sql($query->expression,$params); }
        return [$conditions,$params];
    }

    /** Live keyset traversal, without offset or total count. */
    public function cursorPage(ProductPageQuery $query, ?array $after): array
    {
        [$conditions,$params]=$this->conditions($query);
        [$field,$direction]=match($query->sort){
            'price_asc'=>['cents','ASC'],'price_desc'=>['cents','DESC'],
            'name_desc'=>['name','DESC'],'name'=>['name','ASC'],
            default=>throw new \InvalidArgumentException('Unsupported SQL cursor sort')
        };
        if($after!==null){
            if(count($after)!==2 || !is_string($after[1]) || !\Ramsey\Uuid\Uuid::isValid($after[1])
                || ($field==='cents'&&!is_int($after[0])) || ($field==='name'&&!is_string($after[0]))) {
                throw new \InvalidArgumentException('Invalid SQL cursor');
            }
            $op=$direction==='ASC'?'>':'<';
            $conditions[]="($field $op ? OR ($field = ? AND id > ?))";
            array_push($params,$after[0],$after[0],$after[1]);
        }
        $where=$conditions?' WHERE '.implode(' AND ',$conditions):'';
        $items=$this->connection->fetchAllAssociative('SELECT id,name,sku,cents,currency,status,version FROM catalog_products'.$where." ORDER BY $field $direction,id ASC LIMIT ".($query->limit+1),$params);
        $hasNext=count($items)>$query->limit;
        $items=array_slice($items,0,$query->limit);
        $last=$hasNext?$items[count($items)-1]:null;
        return ['items'=>$items,'hasNext'=>$hasNext,'pit'=>null,'after'=>$last===null?null:[$field==='cents'?(int)$last[$field]:$last[$field],$last['id']]];
    }

    public function all(): array
    {
        return $this->connection->fetchAllAssociative('SELECT * FROM catalog_products ORDER BY name, id LIMIT 100');
    }
}
