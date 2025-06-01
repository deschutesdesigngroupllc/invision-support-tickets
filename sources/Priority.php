<?php

namespace IPS\support;

use IPS\Helpers\Form;
use IPS\Node\Model;
use IPS\Node\Permissions;
use IPS\Settings;

/**
 * @property-read string $id;
 * @property string $priority
 * @property string $color
 */
class Priority extends Model implements Permissions
{
    protected static array $multitons = [];

    public static string $nodeTitle = 'support_tickets_priority';

    protected static array $databaseIdFields = ['support_tickets_priorities_id'];

    public static ?string $databaseTable = 'support_tickets_priorities';

    public static string $databaseColumnId = 'id';

    public static ?string $databaseColumnOrder = 'order';

    public static string $databasePrefix = 'support_tickets_priorities_';

    public static ?string $permApp = 'support';

    public static ?string $permType = 'priorities';

    public static string $permissionLangPrefix = 'support_tickets_priorities_';

    public static array $permissionMap = [
        'view' => 'view',
    ];

    protected function get__title(): string
    {
        return $this->priority;
    }

    protected function get__badge(): ?array
    {
        $color = <<<HTML
<div class="ipsBadge" style="background-color: $this->color; color: #ffffff">$this->priority</div>
HTML;

        return [
            0 => 'style7',
            1 => $this->priority,
            2 => $color,
        ];
    }

    public function form(Form &$form): void
    {
        $form->add(new Form\Text('support_tickets_priorities_priority', $this->priority ?? '', true));
        $form->add(new Form\Color('support_tickets_priorities_color', $this->color ?? '', true));
        $form->add(new Form\YesNo('support_tickets_default_priority', (string) Settings::i()->support_tickets_default_priority === (string) $this->id && ! blank($this->id) ?? false, true));
    }

    public function formatFormValues(array $values): array
    {
        Settings::i()->changeValues([
            'support_tickets_default_priority' => data_get($values, 'support_tickets_default_priority', false)
                ? $this->id
                : null,
        ]);

        data_forget($values, 'support_tickets_default_priority');

        return parent::formatFormValues($values);
    }
}
