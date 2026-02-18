<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserPref extends Model
{
  protected $table = 'user_prefs';

  protected $fillable = [
    'firm_id','user_id','email_task_due','email_task_overdue','email_invoice_paid','timezone'
  ];

  protected $casts = [
    'email_task_due' => 'boolean',
    'email_task_overdue' => 'boolean',
    'email_invoice_paid' => 'boolean',
  ];
}
