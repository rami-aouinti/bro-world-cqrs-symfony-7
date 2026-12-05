<?php
declare(strict_types=1);
namespace App\Catalog\Application\Taxonomy;
use App\Catalog\Domain\TaxonomyRules;
use App\Catalog\Infrastructure\Repository\TaxonomyStore;
final readonly class ManageTaxonomy {
 public function __construct(private TaxonomyStore $store){}
 public function save(string $type,?string $id,array $input):array{return $this->store->save($type,$id,TaxonomyRules::details($input,$type==='categories'));}
 public function list(string $type,bool $public=false):array{return $this->store->list($type,$public);}
 public function page(string $type,int $page,int $limit,string $term,?bool $active,string $sort):array{return $this->store->page($type,$page,$limit,$term,$active,$sort);}
 public function assign(string $id,array $input):array{$c=$input['category_ids']??null;$b=$input['brand_id']??null;if(!is_array($c)||($b!==null&&!is_string($b)))throw new \InvalidArgumentException('Invalid assignments');return $this->store->assign($id,$c,$b);}
 public function addCategories(string $id,array $slugs):array{return $this->store->addCategories($id,$slugs);}
 public function assignments(string $id):array{return $this->store->assignments($id);}
}
