<?php

namespace IPS\support\sources\Parsers;

use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\HigherOrderTapProxy;
use Illuminate\Support\Optional;
use IPS\Member;
use IPS\support\Department;
use IPS\support\Reply;
use IPS\support\sources\Actions\CreateReply;
use IPS\support\sources\Actions\CreateTicket;
use IPS\support\sources\Contracts\InboundEmailParserContract;
use IPS\support\Ticket;

class Sendgrid implements InboundEmailParserContract
{
    protected string $subject;

    protected string $content;

    protected ?string $to;

    protected Member|Optional $member;

    public static function handle(Request $request): InboundEmailParserContract|HigherOrderTapProxy
    {
        return tap(new static, function (Sendgrid $sendgrid) use ($request) {
            $sendgrid->subject = $request->input('subject', 'Unable to parse subject');
            $sendgrid->content = $request->input('text', 'Unable to parse body');
            $sendgrid->to = $request->input('to');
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

    public static function validate(Request $request): bool
    {
        return $request->has([
            'subject',
            'text',
            'from',
        ]);
    }

    /**
     * @throws Exception
     */
    public function toReply(): Reply
    {
        /** @var Ticket $ticket */
        $ticket = collect(Ticket::roots())->first();

        return CreateReply::handle($ticket, [
            'content' => $this->content,
            'member_id' => $this->member->member_id,
        ]);
    }

    /**
     * @throws Exception
     */
    public function toTicket(string|int|null $departmentId = null, string|int|null $priorityId = null, string|int|null $severityId = null): Ticket
    {
        $ticket = CreateTicket::handle([
            'subject' => $this->subject,
            'content' => $this->content,
            'member_id' => $this->member->member_id,
            'department_id' => $departmentId,
            'priority_id' => $priorityId,
            'severity_id' => $severityId,
        ]);

        if (filled($this->to)) {
            try {
                $department = Department::load($this->to, 'support_tickets_departments_email');

                $ticket->department = $department->id;
                $ticket->save();
            } catch (\OutOfRangeException $e) {
            }
        }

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
