<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

final class TenantProductDiff
{
    /** Distinguish an absent field from an explicitly null field. */
    public static function compare(?array $before,array $after): array
    {
        $old=TenantProductFingerprint::normalize($before??[]);
        $new=TenantProductFingerprint::normalize($after);
        $changes=[];
        foreach (['productNumber','name','stock','active'] as $field) {
            $had=array_key_exists($field,$old);
            $has=array_key_exists($field,$new);
            $previous=$old[$field]??null;
            $current=$new[$field]??null;
            if ($had===$has&&$previous===$current) continue;
            $change=['field'=>$field,'before_present'=>$had,'after_present'=>$has,'before'=>$previous,'after'=>$current];
            if ($field==='stock'&&is_int($previous)&&is_int($current)) {
                $delta=$current-$previous;
                $change['delta']=is_int($delta)?$delta:null;
            }
            $changes[]=$change;
        }
        return $changes;
    }
}
