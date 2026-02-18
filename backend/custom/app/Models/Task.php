<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Task extends Model
{
  protected $fillable = [
    'firm_id','poa_id','title','status','due_at','assigned_user_id'
  ];

  protected $casts = [
    'due_at' => 'datetime',
  ];
}
