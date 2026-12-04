<?php
declare(strict_types=1);
namespace App\Recommendation\Domain;

use Ramsey\Uuid\Uuid;

final class ProductAssociation
{
    public const INITIAL = 'draft';
    private const TRANSITIONS = ['draft'=>['active','archived'],'active'=>['archived'],'archived'=>[]];

    public static function validate(array $input): array
    {
        $data = [
            'product_id' => self::uuid($input['product_id'] ?? null),
            'related_product_id' => self::uuid($input['related_product_id'] ?? null),
            'score' => self::integer($input['score'] ?? null,0,100),
        ];
        if ($data['product_id'] === $data['related_product_id']) throw new \InvalidArgumentException('Cannot recommend a product to itself');
        return $data;
    }

    public static function transition(string $from, string $to): void
    {
        if (!in_array($to, self::TRANSITIONS[$from] ?? [], true)) {
            throw new \DomainException('Invalid status transition');
        }
    }

    public static function uuid(mixed $value): string
    {
        if (!is_string($value) || !Uuid::isValid($value)) throw new \InvalidArgumentException('UUID required');
        return strtolower($value);
    }
    private static function label(mixed $value): string
    {
        if (!is_string($value) || trim($value)==='' || mb_strlen($value)>200) throw new \InvalidArgumentException('Invalid text');
        return trim($value);
    }
    private static function integer(mixed $value, int $min, int $max): int
    {
        if (!is_int($value) || $value<$min || $value>$max) throw new \InvalidArgumentException('Invalid integer');
        return $value;
    }
    private static function currency(mixed $value): string
    {
        if (!is_string($value) || !preg_match('/^[A-Z]{3}$/D',$value)) throw new \InvalidArgumentException('Invalid currency');
        return $value;
    }
    private static function priority(mixed $value): string
    {
        if (!in_array($value,['low','normal','high','urgent'],true)) throw new \InvalidArgumentException('Invalid priority');
        return $value;
    }
    private static function items(mixed $value, bool $priced): array
    {
        if (!is_array($value) || !array_is_list($value) || count($value)<1 || count($value)>100) throw new \InvalidArgumentException('Invalid items');
        $items=[];$seen=[];
        foreach ($value as $item) {
            if (!is_array($item)) throw new \InvalidArgumentException('Invalid item');
            $id=self::uuid($item['product_id']??null);
            if (isset($seen[$id])) throw new \InvalidArgumentException('Duplicate product');
            $seen[$id]=true;
            $line=['product_id'=>$id,'quantity'=>self::integer($item['quantity']??null,1,999)];
            if ($priced) $line['unit_minor']=self::integer($item['unit_minor']??null,1,100000000);
            $items[]=$line;
        }
        usort($items,static fn(array $a,array $b):int=>strcmp($a['product_id'],$b['product_id']));
        return $items;
    }
}
