<?php
declare(strict_types=1);

namespace App\Notification\Domain;

enum SmsPurpose: string
{
    case Transactional = 'transactional';
    case Marketing = 'marketing';
}
