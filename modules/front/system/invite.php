<?php

namespace IPS\discord\modules\front\system;

use ErrorException;
use Exception;
use Illuminate\Http\Client\ConnectionException;
use IPS\DateTime;
use IPS\discord\Action;
use IPS\discord\Api\Guild;
use IPS\discord\Context;
use IPS\discord\Discord;
use IPS\discord\Exceptions\DiscordException;
use IPS\discord\Invite as InviteModel;
use IPS\discord\InviteRequest;
use IPS\discord\Request;
use IPS\Dispatcher\Controller;
use IPS\Http\Url;
use IPS\Member;
use IPS\Output;
use IPS\Request as IpsRequest;
use IPS\Session;
use IPS\Settings;
use IPS\Theme;
use OutOfRangeException;
use Throwable;

use function defined;

if (! defined('\IPS\SUITE_UNIQUE_KEY')) {
    header(($_SERVER['SERVER_PROTOCOL'] ?? 'HTTP/1.0').' 403 Forbidden');
    exit;
}

class invite extends Controller
{
    protected ?string $error = null;

    protected ?InviteModel $invite = null;

    protected ?Member $member = null;

    protected ?array $profile = null;

    public function execute(): void
    {
        $this->member = Member::loggedIn();

        try {
            $this->runChecks();
        } catch (DiscordException|Exception $exception) {
            $this->error = $exception->getMessage();
        } catch (Throwable $exception) {
            Output::i()->error($exception->getMessage(), 403);
        }

        parent::execute();
    }

    /**
     * @throws Throwable
     * @throws ConnectionException
     * @throws ErrorException
     */
    protected function manage(): void
    {
        Output::i()->metaTags['robots'] = 'noindex';
        Output::i()->sidebar['enabled'] = false;
        Output::i()->bodyClasses[] = 'ipsLayout_minimal';

        $guild = Guild::getGuild(query: [
            'with_counts' => true,
        ]);

        $expiration = filled($this->invite->expiration) && $this->invite->expiration !== -1
            ? $this->invite->expiration
            : null;

        $approvalRequired = $this->invite->approval_required && ! $this->invite->can('bypass');
        $alreadyRequested = false;
        if ($approvalRequired) {
            $alreadyRequested = filled(InviteRequest::loadByOwner($this->member));
        }

        Output::i()->title = Member::loggedIn()->language()->addToStack('frontnavigation_discord');
        Output::i()->output = Theme::i()->getTemplate('system', 'discord', 'front')->processInvite(
            approvalRequired: $approvalRequired,
            alreadyRequested: $alreadyRequested,
            communityName: Settings::i()->board_name,
            guildName: data_get($guild, 'name'),
            expiration: $expiration,
            totalMembers: data_get($guild, 'approximate_member_count') ?? 0,
            onlineMembers: data_get($guild, 'approximate_presence_count') ?? 0,
            requestApprovalUrl: Url::internal("app=discord&module=system&controller=invite&do=request&code={$this->invite->id}", 'front', 'discord_invite_request', Url\Friendly::seoTitle($this->invite->code ?? ''))->csrf(),
            cancelRequestUrl: Url::internal("app=discord&module=system&controller=invite&do=cancel&code={$this->invite->id}", 'front', 'discord_invite_request_cancel', Url\Friendly::seoTitle($this->invite->code ?? ''))->csrf(),
            acceptUrl: Url::internal("app=discord&module=system&controller=invite&do=accept&code={$this->invite->id}", 'front', 'discord_invite_accept', Url\Friendly::seoTitle($this->invite->code ?? ''))->csrf(),
            cancelUrl: Url::internal(''),
            error: $this->error
        );
    }

    /**
     * @throws DiscordException
     * @throws Throwable
     */
    public function request(): void
    {
        if (Request::i()->method() !== 'POST') {
            throw new DiscordException('This URL only accepts a POST request.');
        }

        Session::i()->csrfCheck();

        if (filled(InviteRequest::loadByOwner($this->member))) {
            throw new DiscordException('You already have a pending request.');
        }

        $request = new InviteRequest;
        $request->member_id = $this->member->member_id;
        $request->code = $this->invite->code;
        $request->submitted_at = DateTime::create()->getTimestamp();
        $request->save();

        Output::i()->redirect(Url::internal(''), 'discord_invite_approval_requested');
    }

    /**
     * @throws DiscordException
     * @throws Throwable
     */
    public function cancel(): void
    {
        if (Request::i()->method() !== 'POST') {
            throw new DiscordException('This URL only accepts a POST request.');
        }

        Session::i()->csrfCheck();

        $request = InviteRequest::loadByOwner($this->member);
        if (blank($request)) {
            throw new DiscordException('You do not have any pending requests.');
        }

        collect($request)->each(fn (InviteRequest $request) => $request->delete());

        Output::i()->redirect(Url::internal(''), 'discord_invite_approval_requested_cancel');
    }

    /**
     * @throws DiscordException
     * @throws Throwable
     */
    public function accept(): void
    {
        if (Request::i()->method() !== 'POST') {
            throw new DiscordException('This URL only accepts a POST request.');
        }

        Session::i()->csrfCheck();

        $approvalRequired = $this->invite->approval_required && ! $this->invite->can('bypass');

        if ($approvalRequired) {
            throw new DiscordException('You must request approval to accept this invite.');
        }

        $result = Context::i()->process("INVITE: {$this->member->name} accepting invite request.", fn () => Action::add($this->member));

        if (! $result) {
            Output::i()->redirect(Url::internal(''), 'discord_invite_failed');

            return;
        }

        Output::i()->redirect(Url::internal(''), 'discord_invite_success');
    }

    /**
     * @throws Throwable
     * @throws ConnectionException
     * @throws DiscordException
     */
    private function runChecks(): void
    {
        if (! $id = IpsRequest::i()->code) {
            throw new DiscordException($this->member->language()->addToStack('discord_error_no_invite_code'));
        }

        try {
            $this->invite = InviteModel::load($id);
        } catch (OutOfRangeException $e) {
            throw new DiscordException($this->member->language()->addToStack('discord_error_invite_code_invalid'));
        }

        if (is_null($this->member->member_id)) {
            throw new DiscordException($this->member->language()->addToStack('discord_error_must_be_logged_in'));
        }

        if (! Discord::hasLinkedAccount($this->member)) {
            throw new DiscordException($this->member->language()->addToStack('discord_error_logged_in_with_discord', true, [
                'sprintf' => Settings::i()->board_name ?? 'the website',
            ]));
        }

        if (! $this->invite->can('view')) {
            throw new DiscordException($this->member->language()->addToStack('discord_error_invite_code_permission'));
        }

        if ($this->profile = Guild::getMember($this->member)) {
            throw new DiscordException($this->member->language()->addToStack('discord_error_already_member'));
        }
    }
}
