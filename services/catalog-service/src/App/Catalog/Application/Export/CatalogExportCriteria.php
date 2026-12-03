<?php
declare(strict_types=1);
namespace App\Catalog\Application\Export;
use App\Catalog\Application\Query\{ProductPageQuery,SearchProductsQuery};
final class CatalogExportCriteria
{
 public static function query(array $data):SearchProductsQuery{
  $term=$data['q']??'';$sort=$data['sort']??'name';$status=$data['status']??null;$currency=$data['currency']??null;$min=$data['minCents']??null;$max=$data['maxCents']??null;$expression=$data['expression']??null;
  if(!is_string($term)||!is_string($sort)||($status!==null&&!is_string($status))||($currency!==null&&!is_string($currency))||($min!==null&&!is_int($min))||($max!==null&&!is_int($max))||($expression!==null&&!is_array($expression)))throw new \InvalidArgumentException('Invalid export criteria');
  return new SearchProductsQuery($term,new ProductPageQuery(1,100,$status,$currency,$min,$max,$sort,$expression));
 }
}
