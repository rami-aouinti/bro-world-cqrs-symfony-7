<?php
declare(strict_types=1);
namespace Homepage;
final readonly class Homepage {
    public function __construct(private \Closure $fetch, private array $slides) {}
    public function read(): array {
        $catalog=($this->fetch)('/api/catalog/public/products?limit=10');
        $marketing=($this->fetch)('/api/marketing/public/campaigns');
        return ['slides'=>$this->slides,'products'=>array_slice($catalog['items']??[],0,10),'campaigns'=>array_slice($marketing['items']??[],0,10),'degraded'=>$catalog===null||$marketing===null];
    }
}
