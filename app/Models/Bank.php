<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Payment;

class Bank extends Model
{
    use HasFactory;

    protected $table = 'bank';

    protected $fillable = [
        'name',
        'account_number',
        'branch',
        'status',
    ];

    protected $casts = [
        'status' => 'boolean', // បើប្រើ 1/0; បើប្រើ string ('active'/'inactive') ឱ្យដក cast នេះចេញ
    ];

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'bank_id');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 1);
    }
}