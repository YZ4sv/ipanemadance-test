<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Src\Telemetry\Application\ExportHttpLogsToClickHouseAction;

class ExportHttpLogsCommand extends Command
{
    protected $signature = 'telemetry:export-http-logs {--chunk=1000}';

    protected $description = 'Export buffered HTTP request logs from PostgreSQL to ClickHouse';

    public function handle(ExportHttpLogsToClickHouseAction $action): int
    {
        $count = $action->execute((int) $this->option('chunk'));
        $this->info("Exported {$count} HTTP log rows to ClickHouse.");

        return self::SUCCESS;
    }
}
