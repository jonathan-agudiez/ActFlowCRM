<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;

class TaskReminderMail extends Mailable implements ShouldQueue
{
  use Queueable, SerializesModels;

  public function __construct(
    public array $branding,
    public string $firmName,
    public string $userName,
    public string $title,
    public ?string $dueAtIso,
    public string $kind, // due_soon|overdue
    public string $appUrl
  ) {}

  public function build()
  {
    $subject = $this->kind === 'overdue'
      ? "Overdue task – {$this->title}"
      : "Task due soon – {$this->title}";

    return $this
      ->subject(($this->branding['name'] ?? 'ActFlow') . " – " . $subject)
      ->view('emails.task_reminder')
      ->with([
        'branding' => $this->branding,
        'firmName' => $this->firmName,
        'userName' => $this->userName,
        'title' => $this->title,
        'dueAtIso' => $this->dueAtIso,
        'kind' => $this->kind,
        'appUrl' => $this->appUrl,
      ]);
  }
}
