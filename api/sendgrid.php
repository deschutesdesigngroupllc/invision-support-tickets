<?php

namespace IPS\support\api;

use Illuminate\Http\Request;
use IPS\Api\Controller;
use IPS\Api\Exception;
use IPS\Api\Response;
use IPS\Log;
use IPS\Settings;
use IPS\support\Department;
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
     * @apiparam	string	subject 	The support ticket subject.
     * @apiparam	string	text 	The support tickets main body content.
     * @apiparam	string	from 	The support tickets author. Should be in the format "Firstname Lastname flastname@email.com".
     * @apiparam	string	to 	The email address the support ticket is being sent to. Can be used to assign to a department.
     * @throws		1APP/1	PARSER_ERROR		Unable to parse the inbound email.
     * @throws		1APP/2	WEBHOOK_NOT_ENABLED		The webhook is not enabled.
     * @throws		1APP/3	PAYLOAD_INVALID		The incoming payload did not contain the required inputs.
     * @apireturn	void
     * @return Response
     */
    public function POSTindex(): Response
    {
        $mailers = Settings::i()->support_tickets_mailers;

        $license = new License();

        if ($mailers !== 'sendgrid' || ! $license->active()) {
            throw new Exception('WEBHOOK_NOT_ENABLED', '1APP/2', 403);
        }

        $request = Request::createFromGlobals();

        if (! SendgridHandler::validate($request)) {
            throw new Exception('PAYLOAD_INVALID', '1APP/3', 422);
        }

        try {
            $handler = SendgridHandler::handle(Request::createFromGlobals());
            $handler->toTicket();
        } catch (\Exception $exception) {
            Log::debug($exception, 'support_email_parser_error');

            throw new Exception('PARSER_ERROR', '1APP/1', 422);
        }

        return new Response(201, [
            'status' => 'okay',
        ]);
    }

    /**
     * POST /support/sendgrid/{department}/department
     * Process an inbound email from Sendgrid and assign it to a specific department.
     *
     * @apiparam	string	department 	The department ID to assign the support ticket to.
     * @throws		1APP/1	PARSER_ERROR		Unable to parse the inbound email.
     * @throws		1APP/2	WEBHOOK_NOT_ENABLED		The webhook is not enabled.
     * @throws		1APP/3	PAYLOAD_INVALID		The incoming payload did not contain the required inputs.
     * @throws		1APP/4	DEPARTMENT_NOT_FOUND		The department was not found.
     * @apireturn	void
     * @return Response
     */
    public function POSTitem_department(string $department)
    {
        $mailers = Settings::i()->support_tickets_mailers;

        $license = new License();

        if ($mailers !== 'sendgrid' || ! $license->active()) {
            throw new Exception('WEBHOOK_NOT_ENABLED', '1APP/2', 403);
        }

        $request = Request::createFromGlobals();

        if (! SendgridHandler::validate($request)) {
            throw new Exception('PAYLOAD_INVALID', '1APP/3', 422);
        }

        try {
            $department = Department::load($department);
        } catch (\OutOfRangeException $exception) {
            throw new Exception('DEPARTMENT_NOT_FOUND', '1APP/4', 404);
        }

        try {
            $handler = SendgridHandler::handle($request);
            $handler->toTicket(
                departmentId: $department->id
            );
        } catch (\Exception $exception) {
            Log::debug($exception, 'support_email_parser_error');

            throw new Exception('PARSER_ERROR', '1APP/1', 422);
        }

        return new Response(201, [
            'status' => 'okay',
        ]);
    }
}
