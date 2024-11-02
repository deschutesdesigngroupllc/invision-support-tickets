<?php

namespace IPS\support\api;

use Illuminate\Http\Request;
use IPS\Api\Controller;
use IPS\Api\Exception;
use IPS\Api\Response;
use IPS\Log;
use IPS\Settings;
use IPS\support\License;
use IPS\support\sources\Parsers\Sendgrid as SendgridHandler;

if (! \defined('\IPS\SUITE_UNIQUE_KEY')) {
    header((isset($_SERVER['SERVER_PROTOCOL']) ? $_SERVER['SERVER_PROTOCOL'] : 'HTTP/1.0').' 403 Forbidden');
    exit;
}

class sendgrid extends Controller
{
    /**
     * POST /support/sendgrid
     * Process an inbound email from Sendgrid.
     *
     * @throws 1APP/1	PARSER_ERROR	Unable to parse the inbound email.
     * @throws 1APP/2   WEBHOOK_NOT_ENABLED_ERROR    The webhook is not enabled.
     *
     * @apireturn		void
     */
    public function POSTindex(): Response
    {
        $mailers = Settings::i()->support_tickets_mailers;

        $license = new License();

        if ($mailers !== 'sendgrid' || ! $license->active()) {
            throw new Exception('WEBHOOK_NOT_ENABLED_ERROR', '1APP/2', 403);
        }

        try {
            $handler = SendgridHandler::handle(Request::createFromGlobals());
            $handler->toTicket();
        } catch (\Exception $exception) {
            Log::debug($exception, 'support_email_parser_error');

            throw new Exception('PARSER_ERROR', '1APP/1', 500);
        }

        return new Response(201, [
            'status' => 'okay',
        ]);
    }
}
