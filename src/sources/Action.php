<?php

namespace IPS\discord;

use Illuminate\Http\Client\ConnectionException;
use IPS\Member;
use IPS\Patterns\Singleton;
use Throwable;

class Action extends Singleton
{
    /**
     * @throws Throwable
     * @throws ConnectionException
     */
    public static function add(Member $member, bool $shouldSync = true): bool
    {
        $response = Guild::addMember($member);

        if (blank($response)) {
            return false;
        }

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

        return true;
    }

    /**
     * @throws Throwable
     * @throws ConnectionException
     */
    public static function sync(Member $member, ?array $groupsIds = null, bool $ignoreRoles = false): bool
    {
        $data = [
            'nick' => $member->name,
        ];

        if (! $ignoreRoles) {
            $roles = Utils::computeRolesToSync($member, $groupsIds);

            $data['roles'] = $roles;
        }

        $response = Guild::updateMember($member, $data);

        if (blank($response)) {
            return false;
        }

        return true;
    }
}
