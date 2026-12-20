<?php

namespace HeavyReport\Jobs;

use HeavyReport\Models\Report;
use HeavyReport\Services\Clients\SlackClient;
use HeavyReport\Services\StatsMessageGenerators\ReportCompleteMessageGenerator;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ReportCompleteToSlackBotWebhook implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $reportId;
    public string $url;
    public string $fileName;
    public string $slackId;
    public bool $error;
    public const ERROR_SLACK_ID = "C052Q2Q6JG7";

    public function handle(): void
    {
        try {
            $messageGenerator = app(ReportCompleteMessageGenerator::class);
            $this->pushMessageToSlack($messageGenerator);
            Report::find($this->reportId)->update([
                'status' => $this->error ? Report::ERROR_SENT_STATUS : Report::SENT_STATUS,
            ]);

        } catch (\Throwable $exception) {
            \Log::error($exception->getMessage());

            app(SlackClient::class)->pushMessage(
                self::ERROR_SLACK_ID,
                sprintf('Pause Network: %s', $exception->getMessage()),
            );
        }
    }

    private function pushMessageToSlack(ReportCompleteMessageGenerator $messageGenerator): void
    {
        $message = $this->error ? $messageGenerator->getSlackErrorMessage($this->fileName)
            : $messageGenerator->getSlackMessage($this->fileName, $this->url);
        app(SlackClient::class)->pushMessage(
            $this->slackId,
            $message,
        );
    }
}
