<?php

declare(strict_types=1);

namespace HeavyReport\Services\StatsMessageGenerators;

class ReportCompleteMessageGenerator
{
    public function getSlackMessage(string $fileName, string $url): string
    {
        return 'Отчет доступен по ссылке: <' . $url . '|' . $fileName . '>' . "\n";
    }

    public function getSlackErrorMessage(string $fileName): string
    {
        return 'Произошла ошибка при попытке создать отчет: ' . $fileName . "\n";
    }
}
