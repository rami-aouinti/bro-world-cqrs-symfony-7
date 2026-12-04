<?php
declare(strict_types=1);
namespace App\Homepage\Application;
use App\Shared\Application\Query\QueryHandlerInterface;
use App\Homepage\Infrastructure\{LayoutRepository,CommerceReader};
use App\Homepage\Domain\Layout;
final readonly class ReadHomepageHandler implements QueryHandlerInterface {
 public function __construct(private LayoutRepository $layouts,private CommerceReader $commerce){}
 public function __invoke(ReadHomepage $query):array {
  $layout=$this->layouts->read()['published']??['slides'=>require dirname(__DIR__,4).'/config/slides.php','sections'=>Layout::SECTIONS];
  $layout['slides']=Layout::visibleSlides($layout['slides'],new \DateTimeImmutable('now'));
  $products=in_array('featured',$layout['sections'],true)?$this->commerce->read('/api/catalog/public/products?limit=10'):[];
  $campaigns=in_array('campaigns',$layout['sections'],true)?$this->commerce->read('/api/marketing/public/campaigns'):[];
  $new=in_array('new_arrivals',$layout['sections'],true)?$this->commerce->read('/api/catalog/public/products/new-arrivals'):[];
  return $layout+['products'=>$products??[],'campaigns'=>$campaigns??[],'new_arrivals'=>$new??[],'degraded'=>$products===null||$campaigns===null||$new===null];
 }
}
