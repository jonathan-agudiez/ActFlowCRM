<?php

namespace App\Console\Commands;

use App\Mail\TaskReminderMail;
use App\Models\Notification;
use App\Models\UserPref;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class TasksRemind extends Command
{
  protected $signature = 'tasks:remind';
  protected $description = 'Generate in-app and email reminders for tasks due soon/overdue';

  public function handle(): int
  {
    $now = CarbonImmutable::now('UTC');
    $sentOn = $now->toDateString();

    // Due soon: next 24h
    $dueSoon = DB::table('tasks')
      ->where('status','open')
      ->whereNotNull('due_at')
      ->whereBetween('due_at', [$now, $now->addHours(24)])
      ->get();

    // Overdue: due_at < now
    $overdue = DB::table('tasks')
      ->where('status','open')
      ->whereNotNull('due_at')
      ->where('due_at','<',$now)
      ->get();

    $this->process($dueSoon, 'due_soon', $sentOn);
    $this->process($overdue, 'overdue', $sentOn);

    $this->info('OK');
    return 0;
  }

  private function process($tasks, string $kind, string $sentOn): void
  {
    foreach ($tasks as $t) {
      // Deduplicate
      $exists = DB::table('task_reminders')
        ->where('task_id',$t->id)
        ->where('kind',$kind)
        ->where('sent_on',$sentOn)
        ->exists();
      if ($exists) continue;

      DB::table('task_reminders')->insert([
        'firm_id' => $t->firm_id,
        'task_id' => $t->id,
        'kind' => $kind,
        'sent_on' => $sentOn,
        'created_at' => now('UTC'),
        'updated_at' => now('UTC'),
      ]);

      // In-app notification
      $title = $kind === 'overdue' ? 'Task overdue' : 'Task due soon';
      $body = $t->title;
      $severity = $kind === 'overdue' ? 'danger' : 'warning';

      if ($t->assigned_user_id) {
        Notification::create([
          'firm_id' => $t->firm_id,
          'user_id' => $t->assigned_user_id,
          'type' => "task.$kind",
          'title' => $title,
          'body' => $body,
          'severity' => $severity,
          'link_type' => 'task',
          'link_id' => $t->id,
        ]);
      }

      // Email (respect prefs)
      if ($t->assigned_user_id) {
        $pref = UserPref::query()->firstOrCreate(
          ['firm_id'=>$t->firm_id,'user_id'=>$t->assigned_user_id],
          ['email_task_due'=>true,'email_task_overdue'=>true,'email_invoice_paid'=>false,'timezone'=>'UTC']
        );

        $send = $kind === 'overdue' ? $pref->email_task_overdue : $pref->email_task_due;
        if (!$send) continue;

        $user = DB::table('users')->where('id',$t->assigned_user_id)->first(['name','email']);
        if (!$user || !$user->email) continue;

        $branding = \App\Support\FirmBranding::fromFirmId((int)$t->firm_id);
        $firmName = DB::table('firms')->where('id',$t->firm_id)->value('name') ?? 'Firm';
        $appUrl = rtrim(config('actflow.frontend_url'), '/') . '/tasks';

        try {
          Mail::to($user->email)->queue(new TaskReminderMail(
            $branding,
            $firmName,
            $user->name ?? 'there',
            $t->title,
            $t->due_at ? CarbonImmutable::parse($t->due_at)->toIso8601String() : null,
            $kind,
            $appUrl
          ));
        } catch (\Throwable $e) {
          // swallow mail errors in dev/log mailer
        }
      }
    }
  }
}
