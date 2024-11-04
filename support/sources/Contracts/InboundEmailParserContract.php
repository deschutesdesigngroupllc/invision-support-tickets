<?php

namespace IPS\support\sources\Contracts;

use Illuminate\Http\Request;
use Illuminate\Support\HigherOrderTapProxy;
use IPS\support\Reply;
use IPS\support\Ticket;

interface InboundEmailParserContract
{
    public static function handle(Request $request): InboundEmailParserContract|HigherOrderTapProxy;

    public static function validate(Request $request): bool;

    public function toReply(): Reply;

    public function toTicket(string|int|null $departmentId = null, string|int|null $priorityId = null, string|int|null $severityId = null): Ticket;
}
