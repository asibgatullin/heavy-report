<?php

namespace HeavyReport\Models;

use Carbon\Carbon;
use HeavyReport\Services\ReportManager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Report extends Model
{
    use SoftDeletes;

    public const NEW_STATUS = 'new';
    public const IN_PROGRESS_STATUS = 'in_progress';
    public const ERROR_STATUS = 'error';
    public const COMPLETE_STATUS = 'complete';
    public const SENT_STATUS = 'sent';
    public const ERROR_SENT_STATUS = 'error_sent';
    public const STATUSES = [
        self::NEW_STATUS,
        self::IN_PROGRESS_STATUS,
        self::ERROR_STATUS,
        self::COMPLETE_STATUS,
        self::SENT_STATUS,
        self::ERROR_SENT_STATUS,
    ];
    public const SUCCESS_STATUSES = [
        self::COMPLETE_STATUS,
        self::SENT_STATUS,
    ];
    public const FEEDS_BY_FORMAT_TYPE = 'feeds_by_format';
    public const TYPES = [
        self::FEEDS_BY_FORMAT_TYPE,
    ];

    protected $fillable = [
        'admin_id',
        'feed_id',
        'status',
        'date_from',
        'date_to',
        'file_name',
        'params',
        'to_progress_steps',
    ];

    protected $attributes = [
        'status' => self::NEW_STATUS,
        'type' => self::FEEDS_BY_FORMAT_TYPE,
    ];

    protected $casts = [
        'admin_id' => 'integer',
        'feed_id' => 'integer',
        'date_from' => 'datetime',
        'date_to' => 'datetime',
        'deleted_at' => 'datetime',
        'params' => 'array',
        'to_progress_steps' => 'array',
    ];

    public function admin()
    {
        return $this->belongsTo(app(config('heavy-report.models.admin')));
    }

    public function feed()
    {
        return $this->belongsTo(app(config('heavy-report.models.feed')));
    }

    public function getUrl(): string
    {
        return $this->admin->adNetwork->admin_dashboard_url . 'statistics/report?report_id=' . $this->id;
    }

    public function getDownloadUrl(): string
    {
        $secret = env('REPORT_CDN_FTP_SECRET');
        $baseUrl = env('REPORT_CDN_FTP_URL');

        $path = '/' . ReportManager::ZIP_DIRECTORY . $this->file_name;
        $ttl = 1800;
        $userIp = $_SERVER['REMOTE_ADDR'];

        $expires = time() + $ttl;
        $md5 = md5($expires . $path . $userIp . " " . $secret, true);
        $md5 = base64_encode($md5);
        $md5 = strtr($md5, '+/', '-_');
        $md5 = str_replace('=', '', $md5);

        return $baseUrl . $path . '?md5=' . $md5 . '&expires=' . $expires;
    }

    public function getFileName(string $fileFormat): string
    {
        $feeds = implode(',', $this->params['feeds']);
        $dateFrom = $this->date_from->toDateTimeString();
        $dateTo = $this->date_to->toDateTimeString();
        $current = Carbon::now()->toDateTimeString();

        return "Feeds:$feeds|Date range:$dateFrom - $dateTo|By:$current.$fileFormat";
    }

    public function getCurrentStepFormatAttribute(): ?string
    {
        if (empty($this->to_progress_steps)) {
            return null;
        }

        return $this->to_progress_steps[0]['format'];
    }

    public function getCurrentStepDateAttribute(): ?Carbon
    {
        if (empty($this->to_progress_steps)) {
            return null;
        }

        return Carbon::parse($this->to_progress_steps[0]['date']);
    }

    public function setCurrentStepDateAttribute(Carbon $value): void
    {
        $toProgressSteps = $this->to_progress_steps;
        if (empty($toProgressSteps)) {
            return;
        }
        if ($value->gte($this->date_to)) {
            unset($toProgressSteps[0]);
            $this->to_progress_steps = array_values($toProgressSteps);
            return;
        }
        $toProgressSteps[0]['date'] = $value->toDateTimeString();
        $this->to_progress_steps = $toProgressSteps;
    }
}
