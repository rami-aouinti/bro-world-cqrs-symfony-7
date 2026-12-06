<?php
declare(strict_types=1);
namespace Tests;
use App\Reporting\Infrastructure\Analytics\AnalyticsExport;
use PHPUnit\Framework\TestCase;
final class SalesExportTest extends TestCase
{
 public function testCsvIncludesSalesSectionsAndSupportsLegacyPeriods():void
 {
  $period=['from'=>'2026-12-01','to'=>'2026-12-07','series'=>[],'sales'=>['series'=>[['bucket'=>'2026-12-01','currency'=>'EUR','savingsMinor'=>'200']],'brands'=>[['id'=>'brand-a','currency'=>'EUR','units'=>2]]]];
  [$type,$body]=(new AnalyticsExport(''))->render(['current'=>$period,'comparison'=>['from'=>'2026-11-01','to'=>'2026-11-07','series'=>[]]],'csv');
  self::assertStringContainsString('sales_series,2026-12-01,EUR,savingsMinor,200',$body);
  self::assertStringContainsString('sales_brands,brand-a,EUR,units,2',$body);
 }
}
