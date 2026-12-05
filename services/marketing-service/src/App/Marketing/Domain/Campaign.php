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
            'discount_basis_points' => ($input['discount_kind']??'percent')==='fixed'?0:self::integer($input['discount_basis_points'] ?? null,1,10000),
        ];
        foreach (['description'=>500,'image'=>100,'mobile_image'=>100,'target'=>500] as $key=>$limit) {
            if (!array_key_exists($key,$input)) continue;
            $value=$input[$key];
            if (!is_string($value)||mb_strlen($value)>$limit) throw new \InvalidArgumentException('Invalid campaign '.$key);
            if (in_array($key,['image','mobile_image'],true)&&$value!==''&&!preg_match('~^/api/(?:catalog|blog)/public/media/[a-f0-9-]{36}$~iD',$value)) throw new \InvalidArgumentException('Invalid campaign image');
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
        foreach (['product_ids','category_ids','brand_ids'] as $key) {
            if (!array_key_exists($key,$input)) continue;
            $values=$input[$key];
            if (!is_array($values)||!array_is_list($values)||count($values)>100) throw new \InvalidArgumentException('Invalid campaign targets');
            $data[$key]=array_values(array_unique(array_map(self::uuid(...),$values)));
            sort($data[$key],SORT_STRING);
        }
        if (array_key_exists('translations',$input)) {
            if (!is_array($input['translations'])) throw new \InvalidArgumentException('Invalid translations');
            $data['translations']=[];
            foreach ($input['translations'] as $locale=>$fields) {
                if (!in_array($locale,['en','de','fr','ar'],true)||!is_array($fields)) throw new \InvalidArgumentException('Invalid campaign locale');
                foreach (['name'=>200,'description'=>500,'cta'=>80] as $key=>$limit) {
                    if (!array_key_exists($key,$fields)) continue;
                    $value=$fields[$key];
                    if (!is_string($value)||mb_strlen($value)>$limit) throw new \InvalidArgumentException('Invalid translation');
                    if (trim($value)!=='') $data['translations'][$locale][$key]=trim($value);
                }
            }
        }
        if (array_key_exists('priority',$input)) $data['priority']=self::integer($input['priority'],0,1000);
        if (array_key_exists('automatic_discount',$input)) {
            if (!is_bool($input['automatic_discount'])) throw new \InvalidArgumentException('Invalid automatic discount flag');
            $data['automatic_discount']=$input['automatic_discount'];
        }
        $kind=$input['discount_kind']??'percent';
        if (!in_array($kind,['percent','fixed'],true)) throw new \InvalidArgumentException('Invalid campaign discount kind');
        if (array_key_exists('discount_kind',$input)) $data['discount_kind']=$kind;
        if ($kind==='fixed') $data['fixed_minor']=self::integer($input['fixed_minor']??null,1,1000000000);
        foreach (['maximum_discount_minor'=>1000000000,'max_uses'=>1000000,'per_customer'=>1000000,'budget_minor'=>1000000000] as $key=>$max) {
            if (array_key_exists($key,$input)) $data[$key]=self::integer($input[$key],0,$max);
        }
        if (($data['max_uses']??0)>0&&($data['per_customer']??0)>$data['max_uses']) throw new \InvalidArgumentException('Customer limit exceeds global limit');
        if (($data['automatic_discount']??false) && $data['discount_basis_points']>=10000) throw new \InvalidArgumentException('Automatic discounts must be below 100 percent');
        if (array_key_exists('minimum_cents',$input)) $data['minimum_cents']=self::integer($input['minimum_cents'],0,1000000000);
        if (array_key_exists('currency',$input)) {
            if (!in_array($input['currency'],['EUR','USD','GBP'],true)) throw new \InvalidArgumentException('Invalid campaign currency');
            $data['currency']=$input['currency'];
        }
        if ((($data['automatic_discount']??false)||$kind==='fixed')&&!isset($data['currency'])) throw new \InvalidArgumentException('Automatic campaign requires currency');
        if (array_key_exists('customer_segment',$input)) {
            if (!in_array($input['customer_segment'],['all','new','returning'],true)) throw new \InvalidArgumentException('Invalid customer segment');
            $data['customer_segment']=$input['customer_segment'];
        }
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
