<?php

namespace HeavyReport\Services\Clients;

use GuzzleHttp\Client;
use Psr\Http\Message\ResponseInterface;

class SlackClient
{
    public string $link;
    public ?string $slackToken;

    public function __construct(private readonly Client $client)
    {
        $this->link = 'https://slack.com/api/chat.postMessage';
        $this->slackToken = env('SLACK_TOKEN');
    }

    public function pushMessage(string $channel, string $text): ResponseInterface
    {
        return $this->client->post(
            $this->link,
            [
                'json' => [
                    'channel' => $channel,
                    'text' => $text,
                ],
                'headers' => [
                    'Content-Type' => 'application/json',
                    'Authorization' => 'Bearer ' . $this->slackToken,
                ],
            ],
        );
    }
}
