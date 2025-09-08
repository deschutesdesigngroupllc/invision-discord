<?php

namespace IPS\discord\Api;

use IPS\Settings;
use Throwable;

class Admin extends Api
{
    /**
     * @throws Throwable
     */
    public static function getAuditLog(?string $id = null): ?array
    {
        $gid = $id ?? Settings::i()->discord_server;

        $api = new Api;

        return $api->asBot()->request(
            url: "guilds/$gid/audit-logs",
            query: [
                'limit' => 100,
            ]
        );
    }
}
