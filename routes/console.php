<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('telemetry:export-http-logs')->dailyAt('01:00');
