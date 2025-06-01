<?php

namespace IPS\support\modules\admin\system;

use IPS\Dispatcher;
use IPS\Node\Controller;
use IPS\support\Severity;

use function defined;

if (! defined('\IPS\SUITE_UNIQUE_KEY')) {
    header(($_SERVER['SERVER_PROTOCOL'] ?? 'HTTP/1.0').' 403 Forbidden');
    exit;
}

class severities extends Controller
{
    public static bool $csrfProtected = true;

    protected string $nodeClass = Severity::class;

    public function execute(): void
    {
        Dispatcher::i()->checkAcpPermission('severities_manage');

        parent::execute();
    }
}
