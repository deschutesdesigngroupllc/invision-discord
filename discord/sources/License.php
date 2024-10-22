<?php

namespace IPS\discord;

use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use IPS\Data\Store;
use IPS\Patterns\Singleton;
use IPS\Settings;
use OutOfRangeException;

class License extends Singleton
{
    protected static string $baseUrl = 'https://api.lemonsqueezy.com';

    protected static string $accessToken = 'eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9.eyJhdWQiOiI5NGQ1OWNlZi1kYmI4LTRlYTUtYjE3OC1kMjU0MGZjZDY5MTkiLCJqdGkiOiJjODQ1ZjU3MzE2N2E0YWQwNjc3NjkwZThiNDhjODcyMTVmMjA2OWYzNWM0NzUxN2NiMzk3MDcxOWMzMGIyOTFlMTFlMDBhZjhiMTljNjYxZCIsImlhdCI6MTcyOTQ3MTg3Mi4xNTI2MTIsIm5iZiI6MTcyOTQ3MTg3Mi4xNTI2MTUsImV4cCI6MjA0NTAwNDY3Mi4xMDc0NjYsInN1YiI6IjM2MDgzIiwic2NvcGVzIjpbXX0.BJiD0dEqGcMkYMnAxuTYKu6lHJhKCArCk4JXVEd-HHjuB9_Z6PAZ_7wSZd5ox3gATjo-H968wEtxfhfmorzvSXZl_rBd0KwZ7eI94K0idwh8W-Vmbu_4CPMfRLDFvH2Po1K-Ed36CLKimA1Mu5m4moqFaIKva6wB7A7N5lKxg6Z3LT8ZI8oNO1V8drk1bx_HzFQ_SFKHB3hf-r8GQDcStlVNwmoGNx2fpNF4lIL5lMheRKjCp3g6pA2mZ6Ab9l_AF9GD-qKD7OVm2XIsIKvQ21Mb51hiOrr36oo7BuNEdnhEUbmL2bm5IVAyBEEBcSlsGidDkuVf8Mr4lr_vOA3k323SLe18LEK2U1ced3fhtnpFl8e8IbJsH70X5hCXtOkSueJKafwyJQkU64IJi4PBS5mCcerugpc-0oOLIkQQnSHWlod5dsNRaBtGpXwZ9tmrpU8cF1O5gUl9qJUG7W0pq9zfUL-bd1YpAtdcAKmTZ10SYBG0HmYulIMquh70tult';

    protected static string $cacheKey = 'discord_license_cache';

    /**
     * @throws ConnectionException
     */
    public function active(): bool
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
            $results = $this->validate($licenseKey, $instanceId);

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
    public function activate(string $licenseKey): PromiseInterface|Response
    {
        $boardName = Settings::i()->board_name;
        $boardUrl = Settings::i()->base_url;

        return $this
            ->factory()
            ->post('v1/licenses/activate', [
                'license_key' => $licenseKey,
                'instance_name' => "$boardName ($boardUrl)",
            ]);
    }

    /**
     * @throws ConnectionException
     */
    public function deactivate(string $licenseKey, string $instanceId): PromiseInterface|Response
    {
        return $this
            ->factory()
            ->post('v1/licenses/deactivate', [
                'license_key' => $licenseKey,
                'instance_id' => $instanceId,
            ]);
    }

    /**
     * @throws ConnectionException
     */
    public function validate(string $licenseKey, string $instanceId): PromiseInterface|Response
    {
        return $this
            ->factory()
            ->post('v1/licenses/validate', [
                'license_key' => $licenseKey,
                'instance_id' => $instanceId,
            ]);
    }

    private function factory()
    {
        $factory = new Factory();

        return $factory
            ->withToken(License::$accessToken)
            ->baseUrl(License::$baseUrl)
            ->acceptJson()
            ->asJson()
            ->withUserAgent('DiscordForInvisionCommunity');
    }
}
