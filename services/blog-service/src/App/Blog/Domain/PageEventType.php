<?php
declare(strict_types=1);

namespace App\Blog\Domain;

enum PageEventType: string
{
    case ReviewRequested = 'review_requested';
    case ReviewApproved = 'review_approved';
    case ReviewRejected = 'review_rejected';
    case DraftSaved = 'draft_saved';
    case Published = 'published';
    case Unpublished = 'unpublished';
    case Archived = 'archived';
    case DraftRestored = 'draft_restored';
}
