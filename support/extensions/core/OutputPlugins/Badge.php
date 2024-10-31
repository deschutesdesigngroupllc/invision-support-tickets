<?php

namespace IPS\support\extensions\core\OutputPlugins;

use IPS\Extensions\OutputPluginsAbstract;

use function defined;

if (! defined('\IPS\SUITE_UNIQUE_KEY')) {
    header(($_SERVER['SERVER_PROTOCOL'] ?? 'HTTP/1.0').' 403 Forbidden');
    exit;
}

class Badge extends OutputPluginsAbstract
{
    public static bool $canBeUsedInCss = false;

    public static function runPlugin(string $data, array $options): string|array
    {
        $return = [];
        $return['pre'] = '$val = ( '.$data.' instanceof \IPS\support\Ticket ) ? '.$data.' : \IPS\support\Ticket::load( '.$data.' );';

        match (true) {
            isset($options['priority']) => $return['return'] = '$val->getPriorityBadge()',
            isset($options['severity']) => $return['return'] = '$val->getSeverityBadge()',
            isset($options['front']) => $return['return'] = '$val->getStatusBadge("front")',
            default => $return['return'] = '$val->getStatusBadge()'
        };

        return $return;
    }
}
