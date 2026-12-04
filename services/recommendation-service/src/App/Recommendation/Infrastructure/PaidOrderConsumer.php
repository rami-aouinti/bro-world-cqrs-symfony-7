<?php
declare(strict_types=1);
namespace App\Recommendation\Infrastructure;

use App\Recommendation\Domain\CoPurchasePairs;
use App\Recommendation\Domain\PaidProductUnits;
use App\Shared\Contract\Reporting\CommerceReported;
use App\Shared\Infrastructure\Enterprise\TransactionalInbox;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;

#[AsMessageHandler(bus: 'messenger.bus.event.async', fromTransport: 'recommendation_paid_orders')]
final readonly class PaidOrderConsumer
{
    public function __construct(private Connection $db, private TransactionalInbox $inbox) {}

    public function __invoke(CommerceReported $event): void
    {
        if ($event->type!==CommerceReported::ORDER || !Uuid::isValid($event->id) || $event->amountMinor<0) {
            throw new UnrecoverableMessageHandlingException('Invalid paid order');
        }
        try {
            $pairs=CoPurchasePairs::fromLines($event->lines);
            $units=PaidProductUnits::fromLines($event->lines);
        } catch (\InvalidArgumentException $e) {
            throw new UnrecoverableMessageHandlingException('Invalid paid order lines',0,$e);
        }
        $id=Uuid::uuid5(Uuid::NAMESPACE_URL,'bro-world:recommendation:paid:'.strtolower($event->id))->toString();
        $fingerprint=hash('sha256',json_encode($pairs,JSON_THROW_ON_ERROR));
        $this->inbox->process($id,$fingerprint,function () use ($pairs): void {
            foreach ($pairs as [$a,$b]) {
                $this->db->executeStatement('INSERT INTO recommendation_copurchase (product_id,related_product_id,paid_orders) VALUES (?,?,1) ON DUPLICATE KEY UPDATE paid_orders=paid_orders+1',[$a,$b]);
            }
        });
        // Independent projection identity permits safe replay of historical orders.
        $salesId=Uuid::uuid5(Uuid::NAMESPACE_URL,'bro-world:recommendation:sales:'.strtolower($event->id))->toString();
        $this->inbox->process($salesId,hash('sha256',json_encode($units,JSON_THROW_ON_ERROR)),function () use ($units): void {
            foreach ($units as $product => $quantity) {
                $this->db->executeStatement('INSERT INTO recommendation_product_sales (product_id,units_sold,paid_orders) VALUES (?,?,1) ON DUPLICATE KEY UPDATE units_sold=units_sold+?,paid_orders=paid_orders+1',[$product,$quantity,$quantity]);
            }
        });
    }
}
