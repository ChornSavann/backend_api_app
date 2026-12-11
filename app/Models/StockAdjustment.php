<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockAdjustment extends Model
{
    use HasFactory;

    protected $table = 'stock_adjustments';

    protected $fillable = [
        'product_id',
        'quantity',
        'type',
        'reason',
        'user_id',
    ];

    // 🔗 ទំនាក់ទំនងជាមួយ Product Model
    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    // 🔗 ទំនាក់ទំនងជាមួយ User Model (អ្នកដែលបានកែសម្រួលស្តុក - ស្រេចចិត្តបើមាន)
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}