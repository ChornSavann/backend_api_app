<?php

namespace App\Models\HR;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\HR\Employee;

class LeaveBalance extends Model
{
    use HasFactory;

    protected $table = 'leave_balances';
    protected $primaryKey = 'balance_id';

    protected $fillable = [
        'emp_id',
        'year',
        'leave_type',
        'total_days',
        'used_days',
        'remaining_days',
    ];

    protected $casts = [
        'year' => 'integer',
        'total_days' => 'float',
        'used_days' => 'float',
        'remaining_days' => 'float',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'emp_id', 'emp_id');
    }
}