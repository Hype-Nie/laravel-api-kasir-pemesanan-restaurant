<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'method',
        'status',
        'amount',
        'transaction_id',
        'provider',
        'external_id',
        'xendit_invoice_id',
        'invoice_url',
        'invoice_status',
        'channel_code',
        'paid_at',
        'webhook_payload',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'webhook_payload' => 'array',
        ];
    }
}
