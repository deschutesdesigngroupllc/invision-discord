<?php

namespace IPS\discord\extensions\core\FrontNavigation;

use Illuminate\Http\Client\ConnectionException;
use IPS\core\FrontNavigation\FrontNavigationAbstract;
use IPS\discord\Discord;
use IPS\discord\Invite as InviteModel;
use IPS\Dispatcher;
use IPS\Http\Url;
use IPS\Member as MemberClass;
use IPS\Settings;
use OutOfRangeException;

use function defined;

if (! defined('\IPS\SUITE_UNIQUE_KEY')) {
    header(($_SERVER['SERVER_PROTOCOL'] ?? 'HTTP/1.0').' 403 Forbidden');
    exit;
}

class Invite extends FrontNavigationAbstract
{
    public string $defaultIcon = 'discord';

    protected ?InviteModel $invite = null;

    public function __construct(array $configuration, int $id, ?string $permissions, string $menuTypes, ?array $icon, ?int $parent = 0)
    {
        parent::__construct($configuration, $id, $permissions, $menuTypes, $icon, $parent);

        try {
            $this->invite = InviteModel::load(Settings::i()->discord_default_invite_code, 'discord_invites_code');
        } catch (OutOfRangeException) {
            $this->invite = null;
        }
    }

    public static function typeTitle(): string
    {
        return MemberClass::loggedIn()->language()->addToStack('frontnavigation_discord');
    }

    /**
     * @throws ConnectionException
     */
    public static function isEnabled(): bool
    {
        return Discord::enabled();
    }

    /**
     * @throws ConnectionException
     */
    public function canAccessContent(): bool
    {
        return Discord::enabled() && filled($this->invite);
    }

    public function title(): string
    {
        return MemberClass::loggedIn()->language()->addToStack('frontnavigation_discord');
    }

    public function link(): Url
    {
        if (blank($this->invite)) {
            return Url::internal('');
        }

        return $this->invite->url();
    }

    public function active(): bool
    {
        return Dispatcher::i()->application->directory === 'discord';
    }

    public function children(bool $noStore = false): ?array
    {
        return null;
    }
}
