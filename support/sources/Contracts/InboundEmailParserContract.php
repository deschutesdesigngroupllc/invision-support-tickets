<?php

namespace IPS\support\sources\Contracts;

use Illuminate\Http\Request;
use Illuminate\Support\HigherOrderTapProxy;
use IPS\support\Reply;
use IPS\support\Ticket;

interface InboundEmailParserContract
{
    public static function handle(Request $request): InboundEmailParserContract|HigherOrderTapProxy;

    public function toReply(): Reply;

    public function toTicket(): Ticket;
}
