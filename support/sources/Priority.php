<?php

namespace IPS\support;

use IPS\Helpers\Form;
use IPS\Node\Model;
use IPS\Node\Permissions;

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
        $form->add(new Form\Text('priority', $this->priority ?? '', true));
        $form->add(new Form\Color('color', $this->color ?? '', true));
    }
}
