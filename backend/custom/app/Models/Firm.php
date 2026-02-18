<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Firm extends Model
{
  protected $fillable = [
    'name','slug','brand_color','brand_logo_disk','brand_logo_path','support_email','website','address_line',
    'invoice_prefix','invoice_next_number','invoice_pad','invoice_yearly_reset','invoice_last_year'
  ];
}
