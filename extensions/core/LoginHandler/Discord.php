<?php

namespace IPS\discord\extensions\core\LoginHandler;

use IPS\discord\Action;
use IPS\discord\Context;
use IPS\Helpers\Form\Select;
use IPS\Http\Url;
use IPS\Lang;
use IPS\Login;
use IPS\Login\Exception;
use IPS\Login\Handler;
use IPS\Login\Handler\ButtonHandler;
use IPS\Member;
use IPS\Settings;
use Throwable;

use function defined;

if (! defined('\IPS\SUITE_UNIQUE_KEY')) {
    header(($_SERVER['SERVER_PROTOCOL'] ?? 'HTTP/1.0').' 403 Forbidden');
    exit;
}

class Discord extends Handler\OAuth2
{
    use ButtonHandler;

    public bool $pkceSupported = false;

    protected array $_cachedUserData = [];

    public static function getTitle(): string
    {
        return 'Discord';
    }

    public function buttonColor(): string
    {
        return '#2b2d31';
    }

    public function buttonIcon(): string
    {
        return 'discord';
    }

    public function buttonText(): string
    {
        try {
            return Lang::load(Lang::defaultLanguage())->addToStack('discord_sign_in');
        } catch (Exception) {
            return 'Sign In with Discord';
        }
    }

    protected function grantType(): string
    {
        return 'authorization_code';
    }

    protected function scopesToRequest($additional = null): array
    {
        return ['identify', 'email', 'guilds.join'];
    }

    protected function authorizationEndpoint(Login $login): Url
    {
        return Url::external('https://discordapp.com/api/oauth2/authorize');
    }

    protected function tokenEndpoint(): Url
    {
        return Url::external('https://discordapp.com/api/oauth2/token');
    }

    protected function authenticatedUserId(string $accessToken): ?string
    {
        return $this->_userData($accessToken)['id'];
    }

    protected function authenticatedUserName(string $accessToken): ?string
    {
        $name = $this->settings['name_field'] ?? 'username';

        return $this->_userData($accessToken)[$name];
    }

    protected function authenticatedEmail(string $accessToken): ?string
    {
        return $this->_userData($accessToken)['email'];
    }

    protected function authenticatedAvatarHash(string $accessToken): ?string
    {
        return $this->_userData($accessToken)['avatar'];
    }

    public function userProfileName(Member $member): ?string
    {
        if (! ($link = $this->_link($member)) or ($link['token_expires'] and $link['token_expires'] < time())) {
            throw new Exception('Access token expired. Please reauthenticate.', Exception::INTERNAL_ERROR);
        }

        return $this->authenticatedUserName($link['token_access_token']);
    }

    public function userProfilePhoto(Member $member): ?Url
    {
        if (! ($link = $this->_link($member)) or ($link['token_expires'] and $link['token_expires'] < time())) {
            throw new Exception('Access token expired. Please reauthenticate.', Exception::INTERNAL_ERROR);
        }

        $id = $this->authenticatedUserId($link['token_access_token']);
        $hash = $this->authenticatedAvatarHash($link['token_access_token']);

        if (! $hash || ! $id) {
            return null;
        }

        $format = 'png';
        if (mb_substr($hash, 0, 2) == 'a_') {
            $format = 'gif';
        }

        return Url::external("https://cdn.discordapp.com/avatars/$id/$hash.$format");
    }

    public function userDiscordAccount(Member $member): array
    {
        if (! ($link = $this->_link($member)) or ($link['token_expires'] and $link['token_expires'] < time())) {
            throw new Exception('Access token expired. Please reauthenticate.', Exception::INTERNAL_ERROR);
        }

        return $this->_userData($link['token_access_token']);
    }

    public function userLink(string $identifier, ?string $username): ?Url
    {
        return null;
    }

    public function link(?Member $member = null): ?array
    {
        return $this->_link($member ?: Member::loggedIn());
    }

    protected function _userData(string $accessToken): array
    {
        if (isset($this->_cachedUserData[$accessToken])) {
            return $this->_cachedUserData[$accessToken];
        }

        $response = Url::external('https://discord.com/api/users/@me')
            ->request()
            ->setHeaders([
                'Authorization' => "Bearer $accessToken",
            ])
            ->get();

        $data = $response->decodeJson();

        if (! $response->isSuccessful()) {
            throw new Exception($data['message'] ?? 'There was an error while retrieving your Discord profile. Please try again.', Exception::INTERNAL_ERROR);
        }

        return $this->_cachedUserData[$accessToken] = $data;
    }

    public function acpForm(): array
    {
        $parent = parent::acpForm();

        $newFields = [
            1 => 'login_handler_custom_oauth_info',
            'name_field' => new Select('discord_handler_name_field', $this->settings['name_field'] ?? 'username', true, [
                'options' => [
                    'username' => 'Username',
                    'global_name' => 'Display Name',
                ],
            ]),
        ];

        $firstPart = [];
        $secondPart = [];

        foreach ($parent as $key => $value) {
            if ($key === 'client_id') {
                $secondPart = array_slice($parent, array_search('client_id', array_keys($parent)));
                break;
            } else {
                $firstPart[$key] = $value;
            }
        }

        return array_merge($firstPart, $newFields, $secondPart);
    }

    /**
     * @throws Throwable
     */
    public function completeLink(Member $member, mixed $details): void
    {
        parent::completeLink($member, $details);

        Context::i()->process("HANDLER COMPLETE LINK: Syncing $member->name's account.", function () use ($member) {
            if (Action::canPerformAction($member)) {
                Action::sync($member);
            } else if (Settings::i()->discord_automation_sync_add_guests) {
                Action::add($member);
            }
        });
    }

    public function disassociate(?Member $member = null): void
    {
        $member = $member ?? Member::loggedIn();
        Context::i()->process("HANDLER DISASSOCIATE: Removing $member->name's roles.", function () use ($member) {
            if (Action::canPerformAction($member)) {
                if (Settings::i()->discord_automation_sync_kick_disassociate ?? false) {
                    Action::remove($member);
                } else {
                    Action::sync(
                        member: $member,
                        groupsIds: [],
                        removeBaseRole: true
                    );
                }
            }
        });

        parent::disassociate($member);
    }
}
