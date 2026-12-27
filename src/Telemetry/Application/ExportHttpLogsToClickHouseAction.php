<?php

namespace Src\Telemetry\Application;

use App\Models\HttpRequestLog;
use Src\Telemetry\Infrastructure\Http\ClickHouseClient;

final class ExportHttpLogsToClickHouseAction
{
    public function __construct(private ClickHouseClient $client) {}

    public function execute(int $chunkSize = 1000): int
    {
        $exported = 0;

        HttpRequestLog::query()
            ->orderBy('id')
            ->chunkById($chunkSize, function ($logs) use (&$exported) {
                $rows = [];
                $ids = [];
                foreach ($logs as $log) {
                    $ids[] = $log->id;
                    $rows[] = [
                        'id' => $log->id,
                        'request_id' => $log->request_id,
                        'method' => $log->method,
                        'path' => $log->path,
                        'query_params' => json_encode($log->query_params, JSON_UNESCAPED_UNICODE),
                        'request_headers' => json_encode($log->request_headers, JSON_UNESCAPED_UNICODE),
                        'request_body' => json_encode($log->request_body, JSON_UNESCAPED_UNICODE),
                        'status_code' => (int) $log->status_code,
                        'duration_ms' => (int) $log->duration_ms,
                        'ip_address' => (string) $log->ip_address,
                        'user_id' => $log->user_id,
                        'user_agent' => (string) $log->user_agent,
                        'created_at' => optional($log->created_at)?->format('Y-m-d H:i:s.v') ?? now()->format('Y-m-d H:i:s.v'),
                    ];
                }

                $this->client->insertJsonEachRow('http_request_logs', $rows);
                HttpRequestLog::query()->whereIn('id', $ids)->delete();
                $exported += count($ids);
            });

        return $exported;
    }
}
