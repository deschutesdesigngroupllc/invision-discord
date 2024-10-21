<?php

namespace IPS\discord;

use IPS\Member;
use IPS\Settings;

class Utils
{
    public static function resolveMemberId(Member|string|null $member = null): ?string
    {
        $result = match (true) {
            is_null($member) => Member::loggedIn(),
            default => $member
        };

        if ($result instanceof Member) {
            return Discord::getProfile($member, 'id');
        }

        return $result;
    }

    public static function computeRolesToSync(Member $member, ?array $groupsIds = null): array
    {
        $finalRoles = collect();

        // Add the base role that everyone should have
        if ($baseRole = Settings::i()->discord_role) {
            $finalRoles->push($baseRole);
        }

        // Get the saved groups roles
        $groupRoles = collect(json_decode(Settings::i()->discord_group_roles ?? '', true))
            ->reject(fn ($id) => $id === -1);

        // Check for null, because we want to also be able to take all roles away if group id's is empty
        if (is_null($groupsIds)) {
            // Use the members currently assigned groups
            $memberGroupRoles = collect($member->groups)->map(fn ($id) => data_get($groupRoles, $id));
        } else {
            // Use the group ids that were explicitly given
            $memberGroupRoles = collect($groupsIds)->map(fn ($id) => data_get($groupRoles, $id));
        }

        $finalRoles->push(...$memberGroupRoles);

        return $finalRoles->flatten()->filter()->unique()->values()->toArray();
    }
}
