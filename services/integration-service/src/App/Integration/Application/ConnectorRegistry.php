<?php
declare(strict_types=1);
namespace App\Integration\Application;

final class ConnectorRegistry
{
    /** @return array<string,array{category:string,name:string,capabilities:list<string>}> */
    public function all(): array
    {
        return [
            'shopware' => ['category'=>'commerce','name'=>'Shopware 6','capabilities'=>['products.read','orders.read','stock.write']],
            'sylius' => ['category'=>'commerce','name'=>'Sylius','capabilities'=>['products.read','orders.read']],
            'akeneo' => ['category'=>'pim','name'=>'Akeneo','capabilities'=>['products.read','attributes.read']],
            'pimcore' => ['category'=>'pim','name'=>'Pimcore','capabilities'=>['products.read','assets.read']],
            'odoo' => ['category'=>'erp','name'=>'Odoo','capabilities'=>['products.read','stock.read','orders.write']],
            'sap' => ['category'=>'erp','name'=>'SAP S/4HANA','capabilities'=>['stock.read','orders.write']],
        ];
    }

    public function has(string $type): bool
    {
        return isset($this->all()[$type]);
    }
}
