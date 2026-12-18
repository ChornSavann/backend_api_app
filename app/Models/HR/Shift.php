<?php

namespace App\Models\HR;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Shift extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'shifts';
    protected $primaryKey = 'shift_id';

    protected $fillable = [
        'shift_name',
        'shift_type',
        'start_time',
        'end_time',
        'grace_minutes',
        'break_minutes',
        'is_active',
    ];

    protected $casts = [
        'shift_id'      => 'integer',
        'grace_minutes' => 'integer',
        'break_minutes' => 'integer',
        'is_active'     => 'boolean',
    ];
}