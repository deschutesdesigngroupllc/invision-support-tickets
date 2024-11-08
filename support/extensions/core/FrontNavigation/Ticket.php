<?php

namespace IPS\support\extensions\core\FrontNavigation;

use Illuminate\Http\Client\ConnectionException;
use IPS\core\FrontNavigation\FrontNavigationAbstract;
use IPS\Dispatcher;
use IPS\Http\Url;
use IPS\Member;
use IPS\Member as MemberClass;
use IPS\support\License;
use IPS\support\Ticket as TicketModel;

use function defined;

if (! defined('\IPS\SUITE_UNIQUE_KEY')) {
    header(($_SERVER['SERVER_PROTOCOL'] ?? 'HTTP/1.0').' 403 Forbidden');
    exit;
}

class Ticket extends FrontNavigationAbstract
{
    public string $defaultIcon = 'headset';

    public static function typeTitle(): string
    {
        return MemberClass::loggedIn()->language()->addToStack('frontnavigation_support');
    }

    /**
     * @throws ConnectionException
     */
    public static function isEnabled(): bool
    {
        $license = new License;
        if (! $license->active()) {
            return false;
        }

        if (! Member::loggedIn()->member_id) {
            return false;
        }

        return true;
    }

    public function canAccessContent(): bool
    {
        if (! Member::loggedIn()->member_id) {
            return false;
        }

        return true;
    }

    public function title(): string
    {
        return MemberClass::loggedIn()->language()->addToStack('frontnavigation_support');
    }

    public function link(): Url
    {
        return TicketModel::viewUrl();
    }

    public function active(): bool
    {
        return Dispatcher::i()->application->directory === 'support';
    }

    public function children(bool $noStore = false): ?array
    {
        return null;
    }
}
