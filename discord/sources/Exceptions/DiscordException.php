<?php

namespace IPS\discord\Exceptions;

use Exception as BaseException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;

class DiscordException extends BaseException
{
    public ?array $apiResponse = null;

    public ?int $apiStatus = null;

    public static function fromApiRequest(Factory|PendingRequest $request, Response $response): static
    {
        $message = data_get($response, 'message') ?? 'There was an error while performing a request to the Discord API. Please try again.';

        return tap(new DiscordException($message), function (DiscordException $exception) use ($response) {
            $exception->code = $response->status();
            $exception->apiStatus = $response->status();
            $exception->apiResponse = $response->json();
        });
    }

    public function extraLogData(): string
    {
        if (blank($this->apiResponse)) {
            return '';
        }

        return json_encode($this->apiResponse, JSON_PRETTY_PRINT);
    }
}
