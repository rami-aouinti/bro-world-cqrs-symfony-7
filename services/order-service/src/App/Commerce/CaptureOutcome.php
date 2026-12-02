<?php
declare(strict_types=1);

namespace App\Commerce;

enum CaptureOutcome
{
    case Captured;
    case TerminalUncaptured;
    case Unknown;

    public static function classify(array $payment, int $cents, string $currency): self
    {
        if (($payment['currency'] ?? null) !== $currency || (int) ($payment['cents'] ?? -1) !== $cents) {
            return self::Unknown;
        }
        $captured = (int) ($payment['captured_cents'] ?? -1);
        $status = $payment['status'] ?? '';
        if ($status === 'captured' && $captured === $cents) {
            return self::Captured;
        }
        if ($captured === 0 && in_array($status, ['cancelled', 'declined'], true)) {
            return self::TerminalUncaptured;
        }

        return self::Unknown;
    }
}
