<?php

namespace IPS\support\modules\admin\system;

use const IPS\Helpers\Table\SEARCH_CONTAINS_TEXT;
use const IPS\Helpers\Table\SEARCH_DATE_RANGE;
use const IPS\Helpers\Table\SEARCH_MEMBER;
use const IPS\Helpers\Table\SEARCH_NODE;
use const IPS\Helpers\Table\SEARCH_SELECT;

use Illuminate\Support\Str;
use IPS\DateTime;
use IPS\Dispatcher;
use IPS\Helpers\Table\Db as TableDb;
use IPS\Http\Url;
use IPS\Member;
use IPS\Node\Controller;
use IPS\Output;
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
        $table = new TableDb(Ticket::$databaseTable, Url::internal('app=support&module=system&controller=tickets'));
        $table->include = ['support_tickets_id', 'support_tickets_subject', 'support_tickets_member_id', 'support_tickets_assigned_member_id', 'support_tickets_status', 'support_tickets_priority', 'support_tickets_severity', 'support_tickets_replies', 'support_tickets_replies_last_at', 'support_tickets_updated_at', 'support_tickets_created_at'];
        $table->sortBy = $table->sortBy ?: 'support_tickets_created_at';
        $table->sortDirection = $table->sortDirection ?: 'desc';

        $table->tableTemplate = [Theme::i()->getTemplate('tables', 'core', 'admin'), 'table'];
        $table->rowsTemplate = [Theme::i()->getTemplate('tables', 'core', 'admin'), 'rows'];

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
            'support_tickets_status' => function ($value) {
                if (is_null($value)) {
                    return '-';
                }

                $status = TicketStatus::from($value);

                return Theme::i()->getTemplate('global', 'support', 'global')->ticketBadge(
                    badgeType: $status->getBadge(),
                    name: $status->getLabel()
                );
            },
            'support_tickets_priority' => function ($value) {
                if (is_null($value)) {
                    return '-';
                }

                try {
                    $priority = Priority::load($value);
                } catch (\OutOfRangeException $exception) {
                    return '-';
                }

                return Theme::i()->getTemplate('global', 'support', 'global')->ticketBadge(
                    badgeType: null,
                    name: $priority->priority,
                    style: "background-color: $priority->color; color: #ffffff"
                );
            },
            'support_tickets_severity' => function ($value) {
                if (is_null($value)) {
                    return '-';
                }

                try {
                    $severity = Severity::load($value);
                } catch (\OutOfRangeException $exception) {
                    return '-';
                }

                return Theme::i()->getTemplate('global', 'support', 'global')->ticketBadge(
                    badgeType: null,
                    name: $severity->severity,
                    style: "background-color: $severity->color; color: #ffffff"
                );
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
                ])->csrf(),
                'data' => ['ipsDialog' => '', 'ipsDialog-title' => Member::loggedIn()->language()->addToStack('reply')],
            ];

            $buttons['edit'] = [
                'icon' => 'pencil',
                'title' => 'edit',
                'link' => $this->url->setQueryString([
                    'do' => 'form',
                    'id' => data_get($row, 'support_tickets_id'),
                ])->csrf(),
            ];

            $buttons['delete'] = [
                'icon' => 'times-circle',
                'title' => 'delete',
                'link' => $this->url->setQueryString([
                    'do' => 'delete',
                    'id' => data_get($row, 'support_tickets_id'),
                ])->csrf(),
            ];

            return $buttons;
        };

        $filters = [];

        foreach (TicketStatus::cases() as $status) {
            $filters["support_tickets_status_$status->value"] = ['support_tickets_status=?', $status->value];
        }

        $table->filters = $filters;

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
}
