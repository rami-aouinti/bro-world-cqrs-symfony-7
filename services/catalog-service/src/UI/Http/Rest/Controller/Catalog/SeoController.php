<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller\Catalog;
use App\Catalog\Application\Content\ProductSeo;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
final readonly class SeoController {
 public function __construct(private Connection $db){}
 #[Route('/catalog/public/sitemap.xml',methods:['GET'])]
 public function sitemap():Response{
  $origin=ProductSeo::origin();$xml='<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
  $escape=static fn(string $v)=>htmlspecialchars($v,ENT_XML1|ENT_QUOTES,'UTF-8');
  $xml.='<url><loc>'.$escape($origin.'/').'</loc></url>';
  foreach($this->db->iterateAssociative("SELECT id,name FROM catalog_products WHERE status='published' ORDER BY id LIMIT 49999") as $p)$xml.='<url><loc>'.$escape($origin.ProductSeo::path($p['id'],$p['name'])).'</loc></url>';
  return new Response($xml.'</urlset>',200,['Content-Type'=>'application/xml; charset=UTF-8','Cache-Control'=>'public, max-age=60']);
 }
 #[Route('/catalog/public/robots.txt',methods:['GET'])]
 public function robots():Response{
  $origin=ProductSeo::origin();
  $body="User-agent: *\nDisallow: /admin/\nDisallow: /checkout\nDisallow: /cart\nDisallow: /orders\nDisallow: /api/\nSitemap: ".$origin."/sitemap.xml\n";
  return new Response($body,200,['Content-Type'=>'text/plain; charset=UTF-8','Cache-Control'=>'public, max-age=300']);
 }
}
