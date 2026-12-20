<?php

namespace HeavyReport\Jobs;

use HeavyReport\Models\Report;
use HeavyReport\Services\ReportManager;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;


class ReportProgressStepJob implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    private const THREE_DAYS = 259200;
    public $queue = 'reports';
    public $uniqueFor = self::THREE_DAYS;
    private Report $report;

    public function __construct(Report $report)
    {
        $this->report = $report;
    }

    public function uniqueId(): string
    {
        if (in_array($this->report->status, Report::SUCCESS_STATUSES)) {
            $this->fail();
        }

        return $this->report->id
            . ':'
            . $this->report->current_step_format
            . $this->report->current_step_date->day
            . $this->report->current_step_date->hour;
    }

    public function handle()
    {
        app(ReportManager::class, ['report' => $this->report])->toProgressStep();
    }
}
