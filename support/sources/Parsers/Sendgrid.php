<?php

namespace IPS\support\sources\Parsers;

use Illuminate\Http\Request;
use Illuminate\Support\HigherOrderTapProxy;
use Illuminate\Support\Optional;
use IPS\Member;
use IPS\support\Reply;
use IPS\support\sources\Contracts\InboundEmailParserContract;
use IPS\support\sources\Enums\TicketStatus;
use IPS\support\Ticket;

class Sendgrid implements InboundEmailParserContract
{
    protected string $subject;

    protected string $content;

    protected Member|Optional $member;

    public static function handle(Request $request): InboundEmailParserContract|HigherOrderTapProxy
    {
        return tap(new static, function (Sendgrid $sendgrid) use ($request) {
            $sendgrid->subject = $request->input('subject', 'Unable to parse subject');
            $sendgrid->content = $request->input('text', 'Unable to parse body');
            $sendgrid->member = optional($request->input('from'), function (string $email) use ($sendgrid) {
                [$name, $email] = $sendgrid->parseFrom($email);

                $member = Member::load($email, 'email');

                if (blank($member->member_id)) {
                    $member = new Member;
                    $member->name = $name;
                    $member->email = $email;
                    $member->save();
                }

                return $member;
            });
        });
    }

    public function toReply(): Reply
    {
        $reply = new Reply;
        $reply->content = $this->content;
        $reply->member_id = $this->member->member_id;
        $reply->save();

        return $reply;
    }

    public function toTicket(): Ticket
    {
        $ticket = new Ticket;
        $ticket->subject = $this->subject;
        $ticket->content = $this->content;
        $ticket->member_id = $this->member->member_id;
        $ticket->status = TicketStatus::NEW->value;
        $ticket->save();

        return $ticket;
    }

    private function parseFrom(string $from): array
    {
        $pattern = '/^(?P<name>.+?)\s+(?P<email>[^\s]+)$/';

        if (preg_match($pattern, $from, $matches)) {
            return [trim(data_get($matches, 'name')), trim(data_get($matches, 'email'))];
        }

        return ['Inbound Support Email', 'support@support.com'];
    }
}
