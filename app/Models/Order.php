<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use App\Models\OrderDetail;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\User;
use App\Models\Invoice;
use App\Models\Delivery;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $table = 'orders';
    protected $fillable = [
        'order_number',
        'customer_id',
        'user_id',
        'subtotal',
        'order_type',
        'discount_amount',
        'table_id',      // <-- បន្ថែម
        'table_name',    // <-- បន្ថែម
        'tax_amount',
        'total_amount',
        'status',

    ];

    protected $guarded = ['id'];
    public function details()
    {
        return $this->hasMany(OrderDetail::class, 'order_id');
    }
    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }
    public function payment()
    {
        return $this->hasOne(Payment::class);
    }
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function store()
    {
        return $this->belongsTo(Store::class, 'store_id');
    }
    public function invoice()
    {
        return $this->hasOne(Invoice::class, 'order_id', 'id');
    }
    public function delivery()
    {
        return $this->hasOne(Delivery::class, 'order_id', 'id');
    }
}