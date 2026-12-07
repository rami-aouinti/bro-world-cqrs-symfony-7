<?php

declare(strict_types=1);

namespace App\Catalog\Infrastructure\ReadModel;

use App\Catalog\Application\Query\{ProductSearchInterface, SearchProductsQuery, ProductFilterExpression};
use Elasticsearch\Client;
use Elasticsearch\ClientBuilder;
use Elasticsearch\Common\Exceptions\Conflict409Exception;
use Elasticsearch\Common\Exceptions\Missing404Exception;

final class ElasticProductIndex implements ProductSearchInterface
{
    private const INDEX = 'catalog_products_v1';
    private Client $client;
    private int $indexVerifiedUntil = 0;
    public function __construct(array $elasticConfig, private readonly ProductListingCache $listings) { $this->client = ClientBuilder::fromConfig($elasticConfig, true); }

    public function ensureIndex(bool $allowCached = false): void
    {
        if ($allowCached && hrtime(true) < $this->indexVerifiedUntil) { return; }
        if ($this->client->indices()->exists(['index' => self::INDEX])) {
            $this->indexVerifiedUntil = hrtime(true) + 60_000_000_000;
            return;
        }
        try {
            $this->client->indices()->create(['index' => self::INDEX, 'body' => [
                'settings' => ['number_of_shards'=>1,'number_of_replicas'=>0],
                'mappings' => ['properties' => [
                    'id'=>['type'=>'keyword'], 'name'=>['type'=>'text','fields'=>['raw'=>['type'=>'keyword']]],
                    'sku'=>['type'=>'keyword'], 'description'=>['type'=>'text'],
                    'currency'=>['type'=>'keyword'], 'status'=>['type'=>'keyword'],
                    'cents'=>['type'=>'long'], 'version'=>['type'=>'long'],
                ]],
            ]]);
        } catch (\Exception $e) {
            if (!$this->client->indices()->exists(['index' => self::INDEX])) { throw $e; }
        }
        $this->indexVerifiedUntil = hrtime(true) + 60_000_000_000;
    }

    public function put(array $row, bool $waitForRefresh = false): void
    {
        $this->ensureIndex();
        $row['version'] = (int) $row['version'];
        $row['cents'] = (int) $row['cents'];
        try {
            $this->client->index(['index'=>self::INDEX, 'id'=>$row['id'], 'body'=>$row,
                'version'=>$row['version'] + 1, 'version_type'=>'external_gte', 'refresh'=>$waitForRefresh ? 'wait_for' : 'false']);
        } catch (Conflict409Exception) {
            // An older document cannot overwrite a newer projection.
        }
    }

    /** Index a bounded maintenance batch; never acknowledge partial failures. */
    public function putBatch(array $rows): void
    {
        if ($rows === []) { return; }
        if (count($rows) > 250) {
            throw new \InvalidArgumentException('Catalog bulk batch exceeds 250 documents.');
        }
        $this->ensureIndex(true);
        $body = [];
        foreach ($rows as $row) {
            $row['version'] = (int) $row['version'];
            $row['cents'] = (int) $row['cents'];
            $body[] = ['index' => [
                '_index' => self::INDEX,
                '_id' => $row['id'],
                'version' => $row['version'] + 1,
                'version_type' => 'external_gte',
            ]];
            $body[] = $row;
        }
        $result = $this->client->bulk(['body' => $body, 'refresh' => 'false']);
        $items = $result['items'] ?? [];
        if (count($items) !== count($rows)) {
            throw new \RuntimeException('Incomplete Elasticsearch bulk response.');
        }
        foreach ($items as $item) {
            $status = (int) ($item['index']['status'] ?? 0);
            if ($status === 409) { continue; } // Preserve newer external versions.
            if ($status < 200 || $status >= 300 || isset($item['index']['error'])) {
                throw new \RuntimeException('Catalog bulk indexing failed (HTTP '.$status.').');
            }
        }
    }

    // Only IDs are consumed publicly; MySQL rechecks visibility and supplies current prices.
    public function publicCandidates(string $term): array
    {
        $result=$this->client->search(['index'=>self::INDEX,'client'=>['timeout'=>2,'connect_timeout'=>1],'body'=>[
            'size'=>1000,'track_total_hits'=>1001,'timeout'=>'1200ms','_source'=>false,
            'query'=>['bool'=>['filter'=>[['term'=>['status'=>'published']]],'should'=>[
                ['match_phrase'=>['name'=>['query'=>$term,'boost'=>10]]],
                ['multi_match'=>['query'=>$term,'fields'=>['name^5','description'],'fuzziness'=>'AUTO','prefix_length'=>1,'max_expansions'=>25,'operator'=>'and']],
                ['match_phrase_prefix'=>['name'=>['query'=>$term,'boost'=>3,'max_expansions'=>30]]],
                ['term'=>['sku'=>['value'=>strtoupper($term),'boost'=>8]]],
            ],'minimum_should_match'=>1]],
            'sort'=>[['_score'=>'desc'],['id'=>'asc']],
        ]]);
        if(($result['timed_out']??false)||($result['_shards']['failed']??0)>0)throw new \RuntimeException('Incomplete Elasticsearch response');
        return ['ids'=>array_column($result['hits']['hits'],'_id'),'truncated'=>(int)$result['hits']['total']['value']>1000||($result['hits']['total']['relation']??'eq')!=='eq'];
    }

    public function suggest(string $term):array
    {
        $result=$this->client->search(['index'=>self::INDEX,'client'=>['timeout'=>1.5,'connect_timeout'=>0.5],'body'=>[
            'size'=>8,'track_total_hits'=>false,'timeout'=>'800ms','_source'=>false,
            'query'=>['bool'=>['filter'=>[['term'=>['status'=>'published']]],'should'=>[
                ['match_phrase_prefix'=>['name'=>['query'=>$term,'boost'=>8,'max_expansions'=>20]]],
                ['match'=>['name'=>['query'=>$term,'operator'=>'and','fuzziness'=>'AUTO','prefix_length'=>1,'max_expansions'=>15]]],
                ['term'=>['sku'=>['value'=>strtoupper($term),'boost'=>10]]],
            ],'minimum_should_match'=>1]],'sort'=>[['_score'=>'desc'],['id'=>'asc']],
        ]]);
        if(($result['timed_out']??false)||($result['_shards']['failed']??0)>0)throw new \RuntimeException('Incomplete suggestions');
        return array_column($result['hits']['hits'],'_id');
    }

    public function reset(): void
    {
        $this->indexVerifiedUntil = 0;
        if ($this->client->indices()->exists(['index'=>self::INDEX])) { $this->client->indices()->delete(['index'=>self::INDEX]); }
        $this->ensureIndex();
    }

    public function refresh(): void { $this->client->indices()->refresh(['index'=>self::INDEX]); }

    public function search(SearchProductsQuery $query): array
    {
        return $this->listings->remember('elastic', ['term'=>$query->term,'filters'=>get_object_vars($query->filters)], fn(): array => $this->loadSearch($query));
    }

    private function loadSearch(SearchProductsQuery $query): array
    {
        $q = $query->filters;
        $body = $this->searchBody($query);
        try {
            $result = $this->client->search(['index'=>self::INDEX,'client'=>['timeout'=>3,'connect_timeout'=>1],'body'=>$body+['from'=>($q->page-1)*$q->limit,'size'=>$q->limit,'track_total_hits'=>true]]);
        } catch (Missing404Exception) {
            return ['items'=>[],'total'=>0,'page'=>$q->page,'limit'=>$q->limit];
        }
        if (($result['timed_out'] ?? false) || ($result['_shards']['failed'] ?? 0) > 0) { throw new \RuntimeException('Incomplete Elasticsearch response'); }
        return ['items'=>array_column($result['hits']['hits'],'_source'),'total'=>$result['hits']['total']['value'],'page'=>$q->page,'limit'=>$q->limit];
    }

    private function searchBody(SearchProductsQuery $query): array
    {
        $q = $query->filters;
        $filter = [];
        foreach (['status'=>$q->status,'currency'=>$q->currency] as $field=>$value) {
            if ($value !== null) { $filter[] = ['term'=>[$field=>$value]]; }
        }
        $range = array_filter(['gte'=>$q->minCents,'lte'=>$q->maxCents], static fn($v)=>$v !== null);
        if ($range) { $filter[] = ['range'=>['cents'=>$range]]; }
        if ($q->expression !== null) { $filter[] = ProductFilterExpression::elastic($q->expression); }
        $must = trim($query->term) === '' ? ['match_all'=>(object) []] : ['multi_match'=>['query'=>$query->term,'fields'=>['name^3','description','sku^2'],'type'=>'best_fields']];
        $sort = match ($q->sort) { 'price_asc'=>[['cents'=>'asc'],['id'=>'asc']], 'price_desc'=>[['cents'=>'desc'],['id'=>'asc']], 'name_desc'=>[['name.raw'=>'desc'],['id'=>'asc']], 'name'=>[['name.raw'=>'asc'],['id'=>'asc']], default=>[['_score'=>'desc'],['name.raw'=>'asc'],['id'=>'asc']] };
        return ['timeout'=>'2s','_source'=>['id','name','sku','currency','status','cents','version'],
            'query'=>['bool'=>['must'=>[$must],'filter'=>$filter]],'sort'=>$sort];
    }

    /** Cursor searches deliberately bypass the listing cache. */
    public function cursorPage(SearchProductsQuery $query, ?string $pit, ?array $after): array
    {
        $limit = $query->filters->limit;
        $pit ??= $this->client->openPointInTime(['index'=>self::INDEX,'keep_alive'=>'1m'])['id'];
        $body = $this->searchBody($query);
        $body['pit'] = ['id'=>$pit,'keep_alive'=>'1m'];
        $body['size'] = $limit + 1;
        $body['track_total_hits'] = false;
        if ($after !== null) { $body['search_after'] = $after; }
        try {
            $result = $this->client->search(['client'=>['timeout'=>3,'connect_timeout'=>1],'body'=>$body]);
            $pit = $result['pit_id'] ?? $pit;
            if (($result['timed_out'] ?? false) || ($result['_shards']['failed'] ?? 0) > 0) {
                throw new \RuntimeException('Incomplete Elasticsearch response');
            }
            $hits = $result['hits']['hits'];
            $hasNext = count($hits) > $limit;
            $hits = array_slice($hits,0,$limit);
            if (!$hasNext) { $this->closeCursor($pit); }
            return ['items'=>array_column($hits,'_source'),'limit'=>$limit,'hasNext'=>$hasNext,
                'pit'=>$hasNext?$pit:null,'after'=>$hasNext?$hits[count($hits)-1]['sort']:null];
        } catch (\Throwable $e) {
            $this->closeCursor($pit);
            throw $e;
        }
    }

    /** Release an abandoned export cursor; expiry remains the fallback. */
    public function closeCursor(string $pit): void
    {
        try { $this->client->closePointInTime(['body'=>['id'=>$pit]]); }
        catch (\Exception) { /* Elasticsearch expires abandoned contexts after one minute. */ }
    }
}
