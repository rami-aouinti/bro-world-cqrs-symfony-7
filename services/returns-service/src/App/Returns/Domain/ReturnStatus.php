<?php

declare(strict_types=1);

namespace App\Returns\Domain;

enum ReturnStatus: string
{
    case Requested = 'requested';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Inspected = 'inspected';
}
