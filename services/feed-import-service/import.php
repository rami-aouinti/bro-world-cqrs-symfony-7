<?php
declare(strict_types=1);
function request(string $url,string $method='GET',?string $body=null,array $headers=[]): array {
    $context=stream_context_create(['http'=>['method'=>$method,'header'=>implode("\r\n",array_merge(['Accept: application/json'],$headers)),'content'=>$body??'','timeout'=>30,'ignore_errors'=>true,'follow_location'=>0],'ssl'=>['verify_peer'=>true,'verify_peer_name'=>true]]);
    $response=@file_get_contents($url,false,$context,0,20*1024*1024);
    $status=(int)explode(' ',$http_response_header[0]??'HTTP/1.1 000')[1];
    if($response===false||$status<200||$status>=300) { throw new RuntimeException("HTTP $status from ".parse_url($url,PHP_URL_HOST)); }
    $decoded=json_decode($response,true,512,JSON_THROW_ON_ERROR);
    if(!is_array($decoded)) { throw new RuntimeException('Invalid response'); }
    return $decoded;
}
$db=new PDO('sqlite:/data/feed.sqlite',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->exec('PRAGMA busy_timeout=10000; CREATE TABLE IF NOT EXISTS feed_items (external_id INTEGER PRIMARY KEY,payload TEXT NOT NULL,last_result TEXT NOT NULL,updated_at TEXT NOT NULL); CREATE TABLE IF NOT EXISTS feed_runs (id INTEGER PRIMARY KEY AUTOINCREMENT,started_at TEXT NOT NULL,finished_at TEXT,result TEXT,summary TEXT)');
$lock=fopen('/data/import.lock','c');
if(!$lock||!flock($lock,LOCK_EX|LOCK_NB)) { fwrite(STDERR,"Import already running\n"); exit(1); }
$db->exec("INSERT INTO feed_runs(started_at,result) VALUES(datetime('now'),'running')");
$run=$db->lastInsertId();
$counts=['created'=>0,'updated'=>0,'unchanged'=>0,'archived'=>0,'failed'=>0];
try {
    $feed=request('https://dummyjson.com/products?limit=0');
    if(!is_array($feed['products']??null)||count($feed['products'])!==($feed['total']??null)) { throw new RuntimeException('Incomplete DummyJSON feed'); }
    $token='';$expires=0;
    $save=$db->prepare("INSERT INTO feed_items(external_id,payload,last_result,updated_at) VALUES(?,?,?,datetime('now')) ON CONFLICT(external_id) DO UPDATE SET payload=excluded.payload,last_result=excluded.last_result,updated_at=excluded.updated_at");
    foreach($feed['products'] as $p) {
        if(!is_array($p)||!is_int($p['id']??null)) { $counts['failed']++;continue; }
        $json=json_encode($p,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
        $save->execute([$p['id'],$json,'pending']);
        try {
            if(time()>=$expires) {
                $auth=request('http://keycloak:8080/realms/bro-world/protocol/openid-connect/token','POST',http_build_query(['grant_type'=>'client_credentials','client_id'=>'platform-cli','client_secret'=>getenv('PLATFORM_CLI_SECRET')]),['Content-Type: application/x-www-form-urlencoded']);
                $token=$auth['access_token'];$expires=time()+max(1,(int)$auth['expires_in']-30);
            }
            $result=request('http://kong:8000/api/catalog/feeds/dummyjson/'.$p['id'],'PUT',$json,['Content-Type: application/json','Authorization: Bearer '.$token]);
            $state=$result['result']??'failed';
            if(!isset($counts[$state])) { throw new RuntimeException('Unexpected import result'); }
            $counts[$state]++;$save->execute([$p['id'],$json,$state]);
        } catch(Throwable $e) { $counts['failed']++;$save->execute([$p['id'],$json,'failed']);fwrite(STDERR,"Product ".$p['id'].": ".$e->getMessage()."\n"); }
        usleep(300000);
    }
} catch(Throwable $e) { $counts['failed']++;fwrite(STDERR,$e->getMessage()."\n"); }
$db->prepare("UPDATE feed_runs SET finished_at=datetime('now'),result=?,summary=? WHERE id=?")->execute([$counts['failed']?'failed':'success',json_encode($counts,JSON_THROW_ON_ERROR),$run]);
echo json_encode($counts,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR)."\n";
exit($counts['failed']?1:0);
