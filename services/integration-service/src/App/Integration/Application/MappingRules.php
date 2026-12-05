<?php
declare(strict_types=1);
namespace App\Integration\Application;
final class MappingRules
{
    public const SOURCES=['sku','name','stock','active','updated_at'];
    public const TARGETS=['sku','name','stock','active'];
    public const TRANSFORMS=['identity','trim','uppercase','lowercase','integer','boolean'];
    public static function defaults():array
    {
        return array_map(static fn($field)=>['source'=>$field,'target'=>$field,'transform'=>'identity'],self::TARGETS);
    }
    public static function validate(array $rules):array
    {
        if(!array_is_list($rules)||count($rules)!==count(self::TARGETS))throw new \InvalidArgumentException('Exactly four mapping rules required');
        $seen=[];$result=[];
        foreach($rules as $r){
            if(!is_array($r)||!in_array($r['source']??null,self::SOURCES,true)||!in_array($r['target']??null,self::TARGETS,true)||!in_array($r['transform']??null,self::TRANSFORMS,true)||isset($seen[$r['target']]))throw new \InvalidArgumentException('Invalid or duplicate mapping rule');
            $allowed=match($r['target']){
                'sku','name'=>['identity','trim','uppercase','lowercase'],
                'stock'=>['identity','integer'],
                'active'=>['identity','boolean']
            };
            if(!in_array($r['transform'],$allowed,true))throw new \InvalidArgumentException('Incompatible transformation');
            $seen[$r['target']]=true;
            $result[]=['source'=>$r['source'],'target'=>$r['target'],'transform'=>$r['transform']];
        }
        // External identity and SKU cannot be remapped: both are used in permanent imports.
        foreach($result as $r)if($r['target']==='sku'&&($r['source']!=='sku'||$r['transform']!=='identity'))throw new \InvalidArgumentException('SKU identity is immutable');
        return $result;
    }
    public static function apply(array $product,array $rules):array
    {
        $output=$product;
        foreach(self::validate($rules) as $r){
            $value=$product[$r['source']]??null;
            $output[$r['target']]=self::transform($value,$r['transform']);
        }
        if(!is_string($output['sku'])||trim($output['sku'])===''||strlen($output['sku'])>255)throw new \InvalidArgumentException('Invalid mapped SKU');
        if($output['name']!==null&&(!is_string($output['name'])||strlen($output['name'])>255))throw new \InvalidArgumentException('Invalid mapped name');
        if($output['stock']!==null&&!is_int($output['stock']))throw new \InvalidArgumentException('Invalid mapped stock');
        if($output['active']!==null&&!is_bool($output['active']))throw new \InvalidArgumentException('Invalid mapped active flag');
        return $output;
    }
    private static function transform(mixed $value,string $kind):mixed
    {
        if($value===null||$kind==='identity')return $value;
        return match($kind){
            'trim','uppercase','lowercase'=>is_string($value)?match($kind){'trim'=>trim($value),'uppercase'=>mb_strtoupper($value),'lowercase'=>mb_strtolower($value)}:throw new \InvalidArgumentException('Text transformation requires a string'),
            'integer'=>is_int($value)?$value:((is_string($value)&&preg_match('/^-?[0-9]+$/D',$value)&&filter_var($value,FILTER_VALIDATE_INT)!==false)?(int)$value:throw new \InvalidArgumentException('Invalid integer')),
            'boolean'=>match($value){true,1,'1','true'=>true,false,0,'0','false'=>false,default=>throw new \InvalidArgumentException('Invalid boolean')},
            default=>throw new \InvalidArgumentException('Unknown transformation')
        };
    }
}
