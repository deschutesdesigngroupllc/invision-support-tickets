<?php

namespace IPS\support\modules\front\tickets;

use ErrorException;
use Exception;
use Illuminate\Http\Client\ConnectionException;
use IPS\Dispatcher\Controller;
use IPS\Helpers\Form;
use IPS\Member;
use IPS\nexus\Purchase;
use IPS\Output;
use IPS\Request;
use IPS\Settings;
use IPS\support\Department;
use IPS\support\License;
use IPS\support\Priority;
use IPS\support\Severity;
use IPS\support\sources\Actions\CreateReply;
use IPS\support\sources\Actions\CreateTicket;
use IPS\support\Ticket;
use IPS\Theme;

use function defined;

if (! defined('\IPS\SUITE_UNIQUE_KEY')) {
    header(($_SERVER['SERVER_PROTOCOL'] ?? 'HTTP/1.0').' 403 Forbidden');
    exit;
}

class tickets extends Controller
{
    /**
     * @throws ConnectionException
     * @throws Exception
     */
    public function execute(): void
    {
        $license = new License;

        try {
            if (! $license->active()) {
                throw new Exception('The support application is not active.', 401);
            }

            if (! Member::loggedIn()->member_id) {
                throw new Exception('You must be logged in to submit a support ticket.', 401);
            }
        } catch (Exception $e) {
            Output::i()->error($e->getMessage(), $e->getCode(), $e->getCode());
        }

        parent::execute();
    }

    /**
     * @throws ErrorException
     */
    protected function manage(): void
    {
        $tickets = Ticket::loadByOwner(Member::loggedIn());

        Output::i()->title = Member::loggedIn()->language()->addToStack('support_tickets');
        Output::i()->output = Theme::i()->getTemplate('tickets', 'support', 'front')->tickets(
            tickets: array_reverse($tickets)
        );
    }

    /**
     * @throws \IPS\Api\Exception
     * @throws ErrorException
     * @throws Exception
     */
    public function view(): void
    {
        if (! $id = Request::i()->id) {
            Output::i()->error('We could not find the support ticket you were looking for.', 404, 404);
        }

        try {
            $ticket = Ticket::load($id);
        } catch (\OutOfRangeException $e) {
            Output::i()->error('We could not find the support ticket you were looking for.', 404, 404);
        }

        Output::i()->breadcrumb[] = [$ticket->url(), Member::loggedIn()->language()->addToStack('support_ticket')];
        Output::i()->title = Member::loggedIn()->language()->addToStack('support_ticket');
        Output::i()->output = Theme::i()->getTemplate('tickets', 'support', 'front')->ticket(
            ticket: $ticket,
            department: $department = $ticket->department(),
            averageResponseTime: $department->averageResponseTime()
        );
    }

    /**
     * @throws \IPS\Api\Exception
     * @throws Exception
     */
    public function reply(): void
    {
        if (! $id = Request::i()->id) {
            Output::i()->error('We could not find the support ticket you were looking for.', 404, 404);
        }

        try {
            $ticket = Ticket::load($id);
        } catch (\OutOfRangeException $e) {
            Output::i()->error('We could not find the support ticket you were looking for.', 404, 404);
        }

        $form = new Form(submitLang: 'submit');
        $form->class = 'ipsForm--vertical';

        $form->add(new Form\Editor('support_tickets_replies_content', null, true, [
            'app' => 'support',
            'key' => 'Reply',
        ]));

        if ($values = $form->values()) {
            CreateReply::handle($ticket, [
                'content' => data_get($values, 'support_tickets_replies_content'),
            ]);

            Output::i()->redirect($ticket->url(), 'support_tickets_reply_success');
        }

        Output::i()->title = Member::loggedIn()->language()->addToStack('support_tickets_reply');
        Output::i()->output = $form;
    }

    /**
     * @throws ErrorException
     * @throws Exception
     */
    protected function new(): void
    {
        $form = new Form(submitLang: 'submit');

        $form->add(new Form\Text('support_tickets_subject', null, true));

        if (Settings::i()->support_tickets_commerce_enable) {
            $form->add(new Form\Select('support_tickets_purchase_ids', -1, false, [
                'unlimited' => -1,
                'unlimitedLang' => 'support_tickets_purchase_ids_none',
                'multiple' => true,
                'options' => collect(Purchase::loadByOwner(Member::loggedIn()))->sort(fn (Purchase $purchase) => $purchase->start)->mapWithKeys(function (Purchase $purchase) {
                    return [$purchase->id => Ticket::getPurchaseName($purchase)];
                })->toArray(),
            ]));
        }

        $form->add(new Form\Editor('support_tickets_content', null, true, [
            'app' => 'support',
            'key' => 'Ticket',
            'autoSaveKey' => 'support_ticket',
        ]));
        $form->add(new Form\Node('support_tickets_department', Settings::i()->support_tickets_default_department ?? null, true, [
            'class' => Department::class,
        ]));
        $form->add(new Form\Node('support_tickets_priority', Settings::i()->support_tickets_default_priority ?? null, true, [
            'class' => Priority::class,
        ]));
        $form->add(new Form\Node('support_tickets_severity', Settings::i()->support_tickets_default_severity ?? null, true, [
            'class' => Severity::class,
        ]));

        if ($values = $form->values()) {
            $ticket = [
                'subject' => data_get($values, 'support_tickets_subject'),
                'content' => data_get($values, 'support_tickets_content'),
                'department_id' => data_get($values, 'support_tickets_department')->id,
                'priority_id' => data_get($values, 'support_tickets_priority')->id,
                'severity_id' => data_get($values, 'support_tickets_severity')->id,
            ];

            $purchaseIds = data_get($values, 'support_tickets_purchase_ids');
            if (array_key_exists('support_tickets_purchase_ids', $values) && $purchaseIds !== -1) {
                $ticket['purchase_ids'] = json_encode($purchaseIds);
            }

            try {
                CreateTicket::handle($ticket);
            } catch (Exception $exception) {
                Output::i()->error($exception->getMessage(), $exception->getCode(), $exception->getCode());
            }

            Output::i()->redirect(Ticket::viewUrl(), 'support_tickets_new_success');
        }

        Output::i()->title = Member::loggedIn()->language()->addToStack('support_tickets_new');
        Output::i()->output = Theme::i()->getTemplate('tickets', 'support', 'front')->new(
            form: $form
        );
    }

    /**
     * @throws \IPS\Api\Exception
     * @throws Exception
     */
    protected function close(): void
    {
        Request::i()->confirmedDelete('support_tickets_close_confirm', 'support_tickets_close_confirm_desc', 'support_tickets_close');

        if (! $id = Request::i()->id) {
            Output::i()->error('We could not find the support ticket you were looking for.', 404, 404);
        }

        try {
            $ticket = Ticket::load($id);
        } catch (\OutOfRangeException $e) {
            Output::i()->error('We could not find the support ticket you were looking for.', 404, 404);
        }

        if (! $ticket->canClose()) {
            Output::i()->error('You do not have permission to close this support ticket.', 403, 403);
        }

        $ticket->close();

        Output::i()->redirect(Ticket::viewUrl(), 'support_tickets_close_success');
    }

    /**
     * @throws \IPS\Api\Exception
     * @throws Exception
     */
    protected function solve(): void
    {
        Request::i()->confirmedDelete('support_tickets_solve_confirm', 'support_tickets_solve_confirm_desc', 'support_tickets_solve');

        if (! $id = Request::i()->id) {
            Output::i()->error('We could not find the support ticket you were looking for.', 404, 404);
        }

        try {
            $ticket = Ticket::load($id);
        } catch (\OutOfRangeException $e) {
            Output::i()->error('We could not find the support ticket you were looking for.', 404, 404);
        }

        if (! $ticket->canSolve()) {
            Output::i()->error('You do not have permission to mark this support ticket as solved.', 403, 403);
        }

        $ticket->solve();

        Output::i()->redirect(Ticket::viewUrl(), 'support_tickets_solve_success');
    }

    /**
     * @throws \IPS\Api\Exception
     * @throws Exception
     */
    protected function reopen(): void
    {
        Request::i()->confirmedDelete('support_tickets_reopen_confirm', 'support_tickets_reopen_confirm_desc', 'support_tickets_reopen');

        if (! $id = Request::i()->id) {
            Output::i()->error('We could not find the support ticket you were looking for.', 404, 404);
        }

        try {
            $ticket = Ticket::load($id);
        } catch (\OutOfRangeException $e) {
            Output::i()->error('We could not find the support ticket you were looking for.', 404, 404);
        }

        if (! $ticket->canReopen()) {
            Output::i()->error('You do not have permission to reopen this support ticket.', 403, 403);
        }

        $ticket->reopen();

        Output::i()->redirect(Ticket::viewUrl(), 'support_tickets_reopen_success');
    }
}
