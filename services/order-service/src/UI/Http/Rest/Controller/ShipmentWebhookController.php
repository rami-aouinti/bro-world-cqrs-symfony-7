<?php
declare(strict_types=1);

namespace UI\Http\Rest\Controller;

use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final readonly class ShipmentWebhookController
{
    private const PROVIDERS = [
        'dhl' => 'DHL',
        'dpd' => 'DPD',
        'ups' => 'UPS',
        'gls' => 'GLS',
        'hermes' => 'Hermes',
    ];

    public function __construct(
        private Connection $db,
        private string $webhookSecret,
    ) {
    }

    #[Route('/webhooks/shipping/{provider}', methods: ['POST'])]
    public function receive(string $provider, Request $request): JsonResponse
    {
        $provider = strtolower(trim($provider));
        if (!isset(self::PROVIDERS[$provider])) {
            return new JsonResponse(['error' => 'Unsupported shipping provider'], 404);
        }
        if ($this->webhookSecret === '') {
            return new JsonResponse(['error' => 'Shipment webhook integration is not configured'], 503);
        }

        $raw = $request->getContent();
        if (strlen($raw) > 16384) {
            return new JsonResponse(['error' => 'Webhook payload is too large'], 413);
        }
        $signature = trim((string) $request->headers->get('X-Shipping-Signature', ''));
        if (str_starts_with($signature, 'sha256=')) {
            $signature = substr($signature, 7);
        }
        $expected = hash_hmac('sha256', $raw, $this->webhookSecret);
        if ($signature === '' || !hash_equals($expected, $signature)) {
            return new JsonResponse(['error' => 'Invalid webhook signature'], 401);
        }

        try {
            $data = json_decode($raw, true, 32, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return new JsonResponse(['error' => 'Invalid JSON payload'], 400);
        }
        if (!is_array($data)
            || !is_string($data['event_id'] ?? null)
            || trim($data['event_id']) === ''
            || strlen($data['event_id']) > 160
            || !is_string($data['order_id'] ?? null)
            || !Uuid::isValid($data['order_id'])
            || !in_array($data['event_type'] ?? null, ['shipment.preparing', 'shipment.shipped', 'shipment.delivered'], true)
            || !is_string($data['occurred_at'] ?? null)
            || !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:\d{2})$/', $data['occurred_at'])
            || (isset($data['tracking_number']) && (!is_string($data['tracking_number']) || trim($data['tracking_number']) === '' || strlen($data['tracking_number']) > 120))
            || (($data['event_type'] ?? null) === 'shipment.shipped' && (!is_string($data['tracking_number'] ?? null) || trim($data['tracking_number']) === '' || strlen($data['tracking_number']) > 120))
        ) {
            return new JsonResponse(['error' => 'Invalid shipment event payload'], 400);
        }

        try {
            $occurredAt = new \DateTimeImmutable($data['occurred_at']);
        } catch (\Throwable) {
            return new JsonResponse(['error' => 'Invalid event timestamp'], 400);
        }
        if ($occurredAt > new \DateTimeImmutable('+5 minutes', new \DateTimeZone('UTC'))) {
            return new JsonResponse(['error' => 'Event timestamp is too far in the future'], 400);
        }

        $payload = [
            'event_id' => trim($data['event_id']),
            'order_id' => strtolower($data['order_id']),
            'event_type' => $data['event_type'],
            'occurred_at' => $occurredAt->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s.uP'),
            'carrier' => self::PROVIDERS[$provider],
            'tracking_number' => isset($data['tracking_number']) ? trim($data['tracking_number']) : null,
        ];
        $json = json_encode($payload, JSON_THROW_ON_ERROR);
        $hash = hash('sha256', $json);
        $eventId = Uuid::uuid4()->toString();
        $receivedAt = (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format('Y-m-d H:i:s.u');

        try {
            $stored = $this->db->transactional(function () use ($provider, $payload, $json, $hash, $eventId, $receivedAt): array {
                $this->db->executeStatement(
                    "INSERT INTO order_shipment_events
                     (id,order_id,source,external_event_id,event_type,occurred_at,received_at,payload_hash,payload,processing_status)
                     VALUES(?,?,?,?,?,?,?,?,?,'pending')
                     ON DUPLICATE KEY UPDATE external_event_id=VALUES(external_event_id)",
                    [
                        $eventId,
                        $payload['order_id'],
                        $provider,
                        $payload['event_id'],
                        $payload['event_type'],
                        (new \DateTimeImmutable($payload['occurred_at']))->format('Y-m-d H:i:s.u'),
                        $receivedAt,
                        $hash,
                        $json,
                    ]
                );
                $stored = $this->db->fetchAssociative(
                    'SELECT id,payload_hash,processing_status FROM order_shipment_events WHERE source=? AND external_event_id=?',
                    [$provider, $payload['event_id']]
                ) ?: [];

                if ($stored && hash_equals((string) $stored['payload_hash'], $hash)
                    && in_array($stored['processing_status'], ['pending', 'deferred'], true)) {
                    $this->db->executeStatement(
                        'INSERT INTO order_shipment_outbox (event_id, created_at)
                         VALUES (?, ?)
                         ON DUPLICATE KEY UPDATE event_id = VALUES(event_id)',
                        [$stored['id'], $receivedAt]
                    );
                }

                return $stored;
            });

            if (!$stored || !hash_equals((string) $stored['payload_hash'], $hash)) {
                return new JsonResponse(['error' => 'Conflicting event identifier'], 409);
            }
            return new JsonResponse([
                'accepted' => true,
                'event_id' => $stored['id'],
                'status' => $stored['processing_status'],
            ], 202);
        } catch (\Throwable) {
            return new JsonResponse(['error' => 'Shipment event could not be queued; retry with the same event identifier'], 503);
        }
    }
}
