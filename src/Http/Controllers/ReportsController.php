<?php

namespace HeavyReport\Http\Controllers;

use HeavyReport\Http\Requests\ReportRequest;
use HeavyReport\Http\Resources\ReportResourceCollection;
use HeavyReport\Models\Report;
use HeavyReport\Services\ReportManager;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ReportsController extends Controller
{
    public function index()
    {
        $reports = $this->getReportReporter()->get();
        return new ReportResourceCollection($reports);
    }

    public function show(Report $report)
    {
        $report = $this->getReportReporter()->findOrFail($report->id);
        return Storage::disk('reports')->download(
            ReportManager::ZIP_DIRECTORY . $report->file_name,
            $report->file_name,
            [
                'Content-Type: application/octet-stream',
                'Content-Length: ' . Storage::disk('reports')
                    ->size(ReportManager::ZIP_DIRECTORY . $report->file_name),
            ],
        );
    }

    public function store(ReportRequest $request)
    {
        (new ReportManager())->create($request->validated(), Auth::admin());

        return response()->noContent();
    }

    protected function getReportReporter(): Builder
    {
        return Report::query()
            ->whereIn('status', Report::SUCCESS_STATUSES)
            ->where('admin_id', Auth::admin()->id);
    }
}
