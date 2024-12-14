<?php

namespace IPS\discord;

use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use IPS\Data\Store;
use IPS\Settings;
use OutOfRangeException;

class License
{
    protected static string $baseUrl = 'https://api.lemonsqueezy.com';

    protected static string $cacheKey = 'discord_license_cache';

    /**
     * @throws ConnectionException
     */
    public static function active(): bool
    {
        $licenseKey = Settings::i()->discord_license_key;
        $instanceId = Settings::i()->discord_license_instance_id;

        if (! $licenseKey || ! $instanceId) {
            return false;
        }

        $cache = null;
        try {
            $cache = Store::i()->{License::$cacheKey};
        } catch (OutOfRangeException $exception) {
        }

        if (blank($cache) || Carbon::parse(data_get($cache, 'last_fetched_at', Carbon::now()))->addDay()->isPast()) {
            $results = License::validate($licenseKey, $instanceId);

            if ($results->successful()) {
                Store::i()->{License::$cacheKey} = $cache = [
                    'results' => $results->json(),
                    'last_fetched_at' => Carbon::now()->getTimestamp(),
                ];
            }
        }

        return data_get($cache, 'results.valid', false) ?? false;
    }

    /**
     * @throws ConnectionException
     */
    public static function activate(string $licenseKey): PromiseInterface|Response
    {
        $boardName = Settings::i()->board_name;
        $boardUrl = Settings::i()->base_url;

        return License::factory()
            ->post('v1/licenses/activate', [
                'license_key' => $licenseKey,
                'instance_name' => "$boardName ($boardUrl)",
            ]);
    }

    /**
     * @throws ConnectionException
     */
    public static function deactivate(string $licenseKey, string $instanceId): PromiseInterface|Response
    {
        return License::factory()
            ->post('v1/licenses/deactivate', [
                'license_key' => $licenseKey,
                'instance_id' => $instanceId,
            ]);
    }

    /**
     * @throws ConnectionException
     */
    public static function validate(string $licenseKey, string $instanceId): PromiseInterface|Response
    {
        return License::factory()
            ->post('v1/licenses/validate', [
                'license_key' => $licenseKey,
                'instance_id' => $instanceId,
            ]);
    }

    private static function factory()
    {
        $factory = new Factory;

        return $factory
            ->baseUrl(License::$baseUrl)
            ->acceptJson()
            ->asJson()
            ->withUserAgent('DiscordForInvisionCommunity');
    }
}
