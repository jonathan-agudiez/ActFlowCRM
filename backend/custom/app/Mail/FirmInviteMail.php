<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;

class FirmInviteMail extends Mailable implements ShouldQueue
{
  use Queueable, SerializesModels;

  public function __construct(
    public array $branding,
    public string $firmName,
    public string $email,
    public string $roleName,
    public string $acceptUrl,
    public ?string $expiresAtIso
  ) {}

  public function build()
  {
    return $this
      ->subject(($this->branding['name'] ?? 'ActFlow') . " – Invitation")
      ->view('emails.firm_invite')
      ->with([
        'branding' => $this->branding,
        'firmName' => $this->firmName,
        'email' => $this->email,
        'roleName' => $this->roleName,
        'acceptUrl' => $this->acceptUrl,
        'expiresAtIso' => $this->expiresAtIso,
      ]);
  }
}
