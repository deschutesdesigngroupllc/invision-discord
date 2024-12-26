<?php

namespace IPS\discord\modules\admin\system;

use Illuminate\Http\Client\ConnectionException;
use IPS\Api\Exception;
use IPS\discord\Action;
use IPS\discord\Context;
use IPS\discord\Discord;
use IPS\discord\Exceptions\DiscordException;
use IPS\discord\Request;
use IPS\Dispatcher;
use IPS\Dispatcher\Controller;
use IPS\Http\Url;
use IPS\Member;
use IPS\Output;
use Throwable;

use function defined;

if (! defined('\IPS\SUITE_UNIQUE_KEY')) {
    header(($_SERVER['SERVER_PROTOCOL'] ?? 'HTTP/1.0').' 403 Forbidden');
    exit;
}

class manage extends Controller
{
    public static bool $csrfProtected = true;

    /**
     * @throws ConnectionException
     * @throws Exception
     */
    public function execute(): void
    {
        Dispatcher::i()->checkAcpPermission('manage_manage');

        if (! Discord::enabled()) {
            Output::i()->error('Discord not enabled. Please configure Discord first before managing members.', 403);
        }

        parent::execute();
    }

    /**
     * @throws DiscordException
     * @throws Throwable
     */
    protected function sync(): void
    {
        if (! Request::i()->has('id')) {
            throw new DiscordException('No member ID provided.');
        }

        $member = Member::load(Request::i()->input('id'));

        if (blank($member->member_id)) {
            return;
        }

        $result = Context::i()->process("MANUAL: Syncing $member->name's account.", fn () => Action::sync($member));

        Output::i()->redirect(Url::internal('app=core&module=members&controller=members')->setQueryString([
            'do' => 'view',
            'id' => $member->member_id,
        ]), $result ? 'discord_manage_sync_success' : 'There was an error syncing the member. Please check the logs.');
    }

    /**
     * @throws DiscordException
     * @throws Throwable
     */
    protected function add(): void
    {
        if (! Request::i()->has('id')) {
            throw new DiscordException('No member ID provided.');
        }

        $member = Member::load(Request::i()->input('id'));

        if (blank($member->member_id)) {
            return;
        }

        $result = Context::i()->process("MANUAL: Adding $member->name to server.", fn () => Action::add($member));

        Output::i()->redirect(Url::internal('app=core&module=members&controller=members')->setQueryString([
            'do' => 'view',
            'id' => $member->member_id,
        ]), $result ? 'discord_manage_add_success' : 'There was an error adding the member to the server. Please check the logs.');
    }

    /**
     * @throws DiscordException
     * @throws Throwable
     */
    protected function remove(): void
    {
        if (! Request::i()->has('id')) {
            throw new DiscordException('No member ID provided.');
        }

        $member = Member::load(Request::i()->input('id'));

        if (blank($member->member_id)) {
            return;
        }

        $result = Context::i()->process("MANUAL: Kicking $member->name from server.", fn () => Action::remove($member));

        Output::i()->redirect(Url::internal('app=core&module=members&controller=members')->setQueryString([
            'do' => 'view',
            'id' => $member->member_id,
        ]), $result ? 'discord_manage_remove_success' : 'There was an error removing the member from the server. Please check the logs.');
    }
}
