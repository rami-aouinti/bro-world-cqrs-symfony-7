<?php
declare(strict_types=1);

namespace UI\Http\Rest\Controller\Catalog;

use App\Catalog\Application\Query\{ProductPageQuery, SearchProductsQuery};
use App\Catalog\Infrastructure\ReadModel\{ElasticProductIndex,ProductReadRepository};
use BroWorld\Core\Security\TokenUser;
use Elasticsearch\Common\Exceptions\Missing404Exception;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\{JsonResponse, Request};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\{CurrentUser, IsGranted};

#[IsGranted('ROLE_PLATFORM_ADMIN')]
final readonly class ProductCursorController
{
    public function __construct(private ElasticProductIndex $index, private ProductReadRepository $sql, #[Autowire('%kernel.secret%')] private string $secret) {}

    #[Route('/catalog/products/cursor', methods: ['POST'])]
    public function page(Request $request, #[CurrentUser] TokenUser $user): JsonResponse
    {
        $headers = ['Cache-Control'=>'private, no-store'];
        try {
            $data = $request->toArray();
            $term = $data['q'] ?? '';
            $source = $data['source'] ?? 'elastic';
            if (!in_array($source,['sql','elastic'],true) || ($source==='sql' && $term!=='')) { throw new \InvalidArgumentException('Invalid cursor source or search term'); }
            $limit = $data['limit'] ?? 25;
            $sort = $data['sort'] ?? 'name';
            $status = $data['status'] ?? null;
            $currency = $data['currency'] ?? null;
            $min = $data['minCents'] ?? null;
            $max = $data['maxCents'] ?? null;
            if (!is_string($term) || !is_int($limit) || !is_string($sort)
                || ($status !== null && !is_string($status)) || ($currency !== null && !is_string($currency))
                || ($min !== null && !is_int($min)) || ($max !== null && !is_int($max))) {
                throw new \InvalidArgumentException('Invalid filter types');
            }
            $expression = $data['expression'] ?? null;
            if ($expression !== null && !is_array($expression)) { throw new \InvalidArgumentException('Invalid expression'); }
            $query = new SearchProductsQuery($term,new ProductPageQuery(1,$limit,$status,$currency,$min,$max,$sort,$expression));
            $binding = hash('sha256',json_encode([$user->issuer,$user->subject,$source,$term,get_object_vars($query->filters)],JSON_THROW_ON_ERROR));
            $pit = null; $after = null;
            if (isset($data['cursor'])) {
                $cursor = $data['cursor'];
                if (!is_string($cursor) || strlen($cursor)>16384) { throw new \InvalidArgumentException('Invalid cursor'); }
                $parts = explode('.',$cursor);
                if (count($parts)!==2 || !hash_equals(hash_hmac('sha256',$parts[0],$this->secret),$parts[1])) {
                    throw new \InvalidArgumentException('Invalid cursor signature');
                }
                $raw = base64_decode(strtr($parts[0],'-_','+/'),true);
                $state = $raw===false?null:json_decode($raw,true,16,JSON_THROW_ON_ERROR);
                if (!is_array($state) || ($state['binding']??null)!==$binding || !is_int($state['exp']??null)
                    || ($source==='elastic'&&!is_string($state['pit']??null)) || !is_array($state['after']??null)) {
                    throw new \InvalidArgumentException('Invalid cursor context');
                }
                if ($state['exp']<time()) { return new JsonResponse(['error'=>'Search cursor expired; restart search'],410,$headers); }
                $pit=$state['pit'];$after=$state['after'];
            }
            $result=$source==='sql'?$this->sql->cursorPage($query->filters,$after):$this->index->cursorPage($query,$pit,$after);
            $next=null;
            if ($result['hasNext']) {
                $payload=rtrim(strtr(base64_encode(json_encode(['binding'=>$binding,'exp'=>time()+($source==='sql'?900:55),'pit'=>$result['pit'],'after'=>$result['after']],JSON_THROW_ON_ERROR)),'+/','-_'),'=');
                $next=$payload.'.'.hash_hmac('sha256',$payload,$this->secret);
            }
            return new JsonResponse(['items'=>$result['items'],'limit'=>$limit,'hasNext'=>$result['hasNext'],'nextCursor'=>$next],200,$headers);
        } catch (Missing404Exception) {
            return new JsonResponse(['error'=>'Search context unavailable; restart search'],410,$headers);
        } catch (\InvalidArgumentException|\JsonException) {
            return new JsonResponse(['error'=>'Invalid search filters or cursor'],400,$headers);
        }
    }
}
