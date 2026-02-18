<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Matter extends Model
{
  protected $table = 'matters';
  protected $fillable = ['firm_id','title','responsible_user_id','status'];
}
