<?php
declare(strict_types=1);
namespace App\Shared\Contract\Enterprise;
final readonly class RecordChanged
{
    public function __construct(public string $eventId, public string $service, public string $recordId, public int $version, public string $status, public string $occurredAt) {}
    public function routingKey(): string { return 'enterprise.'.$this->service.'.record_changed.v1'; }
}
