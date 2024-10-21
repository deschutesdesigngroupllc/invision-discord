<?php

namespace IPS\discord;

use IPS\discord\extensions\core\LoginHandler\Discord as DiscordHandler;
use IPS\Login\Handler;
use IPS\Member;
use IPS\Patterns\Singleton;
use IPS\Settings;

class Discord extends Singleton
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

    public static function getGuilds(): mixed
    {
        $api = new Api();
        $response = $api->asBot()->request(
            url: 'users/@me/guilds'
        );

        if (blank($response)) {
            return null;
        }

        return $response;
    }

    public static function getProfile(?Member $member = null, ?string $key = null, mixed $default = null): string|array|null
    {
        $member = $member ?? Member::loggedIn();

        $handler = Discord::handler();

        if (blank($handler)) {
            return null;
        }

        try {
            $profile = $handler->userDiscordAccount($member);
        } catch (\IPS\Login\Exception $e) {
            return null;
        }

        if (blank($profile)) {
            return null;
        }

        if (filled($key) && isset($profile[$key])) {
            return data_get($profile, $key, value($default));
        }

        return $profile;
    }

    public static function enabled(): bool
    {
        return Discord::handler()
            && Settings::i()->discord_client_id
            && Settings::i()->discord_client_secret
            && Settings::i()->discord_bot_token;
    }

    public static function enabledForMember(Member $member): bool
    {
        return Discord::enabled()
            && filled(Discord::getProfile($member));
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
