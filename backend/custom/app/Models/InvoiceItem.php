<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceItem extends Model
{
  protected $fillable = [
    'invoice_id','description','qty','unit_price','line_total'
  ];

  protected $casts = [
    'qty' => 'decimal:2',
    'unit_price' => 'decimal:2',
    'line_total' => 'decimal:2',
  ];
}
