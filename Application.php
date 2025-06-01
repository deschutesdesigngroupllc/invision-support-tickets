<?php

namespace IPS\support;

use Illuminate\Support\Arr;
use IPS\Application as SystemApplication;
use IPS\Db;
use IPS\Member;
use IPS\support\sources\Enums\TicketStatus;

require 'vendor/autoload.php';

class Application extends SystemApplication
{
    public function acpMenuNumber(string $queryString): int
    {
        if ($queryString === 'app=support&module=system&controller=tickets') {
            $where = [[Db::i()->findInSet('support_tickets_status', [TicketStatus::OPEN->value, TicketStatus::NEW->value])]];

            if (! Member::loggedIn()->hasAcpRestriction('support', 'tickets', 'tickets_all')) {
                $groups = Member::loggedIn()->groups ?? [];

                $departments = collect(Department::roots(
                    where: [Db::i()->findInSet('support_tickets_departments_groups', Arr::wrap($groups))]
                ))->keys()->toArray();

                $where[] = [Db::i()->in('support_tickets_department', Arr::wrap($departments))];
            }

            return Ticket::countWhere(
                where: $where
            );
        }

        return parent::acpMenuNumber($queryString);
    }

    protected function get__icon(): string
    {
        return 'headset';
    }
}
