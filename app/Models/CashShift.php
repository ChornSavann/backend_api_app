<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CashShift extends Model
{
    use HasFactory;

    protected $table = 'cash_shifts';

    protected $fillable = [
        'shift_number',
        'user_id',
        'store_id',
        'opening_cash',
        'expected_cash',
        'closing_cash',
        'difference',
        'total_sales',
        'cash_sales',
        'khqr_sales',
        'card_sales',
        'orders_count',
        'status',
        'note',
        'opened_at',
        'closed_at',
    ];

    protected $casts = [
        'opening_cash' => 'decimal:2',
        'expected_cash' => 'decimal:2',
        'closing_cash' => 'decimal:2',
        'difference' => 'decimal:2',
        'total_sales' => 'decimal:2',
        'cash_sales' => 'decimal:2',
        'khqr_sales' => 'decimal:2',
        'card_sales' => 'decimal:2',
        'orders_count' => 'integer',
        'opened_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}