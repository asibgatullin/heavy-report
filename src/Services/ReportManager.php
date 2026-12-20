<?php

namespace HeavyReport\Services;

use HeavyReport\Jobs\ReportCompleteToSlackBotWebhook;
use HeavyReport\Jobs\ReportProgressStepJob;
use HeavyReport\Models\Report;
use HeavyReport\Reporters\Factory\StatsProviderReporterFactory;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

class ReportManager
{
    public const FILE_FORMAT = 'csv';
    public const ZIP_FORMAT = 'zip';
    public const ZIP_DIRECTORY = 'zip/';
    public const TMP_DIRECTORY = 'tmp/';
    private ?Report $report;
    private array $reportParams;

    public function __construct(Report $report = null)
    {
        $this->report = $report;
    }

    public function clearZipDirectory()
    {
        $files = Storage::disk('reports')->allFiles(self::ZIP_DIRECTORY);
        foreach ($files as $file) {
            $lastModified = Storage::disk('reports')->lastModified($file);
            $lastModified = Carbon::createFromTimestamp($lastModified);
            if ($lastModified->lte(Carbon::yesterday())) {
                $fileName = basename($file);
                Storage::disk('reports')->delete($file);
                Report::where('file_name', $fileName)->delete();
            }
        }
    }

    public function create(array $params, $admin)
    {
        $this->report = app(Report::class);
        $this->prepareParams($params);
        $this->report->fill($this->reportParams);
        $this->report->admin()->associate($admin);
        $this->report->save();
        ReportProgressStepJob::dispatch($this->report);

        return $this->report;
    }

    public function delete()
    {
        if (!$this->report->deletable()) {
            throw new Exception($this->report);
        }
        $path = self::ZIP_DIRECTORY . $this->report->file_name;
        Storage::disk('reports')->delete($path);
        $this->report->delete();
    }

    public function checkReportsToSend()
    {
        $reports = Report::where('type', Report::FEEDS_BY_FORMAT_TYPE)
            ->whereIn('status', [Report::COMPLETE_STATUS, Report::ERROR_STATUS])
            ->whereHas('admin', function ($query) {
                $query->whereNotNull('slack_id');
            })
            ->with('admin')
            ->get();
        foreach ($reports as $report) {
            $this->notifyToSlack($report);
        }
    }

    public function checkReportsToProgress()
    {
        $reports = Report::where('type', Report::FEEDS_BY_FORMAT_TYPE)
            ->whereIn('status', [
                Report::NEW_STATUS,
                Report::IN_PROGRESS_STATUS,
            ])
            ->whereHas('admin', function ($query) {
                $query->whereNotNull('slack_id');
            })
            ->get();
        foreach ($reports as $report) {
            ReportProgressStepJob::dispatch($report);
        }
    }

    public function toProgressStep()
    {
        if (in_array($this->report->status, Report::SUCCESS_STATUSES)) {
            return;
        }
        $this->checkTmpFileWasDelete();
        if ($this->report->status == Report::NEW_STATUS) {
            $this->report->status = Report::IN_PROGRESS_STATUS;
            $this->report->save();
        }
        $this->updateFile();
        if ($this->report->status == Report::IN_PROGRESS_STATUS && $this->report->current_step_date == null) {
            $this->toZip();
            $this->moveZipToFtp();
            $this->report->status = Report::COMPLETE_STATUS;
            $this->report->save();
            $this->notifyToSlack($this->report);
            return;
        }
        if ($this->report->status == Report::IN_PROGRESS_STATUS && $this->report->current_step_date != null) {
            ReportProgressStepJob::dispatch($this->report);
        }
    }

    private function prepareParams(array $params)
    {
        $params['params'] = [
            'formats' => $this->getUniqueRealFormatFromFormats($params['formats']),
            'feeds' => [$params['feed_id']],
        ];
        unset($params['feed_id']);
        $params['date_from'] = $params['startDate'];
        $params['date_to'] = $params['endDate'];
        $params['to_progress_steps'] = $this->getToProgressStepsFromFormats(
            $params['params']['formats'],
            $params['date_from'],
        );
        $this->reportParams = $params;
    }

    private function updateFile()
    {
        ini_set('max_execution_time', 0);
        try {
            DB::beginTransaction();
            $fileName = $this->report->file_name;
            $feeds = $this->report->params['feeds'];
            $format = $this->report->current_step_format;
            if (is_null($format)) {
                return;
            }
            $isNewToProgressStep = $this->report->current_step_date->equalTo($this->report->date_from);
            $startDate = $this->report->current_step_date->copy();
            if ($startDate->gt($this->report->date_from)) {
                $startDate = $startDate->copy()->addSecond();
            }
            $endDate = $this->report->current_step_date->copy()->addHours(3);
            if ($endDate->gt($this->report->date_to)) {
                $endDate = $this->report->date_to->copy();
            }

            $fileName = $fileName ?? $this->report->getFileName(self::FILE_FORMAT);
            $directoryPath = Storage::disk('local')->path(self::TMP_DIRECTORY);
            $filePath = $directoryPath . $fileName;
            $stats = app(StatsProviderManager::class)->getStatsByBillingType(
                $feeds,
                $format,
                $startDate->toDateTimeString(),
                $endDate->toDateTimeString(),
            );
            if ($isNewToProgressStep) {
                $headers = app(StatsProviderManager::class)->getHeaders($format);
                $stats = array_merge([$headers], $stats);
            }

            if (!is_dir($directoryPath)) {
                mkdir($directoryPath);
            }

            $tmpCsvFile = fopen($filePath, 'a');
            foreach ($stats as $fields) {
                fputcsv($tmpCsvFile, $fields);
            }
            fclose($tmpCsvFile);

            $this->report->file_name = $fileName;
            $this->report->current_step_date = $endDate->copy();
            $this->report->save();

            DB::commit();
        } catch (Exception $exception) {
            DB::rollBack();
            $this->report->status = Report::ERROR_STATUS;
            $this->report->save();
            $this->notifyToSlack($this->report);
            throw $exception;
        }
    }

    private function toZip()
    {
        $fileName = $this->report->file_name;
        $zipFileName = $this->changeFormatForFileName($fileName, self::FILE_FORMAT, self::ZIP_FORMAT);
        $filePath = Storage::disk('local')->path(self::TMP_DIRECTORY . $fileName);
        $zipFilePath = Storage::disk('local')->path(self::TMP_DIRECTORY . $zipFileName);
        $zip = new ZipArchive();
        if ($zip->open($zipFilePath, ZIPARCHIVE::CREATE) === true) {
            $zip->addFile($filePath, basename($fileName));
            $zip->close();
        } else {
            Log::error("Error: ZipArchive for report: " . $this->report->id);
        }
        $this->report->file_name = $zipFileName;
        $this->report->save();
        $this->deleteFileLocal($fileName);
    }

    private function moveZipToFtp()
    {
        $fileName = $this->report->file_name;
        Storage::disk('reports')->writeStream(
            self::ZIP_DIRECTORY . $fileName,
            Storage::disk('local')->readStream(self::TMP_DIRECTORY . $fileName),
        );
        $this->deleteFileLocal($fileName);
    }

    private function deleteFileLocal(string $fileName)
    {
        Storage::disk('local')->delete(self::TMP_DIRECTORY . $fileName);
    }

    private function changeFormatForFileName(string $fileName, string $fromFormat, string $toFormat): string
    {
        return str_replace($fromFormat, $toFormat, $fileName);
    }

    private function checkTmpFileWasDelete(): void
    {
        $fileName = $this->report->file_name;
        if (
            !is_null($fileName)
            && $this->report->status == Report::IN_PROGRESS_STATUS
            && !Storage::disk('local')->exists(self::TMP_DIRECTORY . $fileName)
        ) {
            $this->report->file_name = null;
            $this->report->to_progress_steps = $this->getToProgressStepsFromFormats(
                $this->report->params['formats'],
                $this->report->date_from->toDateTimeString(),
            );
            $this->report->status = Report::NEW_STATUS;
            $this->report->save();
        }
    }

    private function notifyToSlack(Report $report): void
    {
        ReportCompleteToSlackBotWebhook::dispatch(
            $report->id,
            $report->getUrl(),
            $report->file_name ?? $report->getFileName(self::FILE_FORMAT),
            $report->admin->slack_id,
            $report->status == Report::ERROR_STATUS,
        );
    }

    private function getUniqueRealFormatFromFormats(array $formats): array
    {
        $realFormats = [];
        foreach ($formats as $format) {
            $newFormats = StatsProviderReporterFactory::REAL_FORMATS[$format];
            $newFormats = is_array($newFormats) ? $newFormats : [$newFormats];
            foreach ($newFormats as $newFormat) {
                if (!in_array($newFormat, $realFormats)) {
                    $realFormats[] = $newFormat;
                }
            }
        }

        return $realFormats;
    }
    private function getToProgressStepsFromFormats(array $formats, string $date_from): array
    {
        $toProgress = [];
        foreach ($formats as $format) {
            $toProgress[] = [
                'format' => $format,
                'date' => $date_from,
            ];
        }

        return $toProgress;
    }
}
