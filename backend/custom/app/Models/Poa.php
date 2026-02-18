<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Poa extends Model
{
  protected $table = 'poas';
  protected $fillable = ['firm_id','matter_id','client_name','client_email','poa_type','status'];
}
