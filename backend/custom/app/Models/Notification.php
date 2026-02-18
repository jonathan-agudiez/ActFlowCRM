<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
  protected $fillable = [
    'firm_id','user_id','type','title','body','severity','link_type','link_id','read_at'
  ];

  protected $casts = [
    'read_at' => 'datetime',
  ];
}
