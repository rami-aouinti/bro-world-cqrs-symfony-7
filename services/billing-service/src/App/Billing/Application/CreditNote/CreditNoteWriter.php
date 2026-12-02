<?php

declare(strict_types=1);

namespace App\Billing\Application\CreditNote;

interface CreditNoteWriter
{
    public function issue(IssueCreditNote $command): void;
}
