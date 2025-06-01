<?php

namespace IPS\support;

use DateInterval;
use ErrorException;
use Exception;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use IPS\Application;
use IPS\DateTime;
use IPS\Db;
use IPS\Helpers\Form;
use IPS\Http\Url;
use IPS\Member;
use IPS\nexus\Invoice;
use IPS\nexus\Purchase;
use IPS\Node\Model;
use IPS\Notification;
use IPS\Patterns\ActiveRecord;
use IPS\Patterns\ActiveRecordIterator;
use IPS\Settings;
use IPS\support\sources\Actions\CreateReply;
use IPS\support\sources\Enums\TicketStatus;
use IPS\Theme;
use OutOfRangeException;

/**
 * @property-read string $id
 * @property int $member_id
 * @property int $assigned_member_id
 * @property string $subject
 * @property string $content
 * @property string $notes
 * @property string $status
 * @property string $department
 * @property string $priority
 * @property string $severity
 * @property string $purchase_ids
 * @property string $created_at
 * @property string $updated_at
 */
class Ticket extends Model
{
    protected static array $multitons = [];

    public static ?array $ownerTypes = ['member' => 'member_id'];

    public static string $nodeTitle = 'support_tickets';

    public static ?string $subnodeClass = Reply::class;

    protected static array $databaseIdFields = ['support_tickets_id'];

    public static ?string $databaseTable = 'support_tickets';

    public static ?string $databaseColumnOrder = 'updated_at';

    public static string $databaseColumnId = 'id';

    public static string $databasePrefix = 'support_tickets_';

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

        $purchases = collect(Purchase::loadByOwner($this->member_id));

        if (Settings::i()->support_tickets_commerce_enable && filled($purchases) && filled($this->member_id)) {
            $form->add(new Form\Select('support_tickets_purchase_ids', $this->purchase_ids ? json_decode($this->purchase_ids, true) : -1, false, [
                'unlimited' => -1,
                'unlimitedLang' => 'support_tickets_purchase_ids_none',
                'multiple' => true,
                'options' => $purchases->sort(fn (Purchase $purchase) => $purchase->start)->mapWithKeys(function (Purchase $purchase) {
                    return [$purchase->id => Ticket::getPurchaseName($purchase)];
                })->toArray(),
            ]));
        }

        $form->add(new Form\Editor('support_tickets_content', $this->content ?? '', true, [
            'app' => 'support',
            'key' => 'Ticket',
            'autoSaveKey' => optional($this->id, fn ($id) => "support_ticket_$id") ?? "support_ticket_$ticketHash",
        ]));
        $form->add(new Form\Select('support_tickets_status', $this->status ?? 'new', true, [
            'options' => collect(TicketStatus::cases())->mapWithKeys(fn (TicketStatus $status) => [$status->value => $status->getLabel()])->toArray(),
        ]));
        $form->add(new Form\Node('support_tickets_department', $this->department ?? Settings::i()->support_tickets_default_department ?? null, true, [
            'class' => Department::class,
        ]));
        $form->add(new Form\Node('support_tickets_priority', $this->priority ?? Settings::i()->support_tickets_default_priority ?? null, true, [
            'class' => Priority::class,
        ]));
        $form->add(new Form\Node('support_tickets_severity', $this->severity ?? Settings::i()->support_tickets_default_severity ?? null, true, [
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
        $department = data_get($values, 'support_tickets_department');
        if (filled($department) && $department instanceof Department) {
            data_set($values, 'support_tickets_department', $department->id);
        }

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

        $purchaseIds = data_get($values, 'support_tickets_purchase_ids');
        if (array_key_exists('support_tickets_purchase_ids', $values)) {
            if ($purchaseIds === -1) {
                data_set($values, 'support_tickets_purchase_ids', null);
            } else {
                data_set($values, 'support_tickets_purchase_ids', json_encode($purchaseIds));
            }
        }

        return parent::formatFormValues($values);
    }

    /**
     * @throws Exception
     */
    public function save(): void
    {
        $new = $this->_new;

        if ($new) {
            $this->created_at = DateTime::create()->getTimestamp();

            if (blank($this->member_id)) {
                $this->member_id = Member::loggedIn()->member_id;
            }

            $interval = Settings::i()->support_tickets_submission_interval ?? null;
            if (filled($interval) && (int) $interval !== 0 && ! Member::loggedIn()->isAdmin()) {
                $date = DateTime::create()->sub(new DateInterval("PT{$interval}M"))->getTimestamp();

                if (Db::i()->select('support_tickets_created_at', Ticket::$databaseTable, ['support_tickets_created_at>?', $date])->count()) {
                    throw new Exception('You have exceed the amount of tickets that can be submitted in the configured time interval.', 429);
                }
            }
        }

        $this->updated_at = DateTime::create()->getTimestamp();

        $changes = $this->changed;

        parent::save();

        if ($new) {
            $notification = new Notification(Application::load('support'), 'support_ticket_submitted', $this, [$this]);
            $notification->recipients->attach(Member::load($this->member_id));
            $notification->send();

            $notificationCreatedRecipients = Collection::make();
            $mainGroups = collect(json_decode(Settings::i()->support_tickets_notifications_submitted_group ?? '', true));
            $departmentGroups = collect(explode(',', $this->department()->groups ?? ''));

            if ($mainGroups->isNotEmpty()) {
                $mainGroups->each(function ($groupId) use (&$notificationCreatedRecipients) {
                    $notificationCreatedRecipients = $notificationCreatedRecipients->merge(iterator_to_array(new ActiveRecordIterator(
                        iterator: Db::i()->select('*', Member::$databaseTable, ['member_group_id=? OR FIND_IN_SET( ?, mgroup_others )', $groupId, $groupId]),
                        classname: Member::class
                    )));
                });
            }

            if ($departmentGroups->isNotEmpty()) {
                $departmentGroups->each(function ($groupId) use (&$notificationCreatedRecipients) {
                    $notificationCreatedRecipients = $notificationCreatedRecipients->merge(iterator_to_array(new ActiveRecordIterator(
                        iterator: Db::i()->select('*', Member::$databaseTable, ['member_group_id=? OR FIND_IN_SET( ?, mgroup_others )', $groupId, $groupId]),
                        classname: Member::class
                    )));
                });
            }

            $notificationCreatedRecipients = $notificationCreatedRecipients
                ->filter()
                ->unique()
                ->values();

            if ($notificationCreatedRecipients->isNotEmpty()) {
                $notification = new Notification(Application::load('support'), 'support_ticket_created', $this, [$this]);
                $notificationCreatedRecipients->each(fn (Member $member) => $notification->recipients->attach($member));
                $notification->send();
            }

            if ($department = $this->department()) {
                if (filled($department->start_reply) && filled($department->auto_reply_member_id)) {
                    CreateReply::handle($this, [
                        'content' => $department->start_reply,
                        'member_id' => $department->auto_reply_member_id,
                        'automated' => 1,
                    ]);
                }
            }

            if ($this->outOfOffice()) {
                if (filled($department->office_hours_time_start) && filled($department->office_hours_time_end) && filled($department->office_hours_out)) {
                    CreateReply::handle($this, [
                        'content' => $department->office_hours_out,
                        'member_id' => $department->auto_reply_member_id,
                        'automated' => 1,
                    ]);
                }
            }
        }

        if (data_get($changes, 'status') === TicketStatus::CLOSED->value) {
            $notification = new Notification(Application::load('support'), 'support_ticket_closed', $this, [$this]);
            $notification->recipients->attach(Member::load($this->member_id));
            $notification->send();
        }

        if (data_get($changes, 'status') === TicketStatus::SOLVED->value) {
            $notification = new Notification(Application::load('support'), 'support_ticket_solved', $this, [$this]);
            $notification->recipients->attach(Member::load($this->member_id));
            $notification->send();
        }

        if (data_get($changes, 'status') === TicketStatus::ON_HOLD->value) {
            $notification = new Notification(Application::load('support'), 'support_ticket_hold', $this, [$this]);
            $notification->recipients->attach(Member::load($this->member_id));
            $notification->send();
        }

        if (array_key_exists('assigned_member_id', $changes) && filled(data_get($changes, 'assigned_member_id'))) {
            $notification = new Notification(Application::load('support'), 'support_ticket_assigned', $this, [$this]);
            $notification->recipients->attach(Member::load($this->assigned_member_id));
            $notification->send();
        }
    }

    public static function newUrl(): Url|string|null
    {
        return Url::internal('app=support&module=tickets&controller=tickets&do=new', 'front', 'create_support_ticket');
    }

    public static function viewUrl(): Url|string|null
    {
        return Url::internal('app=support&module=tickets&controller=tickets', 'front', 'support_tickets');
    }

    public function adminUrl(): Url|string|null
    {
        return Url::internal("app=support&module=system&controller=tickets&do=view&id=$this->id", 'admin');
    }

    public function url(): Url|string|null
    {
        return Url::internal("app=support&module=tickets&controller=tickets&do=view&id=$this->id", 'front', 'view_support_ticket');
    }

    public function canReply(): bool
    {
        return in_array(TicketStatus::from($this->status), [
            TicketStatus::NEW,
            TicketStatus::OPEN,
            TicketStatus::PENDING,
            TicketStatus::ON_HOLD,
        ]);
    }

    public function canClose(): bool
    {
        return in_array(TicketStatus::from($this->status), [
            TicketStatus::NEW,
            TicketStatus::OPEN,
            TicketStatus::PENDING,
            TicketStatus::ON_HOLD,
        ]);
    }

    public function canReopen(): bool
    {
        return in_array(TicketStatus::from($this->status), [
            TicketStatus::CLOSED,
            TicketStatus::SOLVED,
        ]);
    }

    public function canSolve(): bool
    {
        return in_array(TicketStatus::from($this->status), [
            TicketStatus::NEW,
            TicketStatus::OPEN,
            TicketStatus::PENDING,
            TicketStatus::ON_HOLD,
        ]);
    }

    /**
     * @throws Exception
     */
    public function close(): static
    {
        $this->status = TicketStatus::CLOSED->value;
        $this->save();

        return $this;
    }

    /**
     * @throws Exception
     */
    public function solve(): static
    {
        $this->status = TicketStatus::SOLVED->value;
        $this->save();

        return $this;
    }

    /**
     * @throws Exception
     */
    public function reopen(): static
    {
        $this->status = TicketStatus::PENDING->value;
        $this->save();

        return $this;
    }

    public function getPurchases(): array
    {
        return collect(json_decode($this->purchase_ids, true) ?? [])->mapWithKeys(function ($id) {
            try {
                $purchase = Purchase::load($id);
            } catch (OutOfRangeException $exception) {
                return [];
            }

            try {
                /** @var Invoice $invoice */
                $invoice = $purchase->original_invoice;

                $frontUrl = $invoice->url();
                $adminUrl = $invoice->acpUrl();
            } catch (OutOfRangeException $exception) {
                $invoice = null;
            }

            return [$id => [
                'name' => Ticket::getPurchaseName($purchase),
                'front_invoice_url' => $frontUrl ?? null,
                'admin_invoice_url' => $adminUrl ?? null,
            ]];
        })->toArray();
    }

    public static function getPurchaseName(string|int|Purchase $id): string
    {
        try {
            $purchase = $id instanceof Purchase
                ? $id
                : Purchase::load($id);
        } catch (OutOfRangeException $exception) {
            return '-';
        }

        $date = $purchase->start?->format('m/d/Y') ?? 'No Start Date';
        $expires = $purchase->expire?->format('m/d/Y') ?? 'Does Not Expire';
        $name = $purchase->name;

        return "$name - Purchased: $date - Expires: $expires";
    }

    /**
     * @throws ErrorException
     */
    public function getStatusBadge($location = 'admin'): string
    {
        $status = TicketStatus::from($this->status);

        return Theme::i()->getTemplate('global', 'support', 'global')->ticketBadge(
            badgeType: $status->getBadge(),
            name: $status->getLabel($location),
            style: 'text-wrap: nowrap'
        );
    }

    /**
     * @throws ErrorException
     */
    public function getPriorityBadge(): string
    {
        $priority = $this->priority();

        if (blank($priority)) {
            return '-';
        }

        return Theme::i()->getTemplate('global', 'support', 'global')->ticketBadge(
            badgeType: null,
            name: $priority->priority,
            style: "background-color: $priority->color; color: #ffffff; text-wrap: nowrap;"
        );
    }

    /**
     * @throws ErrorException
     */
    public function getSeverityBadge(): string
    {
        $severity = $this->severity();

        if (blank($severity)) {
            return '-';
        }

        return Theme::i()->getTemplate('global', 'support', 'global')->ticketBadge(
            badgeType: null,
            name: $severity->severity,
            style: "background-color: $severity->color; color: #ffffff; text-wrap: nowrap;"
        );
    }

    public function latestReply(): ?Reply
    {
        return collect($this->children())->last();
    }

    public function staff(): ?Member
    {
        if (blank($this->assigned_member_id)) {
            return null;
        }

        return Member::load($this->assigned_member_id);
    }

    public function customer(): ?Member
    {
        if (blank($this->member_id)) {
            return null;
        }

        return Member::load($this->member_id);
    }

    public function department(): ?Department
    {
        if (blank($this->department)) {
            return null;
        }

        try {
            return Department::load($this->department);
        } catch (OutOfRangeException $exception) {
            return null;
        }
    }

    public function severity(): ?Severity
    {
        if (blank($this->severity)) {
            return null;
        }

        try {
            return Severity::load($this->severity);
        } catch (OutOfRangeException $exception) {
            return null;
        }
    }

    public function priority(): ?Priority
    {
        if (blank($this->priority)) {
            return null;
        }

        try {
            return Priority::load($this->priority);
        } catch (OutOfRangeException $exception) {
            return null;
        }
    }

    public function author(): Member|ActiveRecord
    {
        return Member::load($this->member_id);
    }

    public function outOfOffice(): bool
    {
        if (blank($this->created_at)) {
            return false;
        }

        $member = $this->author();
        if (blank($member) || blank($member->member_id)) {
            return false;
        }

        $department = $this->department();
        if (blank($department)) {
            return false;
        }

        $start = $department->office_hours_time_start;
        $end = $department->office_hours_time_end;
        if (blank($start) || blank($end)) {
            return false;
        }

        $timezone = $department->office_hours_timezone ?? 'UTC';
        $today = Carbon::today();
        $startTime = $today->copy()->setTimeFrom($start)->shiftTimezone($timezone);
        $endTime = $today->copy()->setTimeFrom($end)->shiftTimezone($timezone);
        $submitted = Carbon::parse($this->created_at)->setTimezone($timezone);

        return ! $submitted->isBetween($startTime, $endTime);
    }
}
