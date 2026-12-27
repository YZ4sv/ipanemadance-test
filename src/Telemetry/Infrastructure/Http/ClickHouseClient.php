<?php

namespace Src\Telemetry\Infrastructure\Http;

use Illuminate\Support\Facades\Http;
use RuntimeException;

final class ClickHouseClient
{
    public function insertJsonEachRow(string $table, array $rows): void
    {
        if ($rows === []) {
            return;
        }

        $payload = implode("\n", array_map(
            fn (array $row) => json_encode($row, JSON_UNESCAPED_UNICODE),
            $rows,
        ));

        $response = Http::timeout((int) config('booking.clickhouse.timeout', 15))
            ->withBasicAuth(
                (string) config('booking.clickhouse.username'),
                (string) config('booking.clickhouse.password'),
            )
            ->withBody($payload, 'application/json')
            ->post($this->url().'?'.http_build_query([
                'query' => 'INSERT INTO '.$table.' FORMAT JSONEachRow',
                'database' => config('booking.clickhouse.database'),
            ]));

        if (! $response->successful()) {
            throw new RuntimeException('ClickHouse insert failed: '.$response->body());
        }
    }

    public function ping(): bool
    {
        try {
            $response = Http::timeout(3)->get($this->baseUrl().'/ping');

            return $response->successful();
        } catch (\Throwable) {
            return false;
        }
    }

    private function url(): string
    {
        return $this->baseUrl().'/';
    }

    private function baseUrl(): string
    {
        return sprintf(
            'http://%s:%s',
            config('booking.clickhouse.host'),
            config('booking.clickhouse.port'),
        );
    }
}
