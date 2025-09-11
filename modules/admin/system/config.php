<?php

namespace IPS\discord\modules\admin\system;

use DomainException;
use Exception;
use IPS\Db;
use IPS\discord\Action;
use IPS\discord\Api\Api;
use IPS\discord\Api\Guild;
use IPS\discord\Context;
use IPS\discord\Discord;
use IPS\discord\DiscordMember;
use IPS\discord\Enums\MemberListenerEvent;
use IPS\discord\Exceptions\DiscordException;
use IPS\discord\Invite;
use IPS\discord\InviteRequest;
use IPS\discord\License;
use IPS\discord\Utils;
use IPS\Dispatcher;
use IPS\Dispatcher\Controller;
use IPS\Helpers\Form;
use IPS\Helpers\MultipleRedirect;
use IPS\Helpers\Wizard;
use IPS\Http\Url;
use IPS\Log;
use IPS\Member;
use IPS\Output;
use IPS\Request;
use IPS\Settings;
use Throwable;

use function count;
use function defined;
use function is_array;

if (! defined('\IPS\SUITE_UNIQUE_KEY')) {
    header(($_SERVER['SERVER_PROTOCOL'] ?? 'HTTP/1.0').' 403 Forbidden');
    exit;
}

class config extends Controller
{
    public static bool $csrfProtected = true;

    public function execute(): void
    {
        Dispatcher::i()->checkAcpPermission('config_manage');

        parent::execute();
    }

    protected function manage(): void
    {
        $wizard = new Wizard([
            'discord_config_wizard_step_license' => function () {
                $form = new Form('discord_config_wizard_step_license', 'next');

                $form->addHtml(<<<'HTML'
<div class="ipsBox--padding">
    <div class="i-font-weight_bold">Step 1: Enter License Key</div>
    <div class="i-margin-top_1">Please enter the license key provided to you by Deschutes Design Group LLC. If you need to access or manage your license, you can log in to your account anytime at <a href="https://store.deschutesdesigngroup.com/billing" target="_blank">https://store.deschutesdesigngroup.com/billing</a>.</div>
</div>
HTML);
                $form->add(new Form\Text('discord_license_key', Settings::i()->discord_license_key ?? null, true, [], function ($value) {
                    if ($value === Settings::i()->discord_license_key) {
                        return;
                    }

                    $result = License::activate($value);

                    if (! $result->successful()) {
                        throw new DomainException('The license key you provided is not valid.');
                    }

                    $data = $result->json();

                    Settings::i()->changeValues([
                        'discord_license_instance_id' => data_get($data, 'instance.id'),
                    ]);
                }));

                if ($values = $form->values()) {
                    $form->saveAsSettings($values);

                    return $values;
                }

                return $form;
            },
            'discord_config_wizard_step1' => function () {
                $form = new Form('discord_config_wizard_step1_form', 'next');

                if (! Discord::enabled(
                    ignoreLicenseKey: true,
                    ignoreBotToken: true
                )) {
                    $form->error = Member::loggedIn()->language()->addToStack('discord_config_wizard_error_login_handler');
                }

                $loginHandlerUrl = Url::internal('app=core&module=settings&controller=login&do=form', 'admin');

                $form->addHtml(<<<HTML
<div class="ipsBox--padding">
    <div class="i-font-weight_bold">Step 2: Enter Discord Application Details</div>
    <ol class="i-margin-top_1">
        <li>1. Go to the Discord <a href="https://discord.com/developers/applications" target="_blank">Developer Portal</a> and create a new application. Follow the prompts to set up your application.</li>
        <li>2. In Invision Community, create a new <a href="$loginHandlerUrl" target="_blank">login handler</a> and select Discord as the authentication method. Enter the <span class="i-font-weight_bold">Client ID</span> and <span class="i-font-weight_bold">Client Secret</span> you received when creating your Discord application. You can find these under the <span class="i-font-weight_bold">OAuth2</span> tab of the Discord Developer Portal.</li>
        <li>3. Obtain your Bot Token from the <span class="i-font-weight_bold">Bot</span> tab in the Discord Developer Portal and enter it in the appropriate field below.</li>
        <li>4. If you'd like to manage your Discord server directly from Invision Community, enable the <span class="i-font-weight_bold">Server Members Intent</span> under the <span class="i-font-weight_bold">Bot</span> tab in the Discord Developer Portal. This will allow your bot to access and manage information about server members.</li>
    </ol>
</div>
HTML);
                $form->add(new Form\Text('discord_bot_token', Settings::i()->discord_bot_token ?? null, true, [], function ($botToken) {
                    try {
                        $api = new Api;
                        $api->asBot($botToken)
                            ->throwErrors()
                            ->request(
                                url: 'oauth2/applications/@me',
                            );
                    } catch (Exception $e) {
                        throw new DomainException('The bot token you provided is not valid.');
                    }
                }));

                if ($values = $form->values()) {
                    $form->saveAsSettings($values);

                    return $values;
                }

                return $form;
            },
            'discord_config_wizard_step2' => function (array $data) {
                if (! Discord::enabled()) {
                    return null;
                }

                $guilds = Discord::getGuilds() ?? [];

                $mappedGuilds = [];
                foreach ($guilds as $guild) {
                    $mappedGuilds[$guild['id']] = $guild['name'];
                }

                $form = new Form('discord_config_wizard_step2_form', 'next');

                $form->addHtml(<<<'HTML'
<div class="ipsBox--padding">
    <div class="i-font-weight_bold">Step 3: Add Discord Application/Bot To Server</div>
    <ol class="i-margin-top_1">
        <li>1. If you wish to manage your Discord server from Invision Community, select <span class="i-font-weight_bold">Add Bot to Server</span>. Follow the Discord instructions to add the bot to the server.</li>
        <li>2. If you do not wish to manage your Discord server from Invision Community and only wish to allow members to log in using Discord, disable <span class="i-font-weight_bold">Enable Server Integration</span>.</li>
        <li>3. When the Bot is added to the server, it will create a new Discord role specifically for the Bot to use. You should ensure this role is moved to the top of the role list in your Discord server settings to allow proper function.</li>
        <li>4. Once the Discord bot has been added to the server, refresh the page and select it from the <span class="i-font-weight_bold">Server</span> dropdown list.</li>
    </ol>
</div>
HTML);

                $form->add(new Form\YesNo('discord_server_integration', Settings::i()->discord_server_integration ?? true, true, [
                    'togglesOn' => ['discord_server'],
                ]));
                $form->add(new Form\Select('discord_server', Settings::i()->discord_server ?? null, true, [
                    'multiple' => false,
                    'options' => $mappedGuilds,
                ], null, null, null, 'discord_server'));

                if ($values = $form->values()) {
                    $guildId = data_get($values, 'discord_server');
                    $botToken = Settings::i()->discord_bot_token ?? null;

                    if ((data_get($values, 'discord_server_integration') ?? false) && filled($guildId) && filled($botToken)) {
                        $api = new Api;
                        $bot = $api->asBot($botToken)
                            ->throwErrors()
                            ->request(
                                url: 'oauth2/applications/@me',
                            );

                        $roles = Guild::getRoles(
                            id: data_get($data, 'discord_server'),
                            includeManaged: true
                        ) ?? [];

                        $botRole = collect($roles)->firstWhere('name', data_get($bot, 'name'));

                        if (filled($botRole)) {
                            Guild::updateGuildRoles(
                                data: [[
                                    'id' => data_get($botRole, 'id'),
                                    'position' => 0,
                                ]],
                                id: $guildId
                            );
                        }
                    }

                    $form->saveAsSettings($values);

                    return $values;
                }

                $handler = Discord::handler();

                $addServerUrl = Url::external('https://discordapp.com/api/oauth2/authorize')->setQueryString([
                    'scope' => 'bot',
                    'client_id' => data_get($handler->settings, 'client_id'),
                    'permissions' => array_sum(Discord::$botPermissions),
                ]);

                $form->addButton('discord_config_wizard_step2_add_server', 'link', $addServerUrl, 'ipsButton ipsButton--secondary', [
                    'target' => '_blank',
                ]);

                return $form;
            },
            'discord_config_wizard_step3' => function ($data) {
                if (! Discord::enabled()) {
                    return null;
                }

                $roles = Guild::getRoles(data_get($data, 'discord_server')) ?? [];

                $mappedRoles = [];
                foreach ($roles as $role) {
                    $mappedRoles[$role['id']] = $role['name'];
                }

                $form = new Form('discord_config_wizard_step3_form', 'next');

                $form->addHtml(<<<'HTML'
<div class="ipsBox--padding">
    <div class="i-font-weight_bold">Step 4: Define Roles</div>
    <div class="i-margin-top_1">With server integration enabled, each member who logs into Invision Community using Discord can be automatically assigned a default Discord role. Additionally, within the Invision Community group settings, you can map Discord roles to specific Invision Community groups. This allows you to designate a default role for all Discord users who are members of your Invision Community site.</div>
</div>
HTML);

                $form->add(new Form\Select('discord_role', Settings::i()->discord_role ?? null, true, [
                    'multiple' => false,
                    'options' => $mappedRoles,
                ]));

                if ($values = $form->values()) {
                    $form->saveAsSettings($values);

                    return $values;
                }

                return $form;
            },
            'discord_config_wizard_step4' => function () {
                $form = new Form('discord_config_wizard_step4_form');

                $form->addHtml(<<<'HTML'
<div class='i-padding_3'><div class='ipsTitle ipsTitle--h1 i-text-align_center'>All Done!</div><div class='i-text-align_center i-padding-top_2'>Your configuration has been successfully saved.</div></div>
HTML);
                $form->actionButtons = [];

                return $form;
            },
        ], Url::internal('app=discord&modules=system&controller=config'));

        Output::i()->sidebar['actions']['clear'] = [
            'primary' => false,
            'icon' => 'trash',
            'title' => 'discord_configuration_clear',
            'data' => [
                'delete' => '',
                'delete-message' => Member::loggedIn()->language()->addToStack('discord_confirm_clear_title'),
                'delete-warning' => Member::loggedIn()->language()->addToStack('discord_confirm_clear_message'),
            ],
            'link' => Url::internal('app=discord&module=system&controller=config')->setQueryString([
                'do' => 'clear',
            ]),
        ];

        Output::i()->sidebar['actions']['sync'] = [
            'primary' => false,
            'icon' => 'arrows-rotate',
            'title' => 'discord_configuration_sync',
            'link' => Url::internal('app=discord&module=system&controller=config')->setQueryString([
                'do' => 'sync',
                'state' => 'start',
            ]),
        ];

        Output::i()->title = Member::loggedIn()->language()->addToStack('discord_config_wizard');
        Output::i()->output = $wizard;
    }

    /**
     * @throws Exception
     */
    public function clear(): void
    {
        Request::i()->confirmedDelete('discord_confirm_clear_title', 'discord_confirm_clear_message', 'discord_confirm_clear');

        $licenseKey = Settings::i()->discord_license_key;
        $instanceId = Settings::i()->discord_license_instance_id;

        if ($licenseKey && $instanceId) {
            License::deactivate($licenseKey, $instanceId);
        }

        Db::i()->delete(Invite::$databaseTable);
        Db::i()->delete(InviteRequest::$databaseTable);

        Settings::i()->changeValues([
            'discord_automation_sync_limit' => 1000,
            'discord_automation_sync_member_events' => json_encode(collect(MemberListenerEvent::cases())
                ->map(fn (MemberListenerEvent $event) => $event->value)
                ->toArray()),
            'discord_automation_sync_nicknames' => 1,
            'discord_automation_sync_unassigned_roles' => 'keep',
            'discord_bot_token' => null,
            'discord_default_invite_code' => null,
            'discord_group_roles' => null,
            'discord_license_instance_id' => null,
            'discord_license_key' => null,
            'discord_role' => null,
            'discord_server' => null,
            'discord_server_integration' => 1,
            'discord_widget_settings' => null,
        ]);

        Output::i()->redirect(Url::internal('app=discord&module=system&controller=config'), 'discord_confirm_clear_success');
    }

    /**
     * @throws Exception
     * @throws DiscordException
     * @throws Throwable
     */
    public function sync(): void
    {
        if (! Discord::enabled()) {
            throw new DiscordException('Discord not enabled. Please configure Discord first before managing invites.');
        }

        // Start the sync by first performing these initial API calls to make sure the bot has access to everything it needs
        if (Request::i()->state === 'start') {
            Log::debug('===== DISCORD AUTOMATIC SYNC START =====', 'discord_mass_sync');

            Context::i()->process('AUTOMATIC SYNC: Checking permissions.', function () {
                $guild = Guild::getGuild(query: [
                    'with_counts' => true,
                ]);

                $handler = Discord::handler();

                $members = Guild::getMembers();
                $member = Guild::getMember(data_get($handler->settings, 'client_id'));

                if (blank($guild) || blank($members) || blank($member)) {
                    throw new DiscordException('The bot does not have the appropriate permissions to perform the requested action. Please consult the documentation for assistance.');
                }
            });

            // We passed so start the sync
            Output::i()->redirect(Url::internal('app=discord&module=system&controller=config')->setQueryString([
                'do' => 'sync',
                'state' => 'process',
            ]));
        }

        // Run the actual sync process
        if (Request::i()->state === 'process') {
            $redirect = new MultipleRedirect(
                url: Url::internal('app=discord&module=system&controller=config')->setQueryString([
                    'do' => 'sync',
                    'state' => 'process',
                ]),
                callback: function ($data) {

                    // First iteration so set our data array with all the initial values
                    if (! is_array($data)) {
                        $guild = Context::i()->process('AUTOMATIC SYNC: Retrieving guild information.', fn () => Guild::getGuild(query: [
                            'with_counts' => true,
                        ]));

                        $count = data_get($guild, 'approximate_member_count');
                        $ownerId = data_get($guild, 'owner_id');

                        $data = [
                            'checked' => 0,
                            'last_checked_id' => 0,
                            'members' => $count,
                            'synced' => 0,
                            'owner_id' => $ownerId,
                            'iterations' => 0,
                            'assignments' => Utils::getRoleAssignments(),
                            'currently_in_server_ids' => [],
                            'external_sync_finished' => false,
                            'add_guests_finished' => false,
                            'added' => 0,
                        ];

                        Log::debug('Mass sync start: '.json_encode($data, JSON_PRETTY_PRINT), 'discord_mass_sync');

                        return [$data, Member::loggedIn()->language()->addToStack('discord_sync_setup'), 1];
                    }

                    if (! data_get($data, 'external_sync_finished')) {
                        // Increment the iteration
                        $data['iterations']++;

                        // Get all the discord members for the current iteration using the after query parameter
                        $limit = Settings::i()->discord_automation_sync_limit ?? 1000;
                        $after = data_get($data, 'last_checked_id', 0);
                        $members = Context::i()->process("AUTOMATIC SYNC: Retrieving members from guild. Limit: $limit, After: $after", fn () => Guild::getMembers(query: [
                            'limit' => $limit,
                            'after' => $after,
                        ]));

                        // Loop through all the discord members
                        foreach ($members as $user) {
                            // Get their discord user ID
                            $userId = data_get($user, 'user.id');

                            // Add the ID to our data array
                            $data['currently_in_server_ids'][] = $userId;

                            // If the member is the server owner, just skip so we don't overwrite any sensitive owner/admin data
                            if ($userId === data_get($data, 'owner_id')) {
                                $data['checked']++;
                                $data['last_checked_id'] = $userId;

                                continue;
                            }

                            // Load the member using their discord user ID
                            $member = DiscordMember::load($userId, 'token_identifier');

                            // We couldn't find a member
                            if (! $member->member_id) {
                                $data['checked']++;
                                $data['last_checked_id'] = $userId;

                                continue;
                            }

                            // Get their name
                            $name = data_get($user, 'user.global_name', data_get($user, 'user.username'));

                            // Get their current rules and roles they should have based on the groups they are assigned
                            $existingRoles = data_get($user, 'roles', []) ?? [];
                            $assignedRoles = collect(Utils::computeRolesToSync(
                                member: $member,
                                existingRoles: $existingRoles
                            ));

                            // Create update payload and set roles
                            $payload = [];
                            $payload['roles'] = $assignedRoles->toArray();

                            // If the nickname doesn't match and we are updating those
                            if ($name !== $member->real_name && Settings::i()->discord_automation_sync_nicknames) {
                                $payload['nick'] = $member->real_name;
                            }

                            // If we have something to update
                            if (filled($payload)) {
                                // Update the member with the new data
                                $response = Context::i()->process("AUTOMATIC SYNC: Updating $member->name's account.", fn () => Guild::updateMember($member, $payload));

                                // Increment our sync count
                                if (filled($response)) {
                                    $data['synced']++;
                                }
                            }

                            // Increment our check count and set who we last checked
                            $data['checked']++;
                            $data['last_checked_id'] = $userId;
                        }

                        // If we do not have any members or the API has returned fewer members than the limit, we should be done
                        if (is_null($members) || count($members) < $limit) {
                            $data['external_sync_finished'] = true;
                        }

                        // Calculate the current progress
                        $progress = abs(((int) data_get($data, 'checked') / (int) data_get($data, 'members', 1)) * 100);

                        // Set the ongoing sync message
                        $message = Member::loggedIn()->language()->addToStack('discord_sync', false, ['sprintf' => [data_get($data, 'checked'), data_get($data, 'members'), data_get($data, 'synced')]]);

                        return [$data, $message, $progress];
                    }

                    if (Settings::i()->discord_automation_sync_add_guests && ! data_get($data, 'add_guests_finished')) {
                        $data['add_guests_finished'] = true;

                        // Set the add guests message
                        $message = Member::loggedIn()->language()->addToStack('discord_sync_add');

                        // Get the handler ID
                        $handler = Discord::handler();

                        // Compose where clause
                        $where = [];
                        $where[] = ['core_login_links.token_login_method=?', $handler->id];
                        $where[] = [Db::i()->in('core_login_links.token_identifier', data_get($data, 'currently_in_server_ids') ?? [], true)];

                        // Get all connected Discord members
                        $connections = Db::i()->select(['member_id', 'token_identifier'], Member::$databaseTable, $where);
                        $connections->join('core_login_links', 'core_login_links.token_member = core_members.member_id');

                        // These are all IC members that have linked their Discord account but are not presently in the server
                        foreach ($connections as $connection) {
                            // Load their account
                            $member = Member::load(data_get($connection, 'member_id'));

                            // Make sure they arent a guest
                            if (blank($member->member_id)) {
                                continue;
                            }

                            // Add them to the server
                            Action::add($member);

                            // Increment the counter
                            $data['added']++;
                        }

                        // We finished adding all guests
                        $data['add_guests_finished'] = true;

                        return [$data, $message, 100];
                    }

                    Log::debug('Mass sync finish: '.json_encode($data, JSON_PRETTY_PRINT), 'discord_mass_sync');

                    return null;
                },
                finished: function () {
                    Log::debug('===== DISCORD AUTOMATIC SYNC FINISHED =====', 'discord_mass_sync');

                    Output::i()->redirect(Url::internal('app=discord&module=system&controller=config')->setQueryString([
                        'do' => 'sync',
                        'state' => 'done',
                    ]), 'discord_confirm_sync_success');
                }
            );

            Output::i()->output = $redirect;
        } elseif (Request::i()->state === 'done') {
            Output::i()->redirect(Url::internal('app=discord&module=system&controller=config'), 'discord_confirm_sync_success');
        } else {
            Output::i()->error('page_not_found', '1sbr108/5', 404);
        }
    }
}
