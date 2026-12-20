<?php

namespace HeavyReport\Http\Requests;

use HeavyReport\Models\Report;
use HeavyReport\Reporters\Factory\StatsProviderReporterFactory;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class ReportRequest extends FormRequest
{
    private const DATE_FORMAT = 'Y-m-d H:i';
    public function __construct()
    {
        parent::__construct();
        Validator::extend(
            'dateRange',
            [$this, 'validateDateRange'],
            'Date range should be no more than 3 days',
        );
        Validator::extend(
            'reportExist',
            [$this, 'validateReportExist'],
            'Report can be generated in only 5 minutes',
        );
        Validator::extend(
            'slackIdExist',
            [$this, 'validateSlackId'],
            'You should add slack id to your admin profile first',
        );
        Validator::extend(
            'format',
            [$this, 'validateFormat'],
            'Traffic source type with such dsp does not exist',
        );
    }
    public function rules()
    {
        return [
            'feed_id' => 'required',
            'admin_id' => 'required',
            'formats' => 'required|array',
            'formats.*' => 'string|format',
            'startDate' => 'required|date_format:' . self::DATE_FORMAT,
            'endDate' => 'required|date_format:' . self::DATE_FORMAT . '|dateRange|reportExist|slackIdExist',
        ];
    }

    public function validateDateRange($attribute, $value, $parameters, $validator)
    {
        try {
            $dateBeginning = Carbon::createFromFormat(self::DATE_FORMAT, $this->startDate);
            $dateEnd = Carbon::createFromFormat(self::DATE_FORMAT, $this->endDate);

            return $dateBeginning->diffInHours($dateEnd) <= 24 * 3;
        } catch (\Exception $exception) {
            return false;
        }
    }

    public function validateReportExist($attribute, $value, $parameters, $validator)
    {
        return Report::where('admin_id', $this->admin_id)
            ->where('created_at', '>=', Carbon::now()->subMinutes(5))
            ->whereIn('status', [
                Report::NEW_STATUS,
                Report::IN_PROGRESS_STATUS,
            ])
            ->doesntExist();
    }

    public function validateSlackId($attribute, $value, $parameters, $validator)
    {
        return !is_null(Auth::admin()->slack_id);
    }

    public function validateFormat($attribute, $value, $parameters, $validator)
    {
        return array_key_exists($value, StatsProviderReporterFactory::REAL_FORMATS);
    }
}
