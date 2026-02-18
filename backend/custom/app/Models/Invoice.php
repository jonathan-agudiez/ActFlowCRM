<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
  protected $fillable = [
    'firm_id','poa_id','client_name','client_email','number','currency',
    'amount','vat_rate','tax_amount','total_amount','status','issued_on','due_on','paid_on','notes'
  ];

  protected $casts = [
    'issued_on' => 'date',
    'due_on' => 'date',
    'paid_on' => 'date',
    'amount' => 'decimal:2',
    'tax_amount' => 'decimal:2',
    'total_amount' => 'decimal:2',
    'vat_rate' => 'decimal:3',
  ];
}
