<?php

namespace IPS\support;

use IPS\Helpers\Form;
use IPS\Member;
use IPS\Member\Group;
use IPS\Node\Model;
use IPS\Node\Permissions;
use IPS\Settings;

/**
 * @property-read string $id;
 * @property string $department
 * @property string $groups
 * @property int $auto_reply_member_id
 * @property string $start_reply
 */
class Department extends Model implements Permissions
{
    protected static array $multitons = [];

    public static string $nodeTitle = 'support_tickets_department';

    protected static array $databaseIdFields = ['support_tickets_departments_id'];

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

        $form->addHeader('support_tickets_departments_replies');
        $form->add(new Form\Member('support_tickets_departments_auto_reply_member_id', $this->auto_reply_member_id ? Member::load($this->auto_reply_member_id) : null, false));
        $form->add(new Form\Editor('support_tickets_departments_start_reply', $this->start_reply ?? null, false, [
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
}
