<?php
declare(strict_types=1);

namespace App\Configuration\Domain;

enum ConfigurationEventType: string
{
    case Imported = 'configuration_imported';
    case DraftSaved = 'configuration_draft_saved';
    case Published = 'configuration_published';
    case Restored = 'configuration_restored';
}
