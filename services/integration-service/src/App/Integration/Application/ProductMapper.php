<?php
declare(strict_types=1);
namespace App\Integration\Application;
final class ProductMapper
{
    public function map(array $row): array
    {
        $fields=is_array($row['attributes']??null)?$row['attributes']:$row;
        $id=$row['id']??$fields['id']??null;
        $sku=$fields['productNumber']??null;
        if(!is_string($id)||!preg_match('/^[a-f0-9]{32}$/Di',$id)||!is_string($sku)||trim($sku)===''||strlen($sku)>255) throw new \InvalidArgumentException('Invalid external product identifier');
        $metadata=$row['pimcore_metadata']??null;
        $mapped=['external_id'=>strtolower($id),'sku'=>$sku,'name'=>is_string($fields['name']??null)?$fields['name']:null,'stock'=>is_int($fields['stock']??null)?$fields['stock']:null,'active'=>is_bool($fields['active']??null)?$fields['active']:null,'updated_at'=>is_string($fields['updatedAt']??null)?$fields['updatedAt']:null];
        if(is_array($metadata)&&$metadata!==[]){
            $json=json_encode($metadata,JSON_THROW_ON_ERROR);
            if(strlen($json)>32768)throw new \InvalidArgumentException('Pimcore metadata exceeds limit');
            $mapped['pimcore_metadata']=$metadata;
        }
        $price=$row['external_price']??null;
        if(is_array($price)&&is_int($price['cents']??null)&&$price['cents']>0&&$price['cents']<=100000000000&&in_array($price['currency']??null,['EUR','USD','GBP'],true))$mapped['external_price']=['cents'=>$price['cents'],'currency'=>$price['currency']];
        return $mapped;
    }
}
