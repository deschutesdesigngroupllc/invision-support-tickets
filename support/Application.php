<?php

namespace IPS\support;

use IPS\Application as SystemApplication;
use IPS\Db;
use IPS\support\sources\Enums\TicketStatus;

require 'vendor/autoload.php';

class Application extends SystemApplication
{
    public function acpMenuNumber(string $queryString): int
    {
        if ($queryString === 'app=support&module=system&controller=tickets') {
            return Ticket::countWhere(
                where: [Db::i()->findInSet('support_tickets_status', [TicketStatus::OPEN->value, TicketStatus::NEW->value])]
            );
        }

        return parent::acpMenuNumber($queryString);
    }

    protected function get__icon(): string
    {
        return 'headset';
    }
}
