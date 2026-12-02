<?php
declare(strict_types=1);

namespace Tests\App\Commerce\Shipping;

use App\Commerce\Shipping\Messaging\ShipmentEventInboxHandler;
use App\Commerce\Shipping\Messaging\ShipmentEventReceived;
use UI\Http\Rest\Controller\ShipmentWebhookController;
use Symfony\Component\HttpFoundation\Request;
use RuntimeException;
use App\Commerce\Shipping\Application\ShipmentOutboxRelay;
use App\Commerce\Shipping\ShipmentTransitionPolicy;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Transport\Sender\SenderInterface;

final class ShipmentEventInboxHandlerIntegrationTest extends TestCase
{
    private ?Connection $db = null;

    protected function setUp(): void
    {
        $url = getenv('SHIPMENT_TEST_DATABASE_URL');
        if (!is_string($url) || $url === '') {
            self::markTestSkipped('SHIPMENT_TEST_DATABASE_URL is not configured');
        }

        $this->db = DriverManager::getConnection(['url' => $url]);
        $this->db->executeStatement('CREATE TEMPORARY TABLE shop_orders (
            id CHAR(36) NOT NULL PRIMARY KEY,
            status VARCHAR(16) NOT NULL,
            shipment_status VARCHAR(24) DEFAULT NULL,
            carrier VARCHAR(80) DEFAULT NULL,
            tracking_number VARCHAR(120) DEFAULT NULL,
            shipped_at DATETIME(6) DEFAULT NULL,
            delivered_at DATETIME(6) DEFAULT NULL
        ) ENGINE=InnoDB');
        $this->db->executeStatement('CREATE TEMPORARY TABLE order_shipment_events (
            id CHAR(36) NOT NULL PRIMARY KEY,
            order_id CHAR(36) NOT NULL,
            source VARCHAR(24) NOT NULL,
            external_event_id VARCHAR(160) DEFAULT NULL,
            event_type VARCHAR(48) NOT NULL,
            occurred_at DATETIME(6) NOT NULL,
            received_at DATETIME(6) NOT NULL,
            payload_hash CHAR(64) NOT NULL,
            payload JSON NOT NULL,
            processing_status VARCHAR(16) NOT NULL,
            processed_at DATETIME DEFAULT NULL,
            processing_error VARCHAR(255) DEFAULT NULL,
            UNIQUE INDEX order_shipment_event_external(source, external_event_id),
            INDEX order_shipment_event_order(order_id, occurred_at, received_at)
        ) ENGINE=InnoDB');
        $this->db->executeStatement('CREATE TEMPORARY TABLE order_shipment_outbox (
            event_id CHAR(36) NOT NULL PRIMARY KEY,
            created_at DATETIME(6) NOT NULL,
            published_at DATETIME(6) DEFAULT NULL,
            attempts INT UNSIGNED NOT NULL DEFAULT 0,
            last_error VARCHAR(255) DEFAULT NULL
        ) ENGINE=InnoDB');
        $this->db->executeStatement('CREATE TEMPORARY TABLE order_shipment_history (
            id BIGINT AUTO_INCREMENT PRIMARY KEY,
            order_id CHAR(36) NOT NULL,
            from_status VARCHAR(24) DEFAULT NULL,
            to_status VARCHAR(24) NOT NULL,
            carrier VARCHAR(80) DEFAULT NULL,
            tracking_number VARCHAR(120) DEFAULT NULL,
            actor_id VARCHAR(128) NOT NULL,
            created_at DATETIME(6) NOT NULL
        ) ENGINE=InnoDB');
    }

    protected function tearDown(): void
    {
        $this->db?->close();
    }

    public function testWebhookPersistsInboxAndOutboxAtomicallyAndDeduplicatesRetries(): void
    {
        $raw = json_encode([
            'event_id' => 'carrier-event-unique-001',
            'order_id' => 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa',
            'event_type' => 'shipment.preparing',
            'occurred_at' => '2026-12-01T10:00:00Z',
        ], JSON_THROW_ON_ERROR);
        $signature = hash_hmac('sha256', $raw, 'test-secret');
        $request = Request::create('/api/webhooks/shipping/dhl', 'POST', server: [
            'HTTP_X_SHIPPING_SIGNATURE' => $signature,
        ], content: $raw);
        $controller = new ShipmentWebhookController($this->db, 'test-secret');

        $first = $controller->receive('dhl', $request);
        self::assertSame(202, $first->getStatusCode());
        self::assertSame(1, (int) $this->db->fetchOne('SELECT COUNT(*) FROM order_shipment_events'));
        self::assertSame(1, (int) $this->db->fetchOne('SELECT COUNT(*) FROM order_shipment_outbox'));

        $retry = $controller->receive('dhl', $request);
        self::assertSame(202, $retry->getStatusCode());
        self::assertSame(1, (int) $this->db->fetchOne('SELECT COUNT(*) FROM order_shipment_events'));
        self::assertSame(1, (int) $this->db->fetchOne('SELECT COUNT(*) FROM order_shipment_outbox'));

        $conflictingPayload = json_encode([
            'event_id' => 'carrier-event-unique-001',
            'order_id' => 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa',
            'event_type' => 'shipment.shipped',
            'occurred_at' => '2026-12-01T10:00:00Z',
            'tracking_number' => 'TRACK-CHANGED',
        ], JSON_THROW_ON_ERROR);
        $conflictingRequest = Request::create('/api/webhooks/shipping/dhl', 'POST', server: [
            'HTTP_X_SHIPPING_SIGNATURE' => hash_hmac('sha256', $conflictingPayload, 'test-secret'),
        ], content: $conflictingPayload);

        self::assertSame(409, $controller->receive('dhl', $conflictingRequest)->getStatusCode());
        self::assertSame(1, (int) $this->db->fetchOne('SELECT COUNT(*) FROM order_shipment_outbox'));
    }

    public function testOutboxRelayPublishesAndMarksTheRow(): void
    {
        $eventId = 'dddddddd-dddd-4ddd-8ddd-dddddddddddd';
        $this->db->insert('order_shipment_outbox', [
            'event_id' => $eventId,
            'created_at' => '2026-12-02 10:00:03.000000',
        ]);

        $sender = $this->createMock(SenderInterface::class);
        $sender->expects(self::once())
            ->method('send')
            ->with(self::callback(static function (Envelope $envelope) use ($eventId): bool {
                return $envelope->getMessage() instanceof ShipmentEventReceived
                    && $envelope->getMessage()->eventId === $eventId;
            }))
            ->willReturnCallback(static fn (Envelope $envelope): Envelope => $envelope);

        $relay = new ShipmentOutboxRelay($this->db, $sender);

        self::assertTrue($relay->publishOne());
        self::assertNotNull($this->db->fetchOne(
            'SELECT published_at FROM order_shipment_outbox WHERE event_id = ?',
            [$eventId]
        ));
        self::assertSame(1, (int) $this->db->fetchOne(
            'SELECT attempts FROM order_shipment_outbox WHERE event_id = ?',
            [$eventId]
        ));
        self::assertFalse($relay->publishOne());
    }

    public function testFailedPublishLeavesOutboxRowPendingForRetry(): void
    {
        $eventId = 'eeeeeeee-eeee-4eee-8eee-eeeeeeeeeeee';
        $this->db->insert('order_shipment_outbox', [
            'event_id' => $eventId,
            'created_at' => '2026-12-02 10:00:03.000000',
        ]);

        $sender = $this->createMock(SenderInterface::class);
        $sender->expects(self::once())
            ->method('send')
            ->willThrowException(new RuntimeException('RabbitMQ unavailable'));

        $relay = new ShipmentOutboxRelay($this->db, $sender);

        try {
            $relay->publishOne();
            self::fail('The relay must surface transport failures');
        } catch (RuntimeException $exception) {
            self::assertSame('RabbitMQ unavailable', $exception->getMessage());
        }

        self::assertNull($this->db->fetchOne(
            'SELECT published_at FROM order_shipment_outbox WHERE event_id = ?',
            [$eventId]
        ));
        self::assertSame(1, (int) $this->db->fetchOne(
            'SELECT attempts FROM order_shipment_outbox WHERE event_id = ?',
            [$eventId]
        ));
        self::assertSame('RabbitMQ unavailable', $this->db->fetchOne(
            'SELECT last_error FROM order_shipment_outbox WHERE event_id = ?',
            [$eventId]
        ));
    }

    public function testOutOfOrderEventsAreDeferredThenAppliedWithMicrosecondPrecision(): void
    {
        $orderId = 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa';
        $preparingId = 'bbbbbbbb-bbbb-4bbb-8bbb-bbbbbbbbbbbb';
        $shippedId = 'cccccccc-cccc-4ccc-8ccc-cccccccccccc';
        $this->db->insert('shop_orders', ['id' => $orderId, 'status' => 'paid']);

        $this->insertEvent($shippedId, $orderId, 'shipment.shipped', '2026-12-02 10:00:02.654321', 'pending', [
            'carrier' => 'DHL',
            'tracking_number' => 'TRACK-123',
        ]);
        $this->insertEvent($preparingId, $orderId, 'shipment.preparing', '2026-12-02 10:00:01.123456', 'pending', [
            'carrier' => 'DHL',
            'tracking_number' => null,
        ]);

        $handler = new ShipmentEventInboxHandler($this->db, new ShipmentTransitionPolicy());

        $handler(new ShipmentEventReceived($shippedId));
        self::assertSame('deferred', $this->db->fetchOne('SELECT processing_status FROM order_shipment_events WHERE id = ?', [$shippedId]));

        $handler(new ShipmentEventReceived($preparingId));
        self::assertSame('applied', $this->db->fetchOne('SELECT processing_status FROM order_shipment_events WHERE id = ?', [$preparingId]));
        self::assertNull($this->db->fetchOne('SELECT published_at FROM order_shipment_outbox WHERE event_id = ?', [$shippedId]));

        // The outbox relay republishes the deferred event; process that delivery as the worker would.
        $handler(new ShipmentEventReceived($shippedId));

        $order = $this->db->fetchAssociative('SELECT * FROM shop_orders WHERE id = ?', [$orderId]);
        self::assertSame('shipped', $order['shipment_status']);
        self::assertSame('2026-12-02 10:00:02.654321', $order['shipped_at']);
        self::assertSame('applied', $this->db->fetchOne('SELECT processing_status FROM order_shipment_events WHERE id = ?', [$shippedId]));
        self::assertSame(2, (int) $this->db->fetchOne('SELECT COUNT(*) FROM order_shipment_history WHERE order_id = ?', [$orderId]));
    }

    private function insertEvent(string $id, string $orderId, string $type, string $occurredAt, string $status, array $payload): void
    {
        $this->db->insert('order_shipment_events', [
            'id' => $id,
            'order_id' => $orderId,
            'source' => 'dhl',
            'external_event_id' => $id,
            'event_type' => $type,
            'occurred_at' => $occurredAt,
            'received_at' => '2026-12-02 10:00:03.000000',
            'payload_hash' => hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR)),
            'payload' => json_encode($payload, JSON_THROW_ON_ERROR),
            'processing_status' => $status,
        ]);
        $this->db->insert('order_shipment_outbox', [
            'event_id' => $id,
            'created_at' => '2026-12-02 10:00:03.000000',
            'published_at' => '2026-12-02 10:00:04.000000',
        ]);
    }
}
