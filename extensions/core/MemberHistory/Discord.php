<?php

namespace IPS\discord\extensions\core\MemberHistory;

use IPS\Extensions\MemberHistoryAbstract;
use IPS\Member;

use function defined;

if (! defined('\IPS\SUITE_UNIQUE_KEY')) {
    header(($_SERVER['SERVER_PROTOCOL'] ?? 'HTTP/1.0').' 403 Forbidden');
    exit;
}

class Discord extends MemberHistoryAbstract
{
    public function getTypes(): array
    {
        return ['sync', 'add', 'remove'];
    }

    public function parseLogType(string $value, array $row): string
    {
        return '';
    }

    public function parseLogData(string $value, array $row): string
    {
        return match (data_get($row, 'log_type')) {
            'add' => Member::loggedIn()->language()->addToStack('discord_member_history_add', true, [
                'sprintf' => Member::load(data_get($row, 'log_by'))->name,
            ]),
            'remove' => Member::loggedIn()->language()->addToStack('discord_member_history_remove', true, [
                'sprintf' => Member::load(data_get($row, 'log_by'))->name,
            ]),
            'sync' => Member::loggedIn()->language()->addToStack('discord_member_history_sync'),
            default => '',
        };
    }
}
