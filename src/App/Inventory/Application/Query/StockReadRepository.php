<?php

declare(strict_types=1);

namespace App\Inventory\Application\Query;

interface StockReadRepository { public function find(string $productId): array; }
