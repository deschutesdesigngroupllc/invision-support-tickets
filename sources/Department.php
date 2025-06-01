<?php

namespace IPS\support;

use Carbon\CarbonInterval;
use IPS\Db;
use IPS\Helpers\Form;
use IPS\Member;
use IPS\Member\Group;
use IPS\Node\Model;
use IPS\Node\Permissions;
use IPS\Settings;

/**
 * @property-read string $id;
 * @property string $department
 * @property string $email
 * @property int $order
 * @property string|null $groups
 * @property int|null $auto_reply_member_id
 * @property string|null $start_reply
 * @property string|null $office_hours_time_start
 * @property string|null $office_hours_time_end
 * @property string|null $office_hours_timezone
 * @property string|null $office_hours_out
 */
class Department extends Model implements Permissions
{
    protected static array $multitons = [];

    public static string $nodeTitle = 'support_tickets_department';

    protected static array $databaseIdFields = ['support_tickets_departments_id', 'support_tickets_departments_email'];

    public static ?string $databaseTable = 'support_tickets_departments';

    public static string $databaseColumnId = 'id';

    public static ?string $databaseColumnOrder = 'order';

    public static string $databasePrefix = 'support_tickets_departments_';

    public static ?string $permApp = 'support';

    public static ?string $permType = 'departments';

    public static string $permissionLangPrefix = 'support_tickets_departments_';

    public static array $permissionMap = [
        'view' => 'view',
    ];

    protected function get__title(): string
    {
        return $this->department;
    }

    public function form(Form &$form): void
    {
        $form->addHeader('support_tickets_departments_config');
        $form->add(new Form\Text('support_tickets_departments_department', $this->department ?? '', true));
        $form->add(new Form\Select('support_tickets_departments_groups', explode(',', $this->groups ?? '') ?? [], true, [
            'multiple' => true,
            'options' => collect(Group::groups())->toArray(),
        ]));
        $form->add(new Form\YesNo('support_tickets_default_department', Settings::i()->support_tickets_default_department === $this->id && ! blank($this->id) ?? false, true));
        $form->add(new Form\Email('support_tickets_departments_email', $this->email ?? null, false));

        $form->addHeader('support_tickets_departments_replies');
        $form->add(new Form\Member('support_tickets_departments_auto_reply_member_id', $this->auto_reply_member_id ? Member::load($this->auto_reply_member_id) : null, true));
        $form->add(new Form\Editor('support_tickets_departments_start_reply', $this->start_reply ?? null, false, [
            'app' => 'support',
            'key' => 'Reply',
        ]));

        $form->addHeader('support_tickets_departments_office_hours');
        $form->add(new Form\Text('support_tickets_departments_office_hours_time_start', $this->office_hours_time_start ?? null, false, [
            'placeholder' => '8:00',
            'regex' => '/^([0-1]?[0-9]|2[0-3]):[0-5][0-9]+/i',
        ]));
        $form->add(new Form\Text('support_tickets_departments_office_hours_time_end', $this->office_hours_time_end ?? null, false, [
            'placeholder' => '17:00',
            'regex' => '/^([0-1]?[0-9]|2[0-3]):[0-5][0-9]+/i',
        ]));
        $form->add(new Form\Timezone('support_tickets_departments_office_hours_timezone', $this->office_hours_timezone ?? null, true));
        $form->add(new Form\Editor('support_tickets_departments_office_hours_out', $this->office_hours_out ?? null, false, [
            'app' => 'support',
            'key' => 'Reply',
        ]));

    }

    public function formatFormValues(array $values): array
    {
        Settings::i()->changeValues([
            'support_tickets_default_department' => data_get($values, 'support_tickets_default_department', false)
                ? $this->id
                : null,
        ]);

        data_forget($values, 'support_tickets_default_department');

        data_set($values, 'support_tickets_departments_auto_reply_member_id', data_get($values, 'support_tickets_departments_auto_reply_member_id')->member_id);
        data_set($values, 'support_tickets_departments_groups', collect(data_get($values, 'support_tickets_departments_groups'))->implode(','));

        return parent::formatFormValues($values);
    }

    /**
     * @throws \Exception
     */
    public function averageResponseTime(): ?string
    {
        $select = Db::i()->select(
            columns: 'AVG(TIMESTAMPDIFF(SECOND, FROM_UNIXTIME(support_tickets.support_tickets_created_at), FROM_UNIXTIME(support_tickets_replies.first_reply_time))) AS avg_first_response_time_seconds',
            table: Ticket::$databaseTable,
            where: ['support_tickets.support_tickets_department=? AND support_tickets_replies.first_reply_time IS NOT NULL', $this->id],
        );

        $select->join(
            table: Db::i()->select(
                columns: 'support_tickets_replies_ticket_id, MIN(support_tickets_replies_created_at) AS first_reply_time',
                table: Reply::$databaseTable,
                where: ['support_tickets_replies_automated <> 1'],
                group: 'support_tickets_replies_ticket_id'
            ),
            on: 'support_tickets.support_tickets_id=support_tickets_replies.support_tickets_replies_ticket_id',
        );

        $time = abs(round($select->first()));

        if (blank($time) || $time <= 0) {
            return null;
        }

        $interval = CarbonInterval::seconds($time);

        return match (true) {
            $time < 60 => $interval->forHumans(),
            $time < 3600 => CarbonInterval::minutes(round($interval->totalMinutes))->forHumans(),
            default => CarbonInterval::hours(round($interval->totalHours))->forHumans(),
        };
    }
}
