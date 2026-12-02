<?php
declare(strict_types=1);

namespace App\Catalog\Infrastructure\ReadModel;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;

final readonly class RelatedProductReadModel
{
    public function __construct(private Connection $db) {}

    /** @param list<string> $excluded
     *  @return list<string>
     */
    public function findInSharedCategories(string $productId, array $excluded): array
    {
        return $this->db->fetchFirstColumn(
            <<<'SQL'
                SELECT p.id
                FROM catalog_product_categories source
                JOIN catalog_categories c ON c.id = source.category_id AND c.active = 1
                JOIN catalog_product_categories candidate ON candidate.category_id = c.id
                JOIN catalog_products p ON p.id = candidate.product_id AND p.status = 'published'
                WHERE source.product_id = ? AND p.id NOT IN (?)
                GROUP BY p.id, p.name
                ORDER BY COUNT(*) DESC, p.name, p.id
                LIMIT 4
                SQL,
            [$productId, $excluded],
            [ParameterType::STRING, ArrayParameterType::STRING],
        );
    }
}
