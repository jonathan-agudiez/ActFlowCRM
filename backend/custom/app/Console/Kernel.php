<?php

namespace App\Console;

use App\Console\Commands\TasksRemind;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
  protected $commands = [
    TasksRemind::class,
  ];

  protected function schedule(Schedule $schedule): void
  {
    $schedule->command('tasks:remind')->everyFiveMinutes();
  }

  protected function commands(): void
  {
    $this->load(__DIR__.'/Commands');

    require base_path('routes/console.php');
  }
}
