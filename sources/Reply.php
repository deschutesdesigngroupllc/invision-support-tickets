<?php

namespace IPS\support;

use Exception;
use IPS\Application;
use IPS\DateTime;
use IPS\Helpers\Form;
use IPS\Http\Url;
use IPS\Member;
use IPS\Node\Model;
use IPS\Notification;
use IPS\Patterns\ActiveRecord;
use IPS\support\sources\Enums\TicketStatus;

/**
 * @property-read string $id
 * @property int $member_id
 * @property int $ticket_id
 * @property int $automated
 * @property string $content
 * @property string $created_at
 * @property string $updated_at
 */
class Reply extends Model
{
    protected static array $multitons = [];

    public static bool $modalForms = true;

    public static string $nodeTitle = 'support_tickets_replies';

    public static string $parentNodeClass = Ticket::class;

    public static string $parentNodeColumnId = 'ticket_id';

    protected static array $databaseIdFields = ['support_tickets_reply_id'];

    public static ?string $databaseTable = 'support_tickets_replies';

    public static ?string $databaseColumnOrder = 'updated_at';

    public static string $databaseColumnId = 'id';

    public static string $databasePrefix = 'support_tickets_replies_';

    protected function get__title(): string
    {
        /** @var ?string $subject */
        $subject = optional($this->ticket, fn (Ticket $ticket) => $ticket->subject) ?? null;

        return $subject ?? 'Reply';
    }

    /**
     * @throws Exception
     */
    public function form(Form &$form): void
    {
        /** @var Ticket $ticket */
        $ticket = $this->parent();

        if (is_null($ticket)) {
            throw new Exception('Unable to find ticket for reply.', 404);
        }

        $form->addTab('support_ticket_reply');
        $form->add(new Form\Editor('support_tickets_replies_content', $this->content ?? '', false, [
            'app' => 'support',
            'key' => 'Reply',
            'autoSaveKey' => optional($ticket->id, fn ($id) => "support_ticket_reply_$id") ?? 'support_ticket_reply',
        ]));
        $form->add(new Form\Select('support_tickets_status', $ticket->status ? TicketStatus::PENDING->value : 'new', true, [
            'options' => collect(TicketStatus::cases())->mapWithKeys(fn (TicketStatus $status) => [$status->value => $status->getLabel()])->toArray(),
        ]));
        $form->add(new Form\Node('support_tickets_priority', $ticket->priority ?? null, true, [
            'class' => Priority::class,
        ]));
        $form->add(new Form\Node('support_tickets_severity', $ticket->severity ?? null, true, [
            'class' => Severity::class,
        ]));

        $form->addTab('support_ticket_notes');
        $form->add(new Form\Editor('support_tickets_notes', $ticket->notes ?? '', false, [
            'app' => 'support',
            'key' => 'Note',
            'autoSaveKey' => "support_ticket_note_$ticket->id",
        ]));
    }

    public function formatFormValues(array $values): array
    {
        $status = data_get($values, 'support_tickets_status');
        if (array_key_exists('support_tickets_status', $values)) {
            /** @var Ticket $ticket */
            $ticket = $this->parent();
            $ticket->status = $status;
            $ticket->save();

            data_forget($values, 'support_tickets_status');
        }

        $priority = data_get($values, 'support_tickets_priority');
        if (array_key_exists('support_tickets_priority', $values) && $priority instanceof Priority) {
            /** @var Ticket $ticket */
            $ticket = $this->parent();
            $ticket->priority = $priority->id;
            $ticket->save();

            data_forget($values, 'support_tickets_priority');
        }

        $severity = data_get($values, 'support_tickets_severity');
        if (array_key_exists('support_tickets_severity', $values) && $severity instanceof Severity) {
            /** @var Ticket $ticket */
            $ticket = $this->parent();
            $ticket->severity = $severity->id;
            $ticket->save();

            data_forget($values, 'support_tickets_severity');
        }

        $notes = data_get($values, 'support_tickets_notes');
        if (array_key_exists('support_tickets_notes', $values)) {
            /** @var Ticket $ticket */
            $ticket = $this->parent();
            $ticket->notes = $notes;
            $ticket->save();

            data_forget($values, 'support_tickets_notes');
        }

        return parent::formatFormValues($values);
    }

    public function save(): void
    {
        /** @var Ticket $ticket */
        $ticket = $this->parent();
        $new = $this->_new;

        if ($new) {
            $this->created_at = DateTime::create()->getTimestamp();

            if (blank($this->member_id)) {
                $this->member_id = Member::loggedIn()->member_id;
            }
        }

        $this->updated_at = DateTime::create()->getTimestamp();

        parent::save();

        if ($new) {
            if ($ticket->member_id !== $this->member_id) {
                $notification = new Notification(Application::load('support'), 'support_ticket_reply', $this, [$ticket, $this]);
                $notification->recipients->attach(Member::load($ticket->member_id));
                $notification->send();
            }

            if (filled($ticket->assigned_member_id) && $this->member_id !== $ticket->assigned_member_id) {
                $notification = new Notification(Application::load('support'), 'support_ticket_assigned_reply', $ticket, [$ticket, $this]);
                $notification->recipients->attach(Member::load($ticket->assigned_member_id));
                $notification->send();
            }
        }
    }

    public function url(): Url|string|null
    {
        /** @var Ticket $ticket */
        $ticket = $this->parent();

        return Url::internal("app=support&module=tickets&controller=tickets&do=view&id=$ticket->id", 'front', 'view_support_ticket');
    }

    public function author(): Member|ActiveRecord
    {
        return Member::load($this->member_id);
    }
}
