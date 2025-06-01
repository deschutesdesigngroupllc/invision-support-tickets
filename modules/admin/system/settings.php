<?php

namespace IPS\support\modules\admin\system;

use DomainException;
use Exception;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Collection;
use IPS\Dispatcher;
use IPS\Dispatcher\Controller;
use IPS\Helpers\Form;
use IPS\Http\Url;
use IPS\Member;
use IPS\Output;
use IPS\Request;
use IPS\Settings as IPSSettings;
use IPS\support\License;
use IPS\support\sources\Enums\TicketFilter;

use function defined;

if (! defined('\IPS\SUITE_UNIQUE_KEY')) {
    header(($_SERVER['SERVER_PROTOCOL'] ?? 'HTTP/1.0').' 403 Forbidden');
    exit;
}

class settings extends Controller
{
    public static bool $csrfProtected = true;

    public function execute(): void
    {
        Dispatcher::i()->checkAcpPermission('settings_manage');

        parent::execute();
    }

    protected function manage(): void
    {
        $form = new Form;

        $form->addTab('support_tickets_settings_license_tab');
        $form->add(new Form\Text('support_tickets_license_key', IPSSettings::i()->support_tickets_license_key ?? null, true, [], function ($value) {
            if ($value === IPSSettings::i()->support_tickets_license_key) {
                return;
            }

            $license = new License;
            $result = $license->activate($value);

            if (! $result->successful()) {
                throw new DomainException('The license key you provided is not valid.');
            }

            $data = $result->json();

            IPSSettings::i()->changeValues([
                'support_tickets_instance_id' => data_get($data, 'instance.id'),
            ]);
        }));

        $form->addTab('support_tickets_settings_mail_tab');
        $form->add(new Form\Radio('support_tickets_mailers', IPSSettings::i()->support_tickets_mailers ?? 'none', false, [
            'options' => [
                'none' => 'None',
                'sendgrid' => 'Sendgrid',
            ],
            'descriptions' => [
                'sendgrid' => 'sendgrid_desc',
            ],
        ]));

        $form->addTab('support_tickets_settings_config_tab');
        $form->addHeader('support_tickets_table');
        $form->add(new Form\Select('support_tickets_table_filter', IPSSettings::i()->support_tickets_table_filter ?: null, false, [
            'multiple' => false,
            'options' => Collection::make(TicketFilter::cases())->mapWithKeys(fn (TicketFilter $filter) => [$filter->value => Member::loggedIn()->language()->addToStack($filter->value, $filter->value)])->toArray(),
        ]));

        $form->addHeader('support_tickets_submission');
        $form->add(new Form\Interval('support_tickets_submission_interval', IPSSettings::i()->support_tickets_submission_interval ?? 0, false, [
            'valueAs' => Form\Interval::MINUTES,
            'unlimited' => 0,
            'unlimitedLang' => 'support_tickets_submission_interval_none',
        ]));
        $form->addHeader('support_tickets_commerce');
        $form->add(new Form\YesNo('support_tickets_commerce_enable', IPSSettings::i()->support_tickets_commerce_enable ?? false, false));
        $form->addHeader('support_tickets_notifications');
        $form->add(new Form\Select('support_tickets_notifications_submitted_group', json_decode(IPSSettings::i()->support_tickets_notifications_submitted_group ?? '', true), false, [
            'multiple' => true,
            'options' => Member\Group::groups(),
        ]));

        if ($values = $form->values()) {
            data_set($values, 'support_tickets_notifications_submitted_group', json_encode(data_get($values, 'support_tickets_notifications_submitted_group')));

            $form->saveAsSettings($values);
        }

        Output::i()->sidebar['actions']['clear'] = [
            'primary' => false,
            'icon' => 'trash',
            'title' => 'support_configuration_clear',
            'link' => Url::internal('app=support&module=system&controller=settings')->setQueryString([
                'do' => 'clear',
            ]),
        ];

        Output::i()->title = Member::loggedIn()->language()->addToStack('support_tickets_settings');
        Output::i()->output = $form;
    }

    /**
     * @throws ConnectionException
     * @throws Exception
     */
    public function clear(): void
    {
        Request::i()->confirmedDelete('support_confirm_clear_title', 'support_confirm_clear_message', 'support_confirm_clear');

        $licenseKey = IPSSettings::i()->support_tickets_license_key;
        $instanceId = IPSSettings::i()->support_tickets_instance_id;

        if ($licenseKey && $instanceId) {
            $license = new License;
            $license->deactivate($licenseKey, $instanceId);
        }

        IPSSettings::i()->changeValues([
            'support_tickets_license_key' => null,
            'support_tickets_instance_id' => null,
            'support_tickets_commerce_enable' => false,
            'support_tickets_mailers_sendgrid_apikey' => null,
            'support_tickets_mailers' => null,
        ]);

        Output::i()->redirect(Url::internal('app=support&module=system&controller=settings'), 'support_confirm_clear_success');
    }
}
