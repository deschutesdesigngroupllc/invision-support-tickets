<?php

namespace IPS\support\modules\admin\system;

use IPS\Dispatcher;
use IPS\Node\Controller;
use IPS\support\Department;

use function defined;

if (! defined('\IPS\SUITE_UNIQUE_KEY')) {
    header(($_SERVER['SERVER_PROTOCOL'] ?? 'HTTP/1.0').' 403 Forbidden');
    exit;
}

class departments extends Controller
{
    public static bool $csrfProtected = true;

    protected string $nodeClass = Department::class;

    public function execute(): void
    {
        Dispatcher::i()->checkAcpPermission('departments_manage');

        parent::execute();
    }
}
