<?php

declare(strict_types=1);

namespace App\Notification\Domain;

enum FailureCategory: string
{
    case InvalidPayload = 'invalid_payload';
    case ConsentDenied = 'consent_denied';
    case ConsentUnavailable = 'consent_unavailable';
    case DeliveryError = 'delivery_error';
    case LeaseExhausted = 'lease_exhausted';
    case ProviderOutcomeUnknown = 'provider_outcome_unknown';
    case ProviderRejected = 'provider_rejected';
    case DeliveryModeBlocked = 'delivery_mode_blocked';
    case Unknown = 'unknown';
}
