<?php

namespace IPS\discord\Api;

use IPS\Settings;
use Throwable;

class Admin extends Api
{
    /**
     * @throws Throwable
     */
    public static function getAuditLog(?string $id = null)
    {
        $gid = $id ?? Settings::i()->discord_server;

        $api = new Api;

        $response = $api->asBot()->request(
            url: "guilds/$gid/audit-logs",
            query: [
                'limit' => 100,
            ]
        );

        if (blank($response)) {
            return null;
        }

        return $response;
    }
}
