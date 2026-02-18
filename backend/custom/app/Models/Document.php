<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Document extends Model
{
  protected $table = 'documents';
  protected $fillable = [
    'firm_id','name','mime','size_bytes','storage_disk','storage_path','tag',
    'sha256','uploaded_via','uploaded_by_user_id','uploaded_ip','uploaded_user_agent','uploaded_at'
  ];
  protected $casts = [
    'uploaded_at' => 'datetime',
  ];
}
