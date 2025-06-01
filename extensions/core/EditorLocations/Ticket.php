<?php

namespace IPS\support\extensions\core\EditorLocations;

use IPS\Content as ContentClass;
use IPS\Extensions\EditorLocationsAbstract;
use IPS\Helpers\Form\Editor;
use IPS\Http\Url;
use IPS\Member as MemberClass;
use IPS\Node\Model;

use function defined;

if (! defined('\IPS\SUITE_UNIQUE_KEY')) {
    header(($_SERVER['SERVER_PROTOCOL'] ?? 'HTTP/1.0').' 403 Forbidden');
    exit;
}

class Ticket extends EditorLocationsAbstract
{
    public function canAttach(MemberClass $member, Editor $field): ?bool
    {
        return null;
    }

    public function attachmentPermissionCheck(MemberClass $member, ?int $id1, ?int $id2, ?string $id3, array $attachment, bool $viewOnly = false): bool
    {
        /* Make sure that you add a relevant permission check to prevent attachments being accessed via ID enumeration. */
        return true;
    }

    public function attachmentLookup(?int $id1 = null, ?int $id2 = null, ?string $id3 = null): Model|ContentClass|Url|MemberClass|null
    {
        return null;
        // return Url::internal( ... );
    }
}
