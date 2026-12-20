<?php

declare(strict_types=1);

namespace HeavyReport\Reporters\StatsProvider;

use HeavyReport\Contracts\StatsProviderReporterInterface;
use ClickHouseDB\Client;

class PushEventReporter implements
    StatsProviderReporterInterface
{
    public const HEADERS = [
        'time',
        'subid',
        'ip',
        'ipv6',
        'country',
        'cpc',
        'cpm',
        'url',
    ];

    public function getBillingStatsByFeeds(
        string $tableName,
        string $startDate,
        string $endDate,
        string $feedIds,
        Client $statsProviderClient,
    ): array {
        return $statsProviderClient->select("
            SELECT
               * as time,
               * as subid,
               * as ip,
               * as ipv6,
               * as country,
               * as cpc,
               * as cpm,
               * as url
            FROM {$tableName}
            PREWHERE * >= toDate('{$startDate}') AND * <= toDate('{$endDate}')
            WHERE
                * = 'click'
            AND * >= toDateTime('{$startDate}')
            AND * <= toDateTime('{$endDate}')
                AND * IN ({$feedIds})
            ORDER BY *;
        ")->rows();
    }

    public function getHeaders(): array
    {
        return self::HEADERS;
    }
}
