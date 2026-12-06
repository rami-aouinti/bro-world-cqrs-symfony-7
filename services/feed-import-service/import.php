<?php
declare(strict_types=1);
function request(string $url,string $method='GET',?string $body=null,array $headers=[]): array {
    $context=stream_context_create(['http'=>['method'=>$method,'header'=>implode("\r\n",array_merge(['Accept: application/json','User-Agent: BroWorldDemoCatalog/1.0'],$headers)),'content'=>$body??'','timeout'=>30,'ignore_errors'=>true,'follow_location'=>0],'ssl'=>['verify_peer'=>true,'verify_peer_name'=>true]]);
    $response=@file_get_contents($url,false,$context,0,20*1024*1024);
    $status=(int)explode(' ',$http_response_header[0]??'HTTP/1.1 000')[1];
    if($response===false||$status<200||$status>=300) { throw new RuntimeException("HTTP $status from ".parse_url($url,PHP_URL_HOST)); }
    $decoded=json_decode($response,true,512,JSON_THROW_ON_ERROR);
    if(!is_array($decoded)) { throw new RuntimeException('Invalid response'); }
    return $decoded;
}
$source=$argv[1]??'dummyjson';
$limit=isset($argv[2])?(int)$argv[2]:0;
$expand=in_array('--expand',$argv,true);
if(!in_array($source,['dummyjson','fakestore','platzi'],true)||$limit<0||$limit>10000||($expand&&($source!=='dummyjson'||$limit<1)))throw new InvalidArgumentException('Usage: import.php SOURCE [LIMIT] [--expand]');
if($expand)$target='dummyjson-expanded';else $target=$source;
function normalizeFeed(array $p,string $source):?array {
    if(!is_int($p['id']??null)||$p['id']<1||!is_string($p['title']??null)||trim($p['title'])===''||!is_numeric($p['price']??null)||(float)$p['price']<=0)return null;
    if($source==='dummyjson')return $p;
    $category=$source==='platzi'?($p['category']['name']??'other'):($p['category']??'other');
    $category=trim(preg_replace('/[^a-z0-9]+/','-',strtolower((string)$category)),'-')?:'other';
    $images=$source==='platzi'?($p['images']??[]):[$p['image']??null];
    $images=array_values(array_unique(array_filter(is_array($images)?$images:[],static function($url){
        if(!is_string($url)||strlen($url)>2048||!filter_var($url,FILTER_VALIDATE_URL))return false;
        $parts=parse_url($url);$host=strtolower($parts['host']??'');
        return ($parts['scheme']??'')==='https'&&!isset($parts['user'])&&!isset($parts['pass'])&&in_array($host,['fakestoreapi.com','i.imgur.com','images.unsplash.com','placeimg.com','api.escuelajs.co','placehold.co','picsum.photos'],true);
    })));
    if(!$images)return null;
    return ['id'=>$p['id'],'sku'=>strtoupper($source).'-'.$p['id'],'title'=>substr(trim($p['title']),0,200),'description'=>substr((string)($p['description']??'Demo product'),0,4000),'price'=>(float)$p['price'],'category'=>substr($category,0,160),'images'=>$images,'thumbnail'=>$images[0],'stock'=>50,'availabilityStatus'=>'In Stock','rating'=>is_numeric($p['rating']['rate']??null)?(float)$p['rating']['rate']:0];
}
function loadFeed(string $source,int $limit,bool $expand):array {
    if($source==='dummyjson'){
        $feed=request('https://dummyjson.com/products?limit=0');
        if(!is_array($feed['products']??null)||count($feed['products'])!==($feed['total']??null))throw new RuntimeException('Incomplete DummyJSON feed');
        $rows=$feed['products'];
        if($expand){
            $out=[];$n=count($rows);if(!$n)throw new RuntimeException('Empty feed');
            for($i=0;$i<$limit;$i++){
                $p=$rows[$i%$n];$id=$i+1;$p['id']=$id;$p['sku']='DEMO-EXP-'.$id;$p['title']=substr($p['title'],0,180).' - Demo '.$id;$out[]=$p;
            }
            return $out;
        }
    }elseif($source==='fakestore'){$rows=request('https://fakestoreapi.com/products');}
    else{
        $rows=[];$max=$limit?:1000;
        for($offset=0;$offset<$max;$offset+=50){
            $page=request('https://api.escuelajs.co/api/v1/products?offset='.$offset.'&limit='.min(50,$max-$offset));
            if(!array_is_list($page))throw new RuntimeException('Invalid Platzi collection');
            array_push($rows,...$page);if(count($page)<min(50,$max-$offset))break;
        }
    }
    if(!array_is_list($rows))throw new RuntimeException('Invalid feed collection');
    return $limit?array_slice($rows,0,$limit):$rows;
}
$db=new PDO('sqlite:/data/feed.sqlite',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->exec('PRAGMA busy_timeout=10000; CREATE TABLE IF NOT EXISTS feed_items (external_id INTEGER PRIMARY KEY,payload TEXT NOT NULL,last_result TEXT NOT NULL,updated_at TEXT NOT NULL); CREATE TABLE IF NOT EXISTS feed_source_items (source TEXT NOT NULL,external_id INTEGER NOT NULL,payload TEXT NOT NULL,last_result TEXT NOT NULL,updated_at TEXT NOT NULL,PRIMARY KEY(source,external_id)); CREATE TABLE IF NOT EXISTS feed_runs (id INTEGER PRIMARY KEY AUTOINCREMENT,started_at TEXT NOT NULL,finished_at TEXT,result TEXT,summary TEXT)');
$lock=fopen('/data/import.lock','c');
if(!$lock||!flock($lock,LOCK_EX|LOCK_NB)) { fwrite(STDERR,"Import already running\n"); exit(1); }
$db->exec("INSERT INTO feed_runs(started_at,result) VALUES(datetime('now'),'running')");
$run=$db->lastInsertId();
$counts=['created'=>0,'updated'=>0,'unchanged'=>0,'archived'=>0,'failed'=>0];
try {
    $rows=loadFeed($source,$limit,$expand);
    $token='';$expires=0;
    $save=$db->prepare("INSERT INTO feed_source_items(source,external_id,payload,last_result,updated_at) VALUES(?,?,?,?,datetime('now')) ON CONFLICT(source,external_id) DO UPDATE SET payload=excluded.payload,last_result=excluded.last_result,updated_at=excluded.updated_at");
    foreach($rows as $raw) {
        $p=is_array($raw)?normalizeFeed($raw,$source):null;
        if($p===null) { $counts['skipped']=($counts['skipped']??0)+1;continue; }
        $json=json_encode($p,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
        $save->execute([$target,$p['id'],$json,'pending']);
        try {
            if(time()>=$expires) {
                $auth=request('http://keycloak:8080/realms/bro-world/protocol/openid-connect/token','POST',http_build_query(['grant_type'=>'client_credentials','client_id'=>'platform-cli','client_secret'=>getenv('PLATFORM_CLI_SECRET')]),['Content-Type: application/x-www-form-urlencoded']);
                $token=$auth['access_token'];$expires=time()+max(1,(int)$auth['expires_in']-30);
            }
            $result=request('http://kong:8000/api/catalog/feeds/'.$target.'/'.$p['id'],'PUT',$json,['Content-Type: application/json','Authorization: Bearer '.$token]);
            $state=$result['result']??'failed';
            if(!isset($counts[$state])) { throw new RuntimeException('Unexpected import result'); }
            $counts[$state]++;$save->execute([$target,$p['id'],$json,$state]);
        } catch(Throwable $e) { $counts['failed']++;$save->execute([$target,$p['id'],$json,'failed']);fwrite(STDERR,"Product ".$p['id'].": ".$e->getMessage()."\n"); }
        usleep(300000);
    }
} catch(Throwable $e) { $counts['failed']++;fwrite(STDERR,$e->getMessage()."\n"); }
$db->prepare("UPDATE feed_runs SET finished_at=datetime('now'),result=?,summary=? WHERE id=?")->execute([$counts['failed']?'failed':'success',json_encode($counts,JSON_THROW_ON_ERROR),$run]);
echo json_encode($counts,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR)."\n";
exit($counts['failed']?1:0);
