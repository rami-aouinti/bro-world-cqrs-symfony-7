<?php
declare(strict_types=1);

namespace App\Catalog\Application\Query;

/** Bounded, transport-neutral filter expression. Top-level criteria remain ANDed. */
final class ProductFilterExpression
{
    private const STATUSES=['draft','in_review','approved','published','suspended','archived'];
    private const CURRENCIES=['EUR','USD','GBP'];

    public static function validate(array $node, ?string $currency, int $depth=0, int &$count=0): void
    {
        if (++$count>20 || $depth>3) { throw new \InvalidArgumentException('Filter expression too complex'); }
        if (array_key_exists('logic',$node)) {
            if (!in_array($node['logic'],['and','or'],true) || count($node)!==2 || !is_array($node['rules']??null)
                || !array_is_list($node['rules']) || count($node['rules'])<1 || count($node['rules'])>8) {
                throw new \InvalidArgumentException('Invalid filter group');
            }
            foreach ($node['rules'] as $rule) {
                if (!is_array($rule)) { throw new \InvalidArgumentException('Invalid filter rule'); }
                self::validate($rule,$currency,$depth+1,$count);
            }
            return;
        }
        $field=$node['field']??null;$op=$node['op']??null;$value=$node['value']??null;
        $valid=match($field) {
            'status'=>in_array($op,['eq','ne'],true)&&in_array($value,self::STATUSES,true),
            'currency'=>in_array($op,['eq','ne'],true)&&in_array($value,self::CURRENCIES,true),
            'cents'=>$currency!==null&&in_array($op,['eq','ne','gte','lte'],true)&&is_int($value)&&$value>=0&&$value<=2147483647,
            default=>false
        };
        if (count($node)!==3 || !$valid) { throw new \InvalidArgumentException('Invalid filter field, operator or value'); }
    }

    public static function sql(array $node,array &$params): string
    {
        if (isset($node['logic'])) {
            $parts=[];
            foreach ($node['rules'] as $rule) { $parts[]=self::sql($rule,$params); }
            return '('.implode($node['logic']==='and'?' AND ':' OR ',$parts).')';
        }
        $field=match($node['field']){'status'=>'status','currency'=>'currency','cents'=>'cents'};
        $op=match($node['op']){'eq'=>'=','ne'=>'<>','gte'=>'>=','lte'=>'<='};
        $params[]=$node['value'];
        return $field.' '.$op.' ?';
    }

    public static function elastic(array $node): array
    {
        if (isset($node['logic'])) {
            $rules=array_map(self::elastic(...),$node['rules']);
            return ['bool'=>$node['logic']==='and'?['filter'=>$rules]:['should'=>$rules,'minimum_should_match'=>1]];
        }
        $field=$node['field'];$value=$node['value'];
        return match($node['op']){
            'eq'=>['term'=>[$field=>$value]],
            'ne'=>['bool'=>['filter'=>[['exists'=>['field'=>$field]]],'must_not'=>[['term'=>[$field=>$value]]]]],
            'gte','lte'=>['range'=>[$field=>[$node['op']=>$value]]]
        };
    }
}
