<?php
require __DIR__.'/../src/Homepage.php';
$home=new \Homepage\Homepage(static fn(string $path)=>str_contains($path,'catalog')?['items'=>array_fill(0,12,['id'=>'a'])]:null,[]);
$result=$home->read();
if(count($result['products'])!==10||$result['campaigns']!==[]||$result['degraded']!==true)throw new RuntimeException('Unexpected result');
echo "Homepage test passed\n";
