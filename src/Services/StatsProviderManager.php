<?php

declare(strict_types=1);

namespace HeavyReport\Services;

use HeavyReport\Clients\StatsProviderDbConnectClient;
use HeavyReport\Reporters\Factory\StatsProviderReporterFactory;

class StatsProviderManager
{
    public function getStatsByBillingType(
        array $feedIds,
        string $realFormat,
        string $startDate,
        string $endDate,
    ): array {
        $feedIds = implode(',', $feedIds);
        $reporter = app(StatsProviderReporterFactory::class)->makeReporter($realFormat);
        $databaseName = StatsProviderReporterFactory::DATABASES[$realFormat];
        $tableName = StatsProviderReporterFactory::TABLES[$realFormat];
        $client = (new StatsProviderDbConnectClient($databaseName))->getClient();

        return $reporter->getBillingStatsByFeeds(
            $tableName,
            $startDate,
            $endDate,
            $feedIds,
            $client,
        );
    }

    public function getHeaders(string $realFormat): array
    {
        $reporter = app(StatsProviderReporterFactory::class)->makeReporter($realFormat);
        return $reporter->getHeaders();
    }
}
