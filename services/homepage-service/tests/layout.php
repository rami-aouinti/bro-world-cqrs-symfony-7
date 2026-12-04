<?php
require __DIR__.'/../src/App/Homepage/Domain/Layout.php';
use App\Homepage\Domain\Layout;
$valid=Layout::validate(['slides'=>[['title'=>'Example','target'=>'/catalog']],'sections'=>['featured']]);
if($valid['slides'][0]['title']!=='Example')throw new RuntimeException('Invalid result');
foreach([['slides'=>[],'sections'=>['featured','featured']],['slides'=>[['title'=>'x','target'=>'//evil.example']],'sections'=>[]]] as $bad){try{Layout::validate($bad);}catch(InvalidArgumentException){continue;}throw new RuntimeException('Expected validation failure');}
echo "Layout tests passed\n";
