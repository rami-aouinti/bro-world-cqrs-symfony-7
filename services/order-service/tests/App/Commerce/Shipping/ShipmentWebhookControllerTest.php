<?php
declare(strict_types=1);

namespace Tests\App\Commerce\Shipping;

use App\Commerce\Shipping\ShipmentTransitionPolicy;
use App\Commerce\Shipping\Messaging\ShipmentEventInboxHandler;
use App\Commerce\Shipping\Messaging\ShipmentEventReceived;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;
use Symfony\Component\Messenger\MessageBusInterface;
use UI\Http\Rest\Controller\ShipmentWebhookController;

final class ShipmentWebhookControllerTest extends TestCase
{
    public function testUnknownProviderIsRejectedBeforeAnyPersistence(): void
    {
        $db = $this->createMock(Connection::class);
        $bus = $this->createMock(MessageBusInterface::class);
        $controller = new ShipmentWebhookController($db, $bus, 'test-secret');

        $response = $controller->receive('unknown', new Request());

        self::assertSame(404, $response->getStatusCode());
    }

    public function testWebhookIsUnavailableWhenSigningSecretIsNotConfigured(): void
    {
        $db = $this->createMock(Connection::class);
        $bus = $this->createMock(MessageBusInterface::class);
        $controller = new ShipmentWebhookController($db, $bus, '');

        $response = $controller->receive('dhl', new Request());

        self::assertSame(503, $response->getStatusCode());
    }

    public function testInvalidSignatureIsRejectedBeforePayloadProcessing(): void
    {
        $db = $this->createMock(Connection::class);
        $db->expects(self::never())->method('transactional');
        $bus = $this->createMock(MessageBusInterface::class);
        $bus->expects(self::never())->method('dispatch');
        $controller = new ShipmentWebhookController($db, $bus, 'test-secret');

        $request = Request::create('/api/webhooks/shipping/dhl', 'POST', server: [
            'HTTP_X_SHIPPING_SIGNATURE' => 'sha256=invalid',
        ], content: '{"event_id":"not-used"}');

        $response = $controller->receive('dhl', $request);

        self::assertSame(401, $response->getStatusCode());
    }

    public function testInvalidShipmentMessageIdentifierIsRejected(): void
    {
        $db = $this->createMock(Connection::class);
        $db->expects(self::never())->method('transactional');
        $bus = $this->createMock(MessageBusInterface::class);
        $handler = new ShipmentEventInboxHandler($db, new ShipmentTransitionPolicy(), $bus);

        $this->expectException(UnrecoverableMessageHandlingException::class);
        $handler(new ShipmentEventReceived('not-a-uuid'));
    }
}
