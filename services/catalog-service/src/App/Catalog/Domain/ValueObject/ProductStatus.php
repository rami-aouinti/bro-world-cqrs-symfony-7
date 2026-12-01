<?php

declare(strict_types=1);

namespace App\Catalog\Domain\ValueObject;

enum ProductStatus: string
{
    case Draft = 'draft';
    case InReview = 'in_review';
    case Approved = 'approved';
    case Suspended = 'suspended';
    case Published = 'published';
    case Archived = 'archived';
}
