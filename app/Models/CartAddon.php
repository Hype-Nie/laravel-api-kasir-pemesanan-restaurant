<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CartAddon extends Model
{
    use HasFactory;

    protected $fillable = [
        'cart_id',
        'addon_id',
        'addon_price',
    ];

    protected function casts(): array
    {
        return [
            'addon_price' => 'decimal:2',
        ];
    }
}
