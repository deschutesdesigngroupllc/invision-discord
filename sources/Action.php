<?php

namespace IPS\discord;

use Illuminate\Http\Client\ConnectionException;
use IPS\Db;
use IPS\discord\Api\Guild;
use IPS\discord\sources\Api\Channel;
use IPS\Member;
use IPS\Settings;
use Throwable;
use UnderflowException;

class Action
{
    /**
     * @throws Throwable
     * @throws ConnectionException
     */
    public static function add(Member $member, bool $shouldSync = true): bool
    {
        $data = [];
        if (Settings::i()->discord_automation_sync_nicknames) {
            $data['nick'] = $member->real_name;
        }

        $response = Guild::addMember($member, $data);

        if (blank($response)) {
            return false;
        }

        $member->logHistory(
            app: 'discord',
            type: 'add',
            by: Member::loggedIn()
        );

        Action::setServerStatus($member);

        if ($shouldSync) {
            Action::sync($member);
        }

        return true;
    }

    /**
     * @throws Throwable
     * @throws ConnectionException
     */
    public static function remove(Member $member): bool
    {
        Guild::removeMember($member);

        $member->logHistory(
            app: 'discord',
            type: 'remove',
            by: Member::loggedIn()
        );

        Action::setServerStatus($member, false);

        return true;
    }

    /**
     * @throws Throwable
     * @throws ConnectionException
     */
    public static function sync(Member $member, ?array $groupsIds = null, bool $ignoreRoles = false, bool $removeBaseRole = false): bool
    {
        $data = [];
        if (Settings::i()->discord_automation_sync_nicknames) {
            $data['nick'] = $member->real_name;
        }

        if (! $ignoreRoles) {
            $roles = Utils::computeRolesToSync(
                member: $member,
                groupsIds: $groupsIds,
                removeBaseRole: $removeBaseRole
            );

            $data['roles'] = $roles;
        }

        if (blank($data)) {
            return false;
        }

        $response = Guild::updateMember($member, $data);

        if (is_null($response)) {
            return false;
        }

        $member->logHistory(
            app: 'discord',
            type: 'sync',
            extra: [
                'data' => $data,
            ],
            by: Member::loggedIn()
        );

        Action::setServerStatus($member);

        return true;
    }

    /**
     * Determines if the member is in the server using local storage. This helps
     * us prevent constant API calls to an unknown member (10007).
     *
     * @throws ConnectionException
     * @throws Throwable
     */
    public static function canPerformAction(Member|string|null $member): bool
    {
        if (is_null($member)) {
            return false;
        }

        if (is_string($member)) {
            $member = Member::load($member);
        }

        if (! $member instanceof Member || blank($member->member_id)) {
            return false;
        }

        try {
            $status = Db::i()->select('*', 'discord_members_status', ['discord_members_status_member_id=?', $member->member_id])->first();

            return (bool) data_get($status, 'discord_members_status_in_server') ?? false;
        } catch (UnderflowException) {
            $serverMember = Guild::getMember($member);

            if (blank($serverMember)) {
                Action::setServerStatus($member, false);
            } else {
                Action::setServerStatus($member);
            }

            return filled($serverMember);
        }
    }

    /**
     * Updates the local storage of whether a member is actually in the
     * server or not.
     */
    public static function setServerStatus(Member $member, bool $inServer = true): bool
    {
        Db::i()->insert('discord_members_status', [
            'discord_members_status_member_id' => $member->member_id,
            'discord_members_status_in_server' => $inServer,
        ], true);

        return true;
    }

    /**
     * @throws Throwable
     */
    public static function message(string $channelId, ?string $message = null, array $embeds = []): void
    {
        Channel::createMessage(
            channelId: $channelId,
            message: $message,
            embeds: $embeds
        );
    }
}
