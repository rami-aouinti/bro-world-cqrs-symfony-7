<?php

declare(strict_types=1);

namespace App\Catalog\Application\Query;

use App\Shared\Application\Query\QueryInterface;

final readonly class ProductPageQuery implements QueryInterface
{
    public function __construct(public int $page = 1, public int $limit = 20, public ?string $status = null, public ?string $currency = null, public ?int $minCents = null, public ?int $maxCents = null, public string $sort = 'name', public ?array $expression = null)
    {
        if ($expression !== null) { ProductFilterExpression::validate($expression,$currency); }
        if ($page < 1 || $limit < 1 || $limit > 100 || $page > intdiv(10000, $limit)) {
            throw new \InvalidArgumentException('Invalid pagination (maximum window 10000).');
        }
        if ($status !== null && !in_array($status, ['draft', 'in_review', 'approved', 'published', 'suspended', 'archived'], true)) { throw new \InvalidArgumentException('Invalid status.'); }
        if ($currency !== null && !in_array($currency, ['EUR','USD','GBP'], true)) { throw new \InvalidArgumentException('Invalid currency.'); }
        if (($minCents !== null || $maxCents !== null || in_array($sort, ['price_asc','price_desc'], true)) && $currency === null) { throw new \InvalidArgumentException('Currency required for price filters or sorting.'); }
        if (($minCents !== null && $minCents < 0) || ($maxCents !== null && $maxCents < 0) || ($minCents !== null && $maxCents !== null && $minCents > $maxCents)) { throw new \InvalidArgumentException('Invalid price range.'); }
        if (!in_array($sort, ['name','name_desc','price_asc','price_desc','relevance'], true)) { throw new \InvalidArgumentException('Invalid sort.'); }
    }
}
