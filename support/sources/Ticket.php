<?php

namespace IPS\support;

use Illuminate\Support\Str;
use IPS\DateTime;
use IPS\Helpers\Form;
use IPS\Member;
use IPS\Node\Model;
use IPS\Node\Permissions;
use IPS\support\sources\Enums\TicketStatus;

/**
 * @property-read string $id;
 * @property int $member_id;
 * @property int $assigned_member_id;
 * @property string $subject;
 * @property string $content;
 * @property string $notes;
 * @property string $status,
 * @property string $priority
 * @property string $severity
 * @property string $created_at
 * @property string $updated_at
 */
class Ticket extends Model implements Permissions
{
    protected static array $multitons = [];

    public static string $nodeTitle = 'support_tickets';

    public static ?string $subnodeClass = Reply::class;

    protected static array $databaseIdFields = ['support_tickets_id'];

    public static ?string $databaseTable = 'support_tickets';

    public static ?string $databaseColumnOrder = 'created_at';

    public static string $databaseColumnId = 'id';

    public static string $databasePrefix = 'support_tickets_';

    public static ?string $permApp = 'support';

    public static ?string $permType = 'tickets';

    public static string $permissionLangPrefix = 'support_tickets_';

    public static array $permissionMap = [
        'view' => 'view',
    ];

    protected function get__title(): string
    {
        return $this->subject;
    }

    public function form(Form &$form): void
    {
        $ticketHash = Str::random();
        $noteHash = Str::random();

        $form->addTab('support_ticket');
        $form->add(new Form\Text('support_tickets_subject', $this->subject ?? '', true));
        $form->add(new Form\Editor('support_tickets_content', $this->content ?? '', true, [
            'app' => 'support',
            'key' => 'Ticket',
            'autoSaveKey' => optional($this->id, fn ($id) => "support_ticket_$id") ?? "support_ticket_$ticketHash",
        ]));
        $form->add(new Form\Select('support_tickets_status', $this->status ?? 'new', true, [
            'options' => collect(TicketStatus::cases())->mapWithKeys(fn (TicketStatus $status) => [$status->value => $status->getLabel()])->toArray(),
        ]));
        $form->add(new Form\Node('support_tickets_priority', $this->priority ?? null, true, [
            'class' => Priority::class,
        ]));
        $form->add(new Form\Node('support_tickets_severity', $this->severity ?? null, true, [
            'class' => Severity::class,
        ]));
        $form->add(new Form\Member('support_tickets_member_id', $this->member_id ? Member::load($this->member_id) : null, true));
        $form->add(new Form\Member('support_tickets_assigned_member_id', $this->assigned_member_id ? Member::load($this->assigned_member_id) : Member::loggedIn(), true));

        $form->addTab('support_ticket_notes');
        $form->add(new Form\Editor('support_tickets_notes', $this->notes ?? '', false, [
            'app' => 'support',
            'key' => 'Note',
            'autoSaveKey' => optional($this->id, fn ($id) => "support_ticket_note_$id") ?? "support_ticket_note_$noteHash",
        ]));
    }

    public function formatFormValues(array $values): array
    {
        $priority = data_get($values, 'support_tickets_priority');
        if (filled($priority) && $priority instanceof Priority) {
            data_set($values, 'support_tickets_priority', $priority->id);
        }

        $severity = data_get($values, 'support_tickets_severity');
        if (filled($severity) && $severity instanceof Severity) {
            data_set($values, 'support_tickets_severity', $severity->id);
        }

        $member = data_get($values, 'support_tickets_member_id');
        if (filled($member) && $member instanceof Member) {
            data_set($values, 'support_tickets_member_id', $member->member_id);
        }

        $assigned = data_get($values, 'support_tickets_assigned_member_id');
        if (filled($assigned) && $assigned instanceof Member) {
            data_set($values, 'support_tickets_assigned_member_id', $assigned->member_id);
        }

        return parent::formatFormValues($values);
    }

    public function save(): void
    {
        if ($this->_new) {
            $this->created_at = DateTime::create()->getTimestamp();
        }

        $this->member_id = Member::loggedIn()->member_id;
        $this->updated_at = DateTime::create()->getTimestamp();

        parent::save();
    }
}
