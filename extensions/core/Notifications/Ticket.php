<?php

namespace IPS\support\extensions\core\Notifications;

use IPS\Extensions\NotificationsAbstract;
use IPS\Member as MemberClass;
use IPS\Notification\Inline;
use IPS\support\Reply;
use IPS\support\Ticket as TicketModel;

use function defined;

if (! defined('\IPS\SUITE_UNIQUE_KEY')) {
    header(($_SERVER['SERVER_PROTOCOL'] ?? 'HTTP/1.0').' 403 Forbidden');
    exit;
}

class Ticket extends NotificationsAbstract
{
    public static function configurationOptions(?MemberClass $member = null): array
    {
        return [
            'support_ticket_submitted' => [
                'type' => 'standard',
                'notificationTypes' => ['support_ticket_submitted'],
                'title' => 'notifications__support_Ticket_ticket_submitted',
                'showTitle' => true,
                'description' => 'notifications__support_Ticket_ticket_submitted_desc',
                'default' => ['inline', 'push', 'email'],
                'disabled' => [],
            ],
            'support_ticket_created' => [
                'type' => 'standard',
                'notificationTypes' => ['support_ticket_created'],
                'title' => 'notifications__support_Ticket_ticket_created',
                'showTitle' => true,
                'description' => 'notifications__support_Ticket_ticket_created_desc',
                'default' => ['inline', 'push', 'email'],
                'disabled' => [],
            ],
            'support_ticket_reply' => [
                'type' => 'standard',
                'notificationTypes' => ['support_ticket_reply'],
                'title' => 'notifications__support_Ticket_ticket_reply',
                'showTitle' => true,
                'description' => 'notifications__support_Ticket_ticket_reply_desc',
                'default' => ['inline', 'push', 'email'],
                'disabled' => [],
            ],
            'support_ticket_solved' => [
                'type' => 'standard',
                'notificationTypes' => ['support_ticket_solved', 'support_ticket_closed', 'support_ticket_hold'],
                'title' => 'notifications__support_Ticket_ticket_solved',
                'showTitle' => true,
                'description' => 'notifications__support_Ticket_ticket_solved_desc',
                'default' => ['inline', 'push', 'email'],
                'disabled' => [],
            ],
            'support_ticket_assigned' => [
                'adminOnly' => true,
                'type' => 'standard',
                'notificationTypes' => ['support_ticket_assigned'],
                'title' => 'notifications__support_Ticket_ticket_assigned',
                'showTitle' => true,
                'description' => 'notifications__support_Ticket_ticket_assigned_desc',
                'default' => ['inline', 'push', 'email'],
                'disabled' => [],
            ],
            'support_ticket_assigned_reply' => [
                'adminOnly' => true,
                'type' => 'standard',
                'notificationTypes' => ['support_ticket_assigned_reply'],
                'title' => 'notifications__support_Ticket_ticket_assigned_reply',
                'showTitle' => true,
                'description' => 'notifications__support_Ticket_ticket_assigned_reply_desc',
                'default' => ['inline', 'push', 'email'],
                'disabled' => [],
            ],
        ];
    }

    public function parse_support_ticket_submitted(Inline $notification, bool $htmlEscape = true): array
    {
        /** @var TicketModel $item */
        $item = $notification->item;

        return [
            'title' => MemberClass::load($item->member_id)->language()->addToStack('support_tickets_notification_ticket_submitted'),
            'url' => optional($item)->url(),
            'content' => $item->content,
            'author' => MemberClass::load($item->member_id),
        ];
    }

    public function parse_support_ticket_created(Inline $notification, bool $htmlEscape = true): array
    {
        /** @var TicketModel $item */
        $item = $notification->item;

        return [
            'title' => MemberClass::load($item->member_id)->language()->addToStack('support_tickets_notification_ticket_created'),
            'url' => optional($item)->adminUrl(),
            'content' => $item->content,
            'author' => MemberClass::load($item->member_id),
        ];
    }

    public function parse_support_ticket_reply(Inline $notification, bool $htmlEscape = true): array
    {
        /** @var Reply $item */
        $item = $notification->item;

        return [
            'title' => MemberClass::load($item->member_id)->language()->addToStack('support_tickets_notification_ticket_reply'),
            'url' => optional($item)->url(),
            'content' => $item->content,
            'author' => MemberClass::load($item->member_id),
        ];
    }

    public function parse_support_ticket_closed(Inline $notification, bool $htmlEscape = true): array
    {
        /** @var TicketModel $item */
        $item = $notification->item;

        return [
            'title' => MemberClass::load($item->member_id)->language()->addToStack('support_tickets_notification_ticket_closed'),
            'url' => optional($item)->url(),
            'content' => $item->content,
            'author' => MemberClass::load($item->member_id),
        ];
    }

    public function parse_support_ticket_hold(Inline $notification, bool $htmlEscape = true): array
    {
        /** @var TicketModel $item */
        $item = $notification->item;

        return [
            'title' => MemberClass::load($item->member_id)->language()->addToStack('support_tickets_notification_ticket_hold'),
            'url' => optional($item)->url(),
            'content' => $item->content,
            'author' => MemberClass::load($item->member_id),
        ];
    }

    public function parse_support_ticket_solved(Inline $notification, bool $htmlEscape = true): array
    {
        /** @var TicketModel $item */
        $item = $notification->item;

        return [
            'title' => MemberClass::load($item->member_id)->language()->addToStack('support_tickets_notification_ticket_solved'),
            'url' => optional($item)->url(),
            'content' => $item->content,
            'author' => MemberClass::load($item->member_id),
        ];
    }

    public function parse_support_ticket_assigned(Inline $notification, bool $htmlEscape = true): array
    {
        /** @var TicketModel $item */
        $item = $notification->item;

        return [
            'title' => MemberClass::load($item->assigned_member_id)->language()->addToStack('support_tickets_notification_ticket_assigned'),
            'url' => optional($item)->adminUrl(),
            'content' => $item->content,
            'author' => MemberClass::loggedIn(),
        ];
    }

    public function parse_support_ticket_assigned_reply(Inline $notification, bool $htmlEscape = true): array
    {
        /** @var TicketModel $item */
        $item = $notification->item;

        return [
            'title' => MemberClass::load($item->assigned_member_id)->language()->addToStack('support_tickets_notification_ticket_assigned_reply'),
            'url' => optional($item)->adminUrl(),
            'content' => $item->content,
            'author' => MemberClass::load($item->member_id),
        ];
    }
}
