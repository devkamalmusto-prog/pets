<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schedule;

Schedule::command('pets:sync-care')->dailyAt('00:10')->onOneServer();
Schedule::command('media:prune')->dailyAt('03:10')->withoutOverlapping()->onOneServer();
Schedule::command('sanctum:prune-expired --hours=24')->dailyAt('03:20')->onOneServer();
Schedule::command('billing:remind')->dailyAt('07:20')->withoutOverlapping()->onOneServer();
Schedule::command('family:remind')->dailyAt('08:10')->withoutOverlapping()->onOneServer();
Schedule::command('occasions:remind')->dailyAt('07:30')->withoutOverlapping()->onOneServer();
Schedule::command('care:remind')->dailyAt('07:10')->withoutOverlapping()->onOneServer();
