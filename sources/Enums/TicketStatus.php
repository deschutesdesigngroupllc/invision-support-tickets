<?php

namespace IPS\support\sources\Enums;

use Illuminate\Support\Str;

enum TicketStatus: string
{
    case NEW = 'new';
    case OPEN = 'open';
    case PENDING = 'pending';
    case ON_HOLD = 'on_hold';
    case SOLVED = 'solved';
    case CLOSED = 'closed';

    public function getLabel($location = 'admin'): string
    {
        $label = match (true) {
            $location === 'front' => function () {
                return match ($this) {
                    TicketStatus::NEW, TicketStatus::OPEN => 'Awaiting Reply From Support',
                    TicketStatus::PENDING => 'Awaiting Reply',
                    default => Str::of($this->value)
                        ->replace('_', ' ')
                        ->title()
                        ->toString()
                };
            },
            default => function () {
                return Str::of($this->value)
                    ->replace('_', ' ')
                    ->title()
                    ->toString();
            }
        };

        return value($label);
    }

    public function getBadge(): string
    {
        return match ($this) {
            TicketStatus::NEW, TicketStatus::OPEN => 'ipsBadge--intermediary',
            TicketStatus::PENDING, TicketStatus::ON_HOLD => 'ipsBadge--pending',
            TicketStatus::SOLVED => 'ipsBadge--solved',
            TicketStatus::CLOSED => 'ipsBadge--locked',
        };
    }
}
