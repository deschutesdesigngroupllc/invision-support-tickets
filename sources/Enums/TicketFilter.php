<?php

namespace IPS\support\sources\Enums;

use IPS\Db;
use IPS\Member;

enum TicketFilter: string
{
    case All = 'support_tickets_filter_all';
    case Assigned = 'support_tickets_filter_assigned';
    case AssignedNeedingReply = 'support_tickets_filter_assigned_needing_reply';
    case New = 'support_tickets_filter_new';
    case NeedingReply = 'support_tickets_filter_needing_reply';
    case WaitingReply = 'support_tickets_filter_waiting_reply';
    case Hold = 'support_tickets_filter_hold';
    case Solved = 'support_tickets_filter_solved';
    case Closed = 'support_tickets_filter_closed';

    public function getQuery(): array
    {
        return match ($this) {
            TicketFilter::All => ['support_tickets_status IS NOT NULL'],
            TicketFilter::Assigned => ['support_tickets_assigned_member_id=?', Member::loggedIn()->member_id],
            TicketFilter::AssignedNeedingReply => ['support_tickets_assigned_member_id=? AND '.Db::i()->findInSet('support_tickets_status', [TicketStatus::OPEN->value, TicketStatus::NEW->value]), Member::loggedIn()->member_id],
            TicketFilter::New => ['support_tickets_status=?', TicketStatus::NEW->value],
            TicketFilter::NeedingReply => [Db::i()->findInSet('support_tickets_status', [TicketStatus::OPEN->value, TicketStatus::NEW->value])],
            TicketFilter::WaitingReply => [Db::i()->findInSet('support_tickets_status', [TicketStatus::PENDING->value])],
            TicketFilter::Hold => ['support_tickets_status=?', TicketStatus::ON_HOLD->value],
            TicketFilter::Solved => ['support_tickets_status=?', TicketStatus::SOLVED->value],
            TicketFilter::Closed => ['support_tickets_status=?', TicketStatus::CLOSED->value],
        };
    }
}
