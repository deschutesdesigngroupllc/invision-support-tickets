<?php

namespace IPS\support\modules\admin\system;

use const IPS\Helpers\Table\SEARCH_CONTAINS_TEXT;
use const IPS\Helpers\Table\SEARCH_DATE_RANGE;
use const IPS\Helpers\Table\SEARCH_MEMBER;
use const IPS\Helpers\Table\SEARCH_NODE;
use const IPS\Helpers\Table\SEARCH_SELECT;

use Exception;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use IPS\DateTime;
use IPS\Db;
use IPS\Dispatcher;
use IPS\Helpers\Form;
use IPS\Helpers\Table\Db as TableDb;
use IPS\Http\Url;
use IPS\Member;
use IPS\Node\Controller;
use IPS\Output;
use IPS\Request;
use IPS\support\Department;
use IPS\support\Priority;
use IPS\support\Reply;
use IPS\support\Severity;
use IPS\support\sources\Enums\TicketStatus;
use IPS\support\Ticket;
use IPS\Theme;

use function defined;

if (! defined('\IPS\SUITE_UNIQUE_KEY')) {
    header(($_SERVER['SERVER_PROTOCOL'] ?? 'HTTP/1.0').' 403 Forbidden');
    exit;
}

class tickets extends Controller
{
    public static bool $csrfProtected = true;

    public string $nodeClass = Ticket::class;

    public function execute(): void
    {
        Dispatcher::i()->checkAcpPermission('tickets_manage');

        parent::execute();
    }

    protected function manage(): void
    {
        try {
            $ticket = Ticket::load(38);
            $ticket->status = TicketStatus::CLOSED->value;
            @$ticket->save();
        } catch (Exception $e) {
            $ticket = Ticket::load(38);
            $ticket->status = TicketStatus::NEW->value;
            $ticket->save();
        }

        $table = new TableDb(Ticket::$databaseTable, Url::internal('app=support&module=system&controller=tickets'));
        $table->include = ['support_tickets_id', 'support_tickets_subject', 'support_tickets_member_id', 'support_tickets_assigned_member_id', 'support_tickets_status', 'support_tickets_department', 'support_tickets_priority', 'support_tickets_severity', 'support_tickets_replies', 'support_tickets_replies_last_at', 'support_tickets_updated_at', 'support_tickets_created_at'];
        $table->sortBy = $table->sortBy ?: 'support_tickets_created_at';
        $table->sortDirection = $table->sortDirection ?: 'desc';

        $table->tableTemplate = [Theme::i()->getTemplate('tables', 'core', 'admin'), 'table'];
        $table->rowsTemplate = [Theme::i()->getTemplate('tables', 'core', 'admin'), 'rows'];

        if (! Member::loggedIn()->hasAcpRestriction('support', 'tickets', 'tickets_all')) {
            $groups = Member::loggedIn()->groups ?? [];

            $departments = collect(Department::roots(
                where: [Db::i()->findInSet('support_tickets_departments_groups', Arr::wrap($groups))]
            ))->keys()->toArray();

            $table->where = [Db::i()->in('support_tickets_department', Arr::wrap($departments))];
        }

        $table->quickSearch = [['support_tickets_subject', 'support_tickets_content'], 'support_tickets_content'];
        $table->simplePagination = true;
        $table->advancedSearch = [
            'support_tickets_subject' => SEARCH_CONTAINS_TEXT,
            'support_tickets_content' => SEARCH_CONTAINS_TEXT,
            'support_tickets_member_id' => SEARCH_MEMBER,
            'support_tickets_assigned_member_id' => SEARCH_MEMBER,
            'support_tickets_status' => [SEARCH_SELECT, [
                'options' => collect(TicketStatus::cases())->mapWithKeys(fn (TicketStatus $status) => [$status->value => $status->getLabel()])->toArray(),
                'zeroVal' => 'any',
                'multiple' => true,
            ]],
            'support_tickets_department' => [SEARCH_NODE, [
                'class' => Department::class,
                'zeroVal' => 'any',
                'multiple' => true,
            ]],
            'support_tickets_priority' => [SEARCH_NODE, [
                'class' => Priority::class,
                'zeroVal' => 'any',
                'multiple' => true,
            ]],
            'support_tickets_severity' => [SEARCH_NODE, [
                'class' => Severity::class,
                'zeroVal' => 'any',
                'multiple' => true,
            ]],
            'support_tickets_updated_at' => SEARCH_DATE_RANGE,
            'support_tickets_created_at' => SEARCH_DATE_RANGE,
        ];

        $table->parsers = [
            'support_tickets_subject' => function ($value) {
                return Str::limit($value);
            },
            'support_tickets_member_id' => function ($value) {
                if (blank($value) || $value === 0) {
                    return '-';
                }

                return Member::load($value)->link();
            },
            'support_tickets_assigned_member_id' => function ($value) {
                if (blank($value) || $value === 0) {
                    return '-';
                }

                return Member::load($value)->link();
            },
            'support_tickets_status' => function ($value, $row) {
                if (is_null($value)) {
                    return '-';
                }

                try {
                    $ticket = Ticket::load(data_get($row, 'support_tickets_id'));
                } catch (\OutOfRangeException $exception) {
                    return '-';
                }

                return $ticket->getStatusBadge();
            },
            'support_tickets_department' => function ($value) {
                if (is_null($value)) {
                    return '-';
                }

                try {
                    $department = Department::load($value);
                } catch (\OutOfRangeException $exception) {
                    return '-';
                }

                return $department->department;
            },
            'support_tickets_priority' => function ($value, $row) {
                if (is_null($value)) {
                    return '-';
                }

                try {
                    $ticket = Ticket::load(data_get($row, 'support_tickets_id'));
                } catch (\OutOfRangeException $exception) {
                    return '-';
                }

                return $ticket->getPriorityBadge();
            },
            'support_tickets_severity' => function ($value, $row) {
                if (is_null($value)) {
                    return '-';
                }

                try {
                    $ticket = Ticket::load(data_get($row, 'support_tickets_id'));
                } catch (\OutOfRangeException $exception) {
                    return '-';
                }

                return $ticket->getSeverityBadge();
            },
            'support_tickets_replies' => function ($value, $row) {
                try {
                    $ticket = Ticket::load(data_get($row, 'support_tickets_id'));
                } catch (\OutOfRangeException $exception) {
                    return '-';
                }

                return $ticket->childrenCount();
            },
            'support_tickets_replies_last_at' => function ($value, $row) {
                try {
                    $ticket = Ticket::load(data_get($row, 'support_tickets_id'));
                } catch (\OutOfRangeException $exception) {
                    return '-';
                }

                /** @var Reply $reply */
                $reply = collect($ticket->children())->last();

                if (blank($reply)) {
                    return '-';
                }

                return Member::load($reply->member_id)->link();

            },
            'support_tickets_created_at' => function ($value) {
                if (is_null($value)) {
                    return '-';
                }

                return DateTime::ts($value)->html();
            },
            'support_tickets_updated_at' => function ($value) {
                if (is_null($value)) {
                    return '-';
                }

                return DateTime::ts($value)->html();
            },
        ];

        $table->rowButtons = function ($row) {
            $buttons = [];

            $buttons['reply'] = [
                'icon' => 'reply',
                'title' => 'reply',
                'link' => $this->url->setQueryString([
                    'subnode' => 1,
                    'do' => 'form',
                    'parent' => data_get($row, 'support_tickets_id'),
                ]),
                'data' => ['ipsDialog' => '', 'ipsDialog-title' => Member::loggedIn()->language()->addToStack('reply')],
            ];

            $buttons['view'] = [
                'icon' => 'search',
                'title' => 'view',
                'link' => $this->url->setQueryString([
                    'do' => 'view',
                    'id' => data_get($row, 'support_tickets_id'),
                ]),
            ];

            $buttons['assign'] = [
                'icon' => 'user-plus',
                'title' => 'support_tickets_assign',
                'link' => $this->url->setQueryString([
                    'do' => 'assign',
                    'id' => data_get($row, 'support_tickets_id'),
                ]),
                'data' => ['ipsDialog' => '', 'ipsDialog-size' => 'narrow', 'ipsDialog-title' => Member::loggedIn()->language()->addToStack('support_tickets_assign')],
            ];

            $buttons['transfer'] = [
                'icon' => 'arrows-rotate',
                'title' => 'support_tickets_transfer',
                'link' => $this->url->setQueryString([
                    'do' => 'transfer',
                    'id' => data_get($row, 'support_tickets_id'),
                ]),
                'data' => ['ipsDialog' => '', 'ipsDialog-size' => 'narrow', 'ipsDialog-title' => Member::loggedIn()->language()->addToStack('support_tickets_transfer')],
            ];

            $buttons['edit'] = [
                'icon' => 'pencil',
                'title' => 'edit',
                'link' => $this->url->setQueryString([
                    'do' => 'form',
                    'id' => data_get($row, 'support_tickets_id'),
                ]),
            ];

            $buttons['delete'] = [
                'icon' => 'times-circle',
                'title' => 'delete',
                'link' => $this->url->setQueryString([
                    'do' => 'delete',
                    'id' => data_get($row, 'support_tickets_id'),
                ]),
            ];

            return $buttons;
        };

        $table->filter = Request::i()->filter ?: 'support_tickets_filter_needing_reply';

        $table->filters['support_tickets_filter_all'] = ['support_tickets_status IS NOT NULL'];
        $table->filters['support_tickets_filter_assigned'] = ['support_tickets_assigned_member_id=?', Member::loggedIn()->member_id];
        $table->filters['support_tickets_filter_assigned_needing_reply'] = ['support_tickets_assigned_member_id=? AND '.Db::i()->findInSet('support_tickets_status', [TicketStatus::OPEN->value, TicketStatus::NEW->value]), Member::loggedIn()->member_id];
        $table->filters['support_tickets_filter_new'] = ['support_tickets_status=?', TicketStatus::NEW->value];
        $table->filters['support_tickets_filter_needing_reply'] = [Db::i()->findInSet('support_tickets_status', [TicketStatus::OPEN->value, TicketStatus::NEW->value])];
        $table->filters['support_tickets_filter_waiting_reply'] = [Db::i()->findInSet('support_tickets_status', [TicketStatus::PENDING->value])];
        $table->filters['support_tickets_filter_hold'] = ['support_tickets_status=?', TicketStatus::ON_HOLD->value];
        $table->filters['support_tickets_filter_solved'] = ['support_tickets_status=?', TicketStatus::SOLVED->value];
        $table->filters['support_tickets_filter_closed'] = ['support_tickets_status=?', TicketStatus::CLOSED->value];

        Output::i()->sidebar['actions']['add'] = [
            'primary' => true,
            'icon' => 'plus',
            'title' => 'add',
            'link' => $this->url->setQueryString('do', 'form'),
            'data' => [],
        ];

        Output::i()->title = Member::loggedIn()->language()->addToStack('support_tickets');
        Output::i()->output = (string) $table;
    }

    /**
     * @throws Exception
     */
    protected function view(): void
    {
        if (! $id = Request::i()->id) {
            throw new Exception('Please provide a ticket ID.');
        }

        try {
            $ticket = Ticket::load($id);
            $member = Member::load($ticket->member_id);
        } catch (\OutOfRangeException $exception) {
            throw new Exception('The ticket you provided could not be found.');
        }

        $table = new TableDb(Reply::$databaseTable, Url::internal('app=support&module=system&controller=tickets&do=replies')->setQueryString('id', $id), ['support_tickets_replies_ticket_id=?', $id]);
        $table->include = ['support_tickets_replies_content'];
        $table->sortBy = $table->sortBy ?: 'support_tickets_replies_created_at';
        $table->sortDirection = $table->sortDirection ?: 'desc';
        $table->enableRealtime = true;

        $table->quickSearch = 'support_tickets_replies_content';

        $table->tableTemplate = [Theme::i()->getTemplate('tables', 'core', 'admin'), 'table'];
        $table->rowsTemplate = [Theme::i()->getTemplate('tables', 'core', 'admin'), 'rows'];

        $table->parsers = [
            'support_tickets_replies_content' => function ($value, $row) {
                return Theme::i()->getTemplate('tickets', 'support', 'admin')->reply(
                    reply: data_get($row, 'support_tickets_replies_content'),
                    date: data_get($row, 'support_tickets_replies_created_at'),
                    author: data_get($row, 'support_tickets_replies_member_id')
                );
            },
        ];

        Output::i()->sidebar['actions']['edit'] = [
            'icon' => 'pencil',
            'title' => 'edit',
            'link' => $this->url->setQueryString([
                'do' => 'form',
                'id' => $id,
            ]),
        ];

        Output::i()->sidebar['actions']['add'] = [
            'primary' => true,
            'icon' => 'plus',
            'title' => 'reply',
            'link' => $this->url->setQueryString([
                'subnode' => 1,
                'do' => 'form',
                'parent' => $id,
            ]),
            'data' => ['ipsDialog' => '', 'ipsDialog-title' => Member::loggedIn()->language()->addToStack('reply')],
        ];

        if ($member->member_id) {
            Output::i()->sidebar['actions']['member'] = [
                'icon' => 'user',
                'title' => 'member',
                'link' => $member->acpUrl(),
                'target' => '__blank',
            ];
        }

        Output::i()->title = Member::loggedIn()->language()->addToStack('support_ticket');
        Output::i()->output = Theme::i()->getTemplate('tickets', 'support', 'admin')->ticketOverview(
            table: $table,
            ticket: $ticket
        );
    }

    /**
     * @throws Exception
     */
    public function assign(): void
    {
        if (! $id = Request::i()->id) {
            throw new Exception('Please provide a ticket ID.');
        }

        try {
            $ticket = Ticket::load($id);
        } catch (\OutOfRangeException $exception) {
            throw new Exception('The ticket you provided could not be found.');
        }

        $form = new Form(submitLang: 'support_tickets_assign');
        $form->class = 'ipsForm--vertical';

        $form->add(new Form\Member('support_tickets_assign_member', Member::loggedIn(), true));

        if ($values = $form->values()) {
            $ticket->assigned_member_id = data_get($values, 'support_tickets_assign_member')->member_id;
            $ticket->save();

            Output::i()->redirect(Url::internal('app=support&module=system&controller=tickets'), 'support_tickets_assign_member_success');
        }

        Output::i()->output = $form;
    }

    /**
     * @throws Exception
     */
    public function transfer(): void
    {
        if (! $id = Request::i()->id) {
            throw new Exception('Please provide a ticket ID.');
        }

        try {
            $ticket = Ticket::load($id);
        } catch (\OutOfRangeException $exception) {
            throw new Exception('The ticket you provided could not be found.');
        }

        $form = new Form(submitLang: 'support_tickets_transfer');
        $form->class = 'ipsForm--vertical';

        $form->add(new Form\Node('support_tickets_transfer_department', null, true, [
            'class' => Department::class,
        ]));

        if ($values = $form->values()) {
            $ticket->department = data_get($values, 'support_tickets_transfer_department')->id;
            $ticket->save();

            Output::i()->redirect(Url::internal('app=support&module=system&controller=tickets'), 'support_tickets_transfer_success');
        }

        Output::i()->output = $form;
    }
}
