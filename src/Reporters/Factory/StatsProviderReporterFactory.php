<?php

namespace HeavyReport\Reporters\Factory;

use HeavyReport\Contracts\StatsProviderReporterInterface;
use HeavyReport\Reporters\StatsProvider\PushEventReporter;

class StatsProviderReporterFactory
{
    public const BILLING_TYPE_PUSH = 'push';
    public const BILLING_TYPE_PUSH_INPAGE = 'push-inpage';
    public const BILLING_TYPE_CALENDAR = 'calendar';
    public const BILLING_TYPE_INPAGE_POPUNDER = 'inpage-popunder';

    public const REAL_FORMATS = [
        self::BILLING_TYPE_PUSH => self::BILLING_TYPE_PUSH,
        self::BILLING_TYPE_PUSH_INPAGE => self::BILLING_TYPE_PUSH_INPAGE,
        self::BILLING_TYPE_CALENDAR => self::BILLING_TYPE_CALENDAR,
        self::BILLING_TYPE_INPAGE_POPUNDER => self::BILLING_TYPE_INPAGE_POPUNDER,
    ];

    public const DATABASES = [
        self::BILLING_TYPE_PUSH => 'push',
        self::BILLING_TYPE_PUSH_INPAGE => 'inpage',
        self::BILLING_TYPE_INPAGE_POPUNDER => 'inpage',
        self::BILLING_TYPE_CALENDAR => 'inpage',
    ];

    public const TABLES = [
        self::BILLING_TYPE_PUSH => 'events',
        self::BILLING_TYPE_PUSH_INPAGE => 'events',
        self::BILLING_TYPE_INPAGE_POPUNDER => 'events',
        self::BILLING_TYPE_CALENDAR => 'events',
    ];

    public function makeReporter(string $realFormat): StatsProviderReporterInterface
    {
        return match ($realFormat) {
            self::BILLING_TYPE_PUSH,
            self::BILLING_TYPE_PUSH_INPAGE,
            self::BILLING_TYPE_INPAGE_POPUNDER,
            self::BILLING_TYPE_CALENDAR => app(PushEventReporter::class),
        };
    }
}
