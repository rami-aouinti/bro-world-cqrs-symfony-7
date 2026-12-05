<?php
declare(strict_types=1);
namespace App\Marketing\Domain;

use Ramsey\Uuid\Uuid;

final class Campaign
{
    public const INITIAL = 'draft';
    private const TRANSITIONS = ['draft'=>['active','cancelled'],'active'=>['paused','completed'],'paused'=>['active','cancelled'],'completed'=>[],'cancelled'=>[]];

    public static function validate(array $input): array
    {
        $data = [
            'name' => self::label($input['name'] ?? null),
            'discount_basis_points' => self::integer($input['discount_basis_points'] ?? null,1,10000),
        ];
        foreach (['description'=>500,'image'=>100,'mobile_image'=>100,'target'=>500] as $key=>$limit) {
            if (!array_key_exists($key,$input)) continue;
            $value=$input[$key];
            if (!is_string($value)||mb_strlen($value)>$limit) throw new \InvalidArgumentException('Invalid campaign '.$key);
            if (in_array($key,['image','mobile_image'],true)&&$value!==''&&!preg_match('~^/api/catalog/public/media/[a-f0-9-]{36}$~iD',$value)) throw new \InvalidArgumentException('Invalid campaign image');
            if ($key==='target'&&!preg_match('~^/catalog(?:\?[^\\r\\n]*)?$~D',$value)) throw new \InvalidArgumentException('Invalid campaign target');
            $data[$key]=$value;
        }
        foreach (['starts_at','ends_at'] as $key) {
            $value=$input[$key]??null;
            if ($value===null||$value==='') continue;
            if (!is_string($value)||!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/D',$value)) throw new \InvalidArgumentException('Invalid campaign date');
            $date=\DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s\Z',$value,new \DateTimeZone('UTC'));
            if (!$date||$date->format('Y-m-d\TH:i:s\Z')!==$value) throw new \InvalidArgumentException('Invalid campaign date');
            $data[$key]=$value;
        }
        if (isset($data['starts_at'],$data['ends_at'])&&$data['starts_at'] >= $data['ends_at']) throw new \InvalidArgumentException('Campaign end must follow start');
        return $data;
    }

    public static function visible(array $data,string $now): bool
    {
        return (!isset($data['starts_at'])||$data['starts_at']<=$now)&&(!isset($data['ends_at'])||$data['ends_at']>$now);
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
