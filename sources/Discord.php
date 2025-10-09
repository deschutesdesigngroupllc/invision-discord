<?php

namespace IPS\discord;

use Illuminate\Http\Client\ConnectionException;
use IPS\discord\Api\Api;
use IPS\discord\extensions\core\LoginHandler\Discord as DiscordHandler;
use IPS\Login\Exception;
use IPS\Login\Handler;
use IPS\Member;
use IPS\Settings;
use Throwable;

class Discord
{
    public static array $botPermissions = [
        'CREATE_INSTANT_INVITE' => 0x00000001,
        'KICK_MEMBERS' => 0x00000002,
        'MANAGE_CHANNELS' => 0x00000010,
        'MANAGE_GUILD' => 0x00000020,
        'VIEW_AUDIT_LOG' => 0x00000080,
        'MANAGE_NICKNAMES' => 0x08000000,
        'MANAGE_ROLES' => 0x10000000,
        'MANAGE_WEBHOOKS' => 0x20000000,
        'MANAGE_EMOJIS' => 0x40000000,
    ];

    /**
     * @throws Throwable
     */
    public static function getGuilds(): mixed
    {
        $api = new Api;

        return $api->asBot()->request(
            url: 'users/@me/guilds'
        );
    }

    public static function getId(Member $member): ?string
    {
        $handler = Discord::handler();

        if (blank($handler)) {
            return null;
        }

        try {
            return data_get($handler->link($member), 'token_identifier');
        } catch (Exception $e) {
            return null;
        }
    }

    public static function hasLinkedAccount(Member $member): bool
    {
        $handler = Discord::handler();

        if (blank($handler)) {
            return false;
        }

        try {
            $link = $handler->link($member);
        } catch (Exception $e) {
            return false;
        }

        return filled($link);
    }

    /**
     * @throws ConnectionException
     */
    public static function enabled(bool $ignoreLicenseKey = false, bool $ignoreBotToken = false): bool
    {
        $handler = Discord::handler();

        $results = filled($handler)
            && data_get($handler->settings, 'client_id')
            && data_get($handler->settings, 'client_secret');

        if (! $ignoreLicenseKey) {
            $results = $results && License::active();
        }

        if (! $ignoreBotToken) {
            $results = $results && Settings::i()->discord_bot_token;
        }

        return $results;
    }

    /**
     * @throws ConnectionException
     */
    public static function enabledForMember(Member $member): bool
    {
        return Discord::enabled()
            && filled(Discord::hasLinkedAccount($member));
    }

    public static function handler(): ?DiscordHandler
    {
        $handler = Handler::findMethod(extensions\core\LoginHandler\Discord::class);

        if (blank($handler)) {
            return null;
        }

        return $handler;
    }
}
