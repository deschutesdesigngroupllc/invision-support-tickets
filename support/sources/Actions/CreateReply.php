<?php

namespace IPS\support\sources\Actions;

use Exception;
use IPS\support\Reply;
use IPS\support\sources\Enums\TicketStatus;
use IPS\support\Ticket;

class CreateReply
{
    /**
     * @throws Exception
     */
    public static function handle(Ticket $ticket, array $data): Reply
    {
        $ticket->status = TicketStatus::OPEN->value;
        $ticket->save();

        $reply = new Reply;
        $reply->content = data_get($data, 'content');
        $reply->ticket_id = $ticket->id;
        $reply->member_id = data_get($data, 'member_id');
        $reply->automated = data_get($data, 'automated', 0);
        $reply->save();

        return $reply;
    }
}
