<?php
require __DIR__.'/../src/App/Homepage/Domain/Layout.php';
use App\Homepage\Domain\Layout;
$layout=Layout::validate(['sections'=>['featured'],'slides'=>[['title'=>'Live','starts_at'=>'2026-12-04T10:00:00Z','ends_at'=>'2026-12-04T12:00:00Z','translations'=>['fr'=>['title'=>'Bonjour']]],['title'=>'Hidden','active'=>false]]]);
foreach(['09:59:59'=>0,'10:00:00'=>1,'11:59:59'=>1,'12:00:00'=>0] as $time=>$expected){
 if(count(Layout::visibleSlides($layout['slides'],new DateTimeImmutable("2026-12-04T".$time."Z")))!==$expected)throw new RuntimeException('Invalid schedule boundary');
}
if($layout['slides'][0]['translations']['fr']['title']!=='Bonjour')throw new RuntimeException('Translation lost');
foreach(['2026-02-30T00:00:00Z','invalid'] as $date){try{Layout::validate(['sections'=>[],'slides'=>[['title'=>'Bad','starts_at'=>$date]]]);}catch(InvalidArgumentException){continue;}throw new RuntimeException('Expected invalid date');}
echo "Scheduled slides tests passed\n";
