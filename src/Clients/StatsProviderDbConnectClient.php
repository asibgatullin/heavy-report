<?php

namespace HeavyReport\Clients;

use ClickHouseDB\Client;

class StatsProviderDbConnectClient
{
    private string $databaseName;
    private bool $isReadOnly;

    public function __construct(string $databaseName, bool $isReadOnly = true)
    {
        $this->databaseName = $databaseName;
        $this->isReadOnly = $isReadOnly;
    }

    public function getClient(): Client
    {
        $config = config("database.connections.stats_provider");
        $client = new Client([
            'host' => $config['host'],
            'port' => $config['port'],
            'username' => $config['username'],
            'password' => $config['password'],
        ]);
        $client->setReadOnlyUser($this->isReadOnly);
        $client->setTimeout(0);
        $client->database($this->databaseName);
        return $client;
    }
}
