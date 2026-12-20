<?php

namespace HeavyReport\Contracts;

use ClickHouseDB\Client;

interface StatsProviderReporterInterface
{
    public function getBillingStatsByFeeds(
        string $tableName,
        string $startDate,
        string $endDate,
        string $feedIds,
        Client $statsProviderClient,
    ): array;

    public function getHeaders(): array;
}
