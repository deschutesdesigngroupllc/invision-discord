<?php

namespace IPS\discord\Api;

use IPS\discord\Utils;
use IPS\Member;
use IPS\Settings;
use Throwable;

class Guild extends Api
{
    /**
     * @throws Throwable
     */
    public static function getGuild(?string $id = null, ?array $query = null): ?array
    {
        $gid = $id ?? Settings::i()->discord_server;

        $api = new Api;

        return $api->asBot()->request(
            url: "guilds/$gid",
            query: $query
        );
    }

    /**
     * @throws Throwable
     */
    public static function getChannels(?string $id = null, ?array $query = null)
    {
        $gid = $id ?? Settings::i()->discord_server;

        $api = new Api;

        return $api->asBot()->request(
            url: "guilds/$gid/channels",
            query: $query
        );
    }

    /**
     * @throws Throwable
     */
    public static function getRoles(?string $id = null, bool $includeManaged = false): ?array
    {
        $gid = $id ?? Settings::i()->discord_server;

        $api = new Api;

        $response = $api->asBot()->request(
            url: "guilds/$gid/roles"
        );

        if (is_null($response)) {
            return null;
        }

        return collect($response)->filter(function ($role) use ($gid, $includeManaged) {
            if ($includeManaged) {
                return true;
            }

            return (int) $role['managed'] !== 1 && (string) $role['id'] !== (string) $gid;
        })->toArray();
    }

    /**
     * @throws Throwable
     */
    public static function updateGuildRoles(array $data, ?string $id = null): ?array
    {
        $gid = $id ?? Settings::i()->discord_server;

        $api = new Api;

        return $api->asBot()->request(
            url: "guilds/$gid/roles",
            method: 'PATCH',
            body: $data
        );
    }

    /**
     * @throws Throwable
     */
    public static function getMembers(?string $id = null, ?array $query = null): ?array
    {
        $gid = $id ?? Settings::i()->discord_server;

        $api = new Api;

        return $api->asBot()->request(
            url: "guilds/$gid/members",
            query: $query
        );
    }

    /**
     * @throws Throwable
     */
    public static function getMember(Member|string $member, ?string $id = null): ?array
    {
        $gid = $id ?? Settings::i()->discord_server;
        $mid = Utils::resolveMemberId($member);

        $api = new Api;

        return $api->asBot()->request(
            url: "guilds/$gid/members/$mid"
        );
    }

    /**
     * @throws Throwable
     */
    public static function addMember(Member|string $member, array $data, ?string $id = null): ?array
    {
        $gid = $id ?? Settings::i()->discord_server;
        $mid = Utils::resolveMemberId($member);

        $api = new Api;

        return $api->withMember($member)->asBot()->request(
            url: "guilds/$gid/members/$mid",
            method: 'PUT',
            body: $data,
            mergeMemberAccessToken: true
        );
    }

    /**
     * @throws Throwable
     */
    public static function updateMember(Member|string $member, array $data, ?string $id = null): ?array
    {
        $gid = $id ?? Settings::i()->discord_server;
        $mid = Utils::resolveMemberId($member);

        $api = new Api;

        return $api->asBot()->request(
            url: "guilds/$gid/members/$mid",
            method: 'PATCH',
            body: $data
        );
    }

    /**
     * @throws Throwable
     */
    public static function removeMember(Member|string $member, ?string $id = null): ?array
    {
        $gid = $id ?? Settings::i()->discord_server;
        $mid = Utils::resolveMemberId($member);

        $api = new Api;

        return $api->asBot()->request(
            url: "guilds/$gid/members/$mid",
            method: 'DELETE'
        );
    }
}
