<?php

namespace IPS\discord;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Str;
use IPS\Log;
use IPS\Member;
use IPS\Settings;
use Throwable;

use function in_array;

class Api
{
    protected static string $baseUrl = 'https://discord.com/api/';

    protected ?string $botToken = null;

    protected Member $member;

    private bool $requestAsBot = false;

    private bool $requestAsMember = false;

    /**
     * @throws ConnectionException
     * @throws Throwable
     */
    public function request(string $url, string $method = 'GET', ?array $body = null, ?array $query = null, bool $alwaysThrow = false, bool $mergeMemberAccessToken = false): mixed
    {
        $accessTokenType = match (true) {
            $this->requestAsBot => 'Bot',
            default => 'Bearer'
        };

        $accessToken = match (true) {
            $this->requestAsMember && filled($this->member) => $this->accessTokenForMember($this->member),
            $this->requestAsBot && filled($this->botToken) => $this->botToken,
            default => null
        };

        if (blank($accessToken)) {
            throw new Exception('No access token set for request');
        }

        if ($mergeMemberAccessToken && filled($body) && filled($this->member)) {
            $body = array_merge($body, [
                'access_token' => $this->accessTokenForMember($this->member),
            ]);
        }

        Log::debug(json_encode([
            'member_id' => Member::loggedIn()->member_id ?? null,
            'endpoint' => $url,
            'method' => $method,
            'body' => $body,
            'query' => $query,
            'access_token_type' => $accessTokenType,
        ], JSON_PRETTY_PRINT), 'discord_api_request');

        $method = Str::upper($method);

        $factory = new Factory;

        $request = $factory
            ->baseUrl(Api::$baseUrl)
            ->timeout(10)
            ->withToken($accessToken, $accessTokenType)
            ->acceptJson()
            ->withUserAgent('DiscordForInvisionCommunity (1.0)')
            ->asJson();

        if (in_array($method, ['PUT', 'PATCH', 'POST']) && filled($body)) {
            $request->withBody(json_encode($body));
        }

        if ($method === 'GET' && filled($query)) {
            $request->withQueryParameters($query);
        }

        $response = $request->send($method, $url);

        $data = $response->json();

        if (! $response->successful()) {
            Log::debug(json_encode($data, JSON_PRETTY_PRINT), 'discord_api_response');

            $message = data_get($data, 'message') ?? 'There was an error while performing a request to the Discord API. Please try again.';
            $data = null;

            throw_if($response->serverError() || $alwaysThrow, new Exception($message));
        }

        if ($response->successful() && is_null($data)) {
            $data = true;
        }

        return $data;
    }

    public function withMember(?Member $member = null): static
    {
        $this->member = $member ?? Member::loggedIn();

        return $this;
    }

    public function asMember(?Member $member = null): static
    {
        $this->requestAsMember = true;

        return $this;
    }

    public function asBot(?string $token = null): static
    {
        $this->requestAsBot = true;
        $this->botToken = $token ?? Settings::i()->discord_bot_token;

        return $this;
    }

    private function link(Member $member): ?array
    {
        $discord = new Discord();

        $handler = $discord->handler();

        if (! $handler || ! $handler->canProcess($member)) {
            return null;
        }

        return $handler->link($member);
    }

    /**
     * @throws Exception
     */
    private function accessTokenForMember(Member $member): string
    {
        $link = $this->link($member);

        if (! $link || ! isset($link['token_access_token'])) {
            throw new Exception('No access token. Please reauthenticate.');
        }

        return $link['token_access_token'];
    }
}
