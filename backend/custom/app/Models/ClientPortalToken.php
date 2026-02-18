<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClientPortalToken extends Model
{
  protected $table = 'client_portal_tokens';
  protected $fillable = ['poa_id','token','expires_at','revoked_at'];
  protected $casts = [
    'expires_at' => 'datetime',
    'revoked_at' => 'datetime',
  ];
}
