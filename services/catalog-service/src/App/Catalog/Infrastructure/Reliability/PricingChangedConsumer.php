<?php
declare(strict_types=1);
namespace App\Catalog\Infrastructure\Reliability;
use App\Catalog\Domain\Event\PricingChanged;
use App\Catalog\Infrastructure\ReadModel\{ProductListingCache,SearchCandidateCache};
use Doctrine\DBAL\Connection;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
#[AsMessageHandler(bus:'messenger.bus.event.async',fromTransport:'pricing_events')]
final readonly class PricingChangedConsumer
{
 public function __construct(private Connection $db,private ProductListingCache $listings,private SearchCandidateCache $candidates){}
 public function __invoke(PricingChanged $event):void
 {
  $this->db->transactional(function()use($event):void{
   try{$this->db->executeStatement('INSERT INTO catalog_pricing_inbox(event_id,processed_at) VALUES(?,UTC_TIMESTAMP(6))',[$event->eventId]);}
   catch(\Doctrine\DBAL\Exception\UniqueConstraintViolationException){return;}
   // Public search uses live SQL prices; ES remains a base-price index.
   $this->listings->invalidate('sql');$this->listings->invalidate('elastic');$this->candidates->invalidate();
  });
 }
}
