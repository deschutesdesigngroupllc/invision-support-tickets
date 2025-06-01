<?php

namespace IPS\support\sources\Actions;

use Exception;
use IPS\Settings;
use IPS\support\sources\Enums\TicketStatus;
use IPS\support\Ticket;

class CreateTicket
{
    /**
     * @throws Exception
     */
    public static function handle(array $data): Ticket
    {
        $ticket = new Ticket;
        $ticket->subject = data_get($data, 'subject');
        $ticket->content = data_get($data, 'content');
        $ticket->member_id = data_get($data, 'member_id');
        $ticket->department = data_get($data, 'department_id') ?? Settings::i()->support_tickets_default_department ?? null;
        $ticket->priority = data_get($data, 'priority_id') ?? Settings::i()->support_tickets_default_priority ?? null;
        $ticket->severity = data_get($data, 'severity_id') ?? Settings::i()->support_tickets_default_severity ?? null;
        $ticket->purchase_ids = data_get($data, 'purchase_ids');
        $ticket->status = TicketStatus::NEW->value;
        $ticket->save();

        return $ticket;
    }
}
