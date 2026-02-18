<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FirmInvite extends Model
{
  protected $table = 'firm_invites';
  protected $fillable = [
    'firm_id','email','role_id','token','expires_at','invited_by_user_id','accepted_at','accepted_user_id','revoked_at'
  ];
  protected $casts = [
    'expires_at' => 'datetime',
    'accepted_at' => 'datetime',
    'revoked_at' => 'datetime',
  ];
}
