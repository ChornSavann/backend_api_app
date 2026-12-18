<?php

namespace App\Models\HR;
use App\Models\HR\Employee;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LeaveRequest extends Model
{
    use HasFactory;

    protected $table = 'leave_requests';
    protected $primaryKey = 'leave_id';

    protected $fillable = [
        'emp_id',
        'holiday_id',
        'leave_type',
        'start_date',
        'end_date',
        'total_days',
        'reason',
        'status',
        'approved_by',
        'approved_at',
        'reject_reason',
    ];

    protected $casts = [
        'start_date' => 'date:Y-m-d',
        'end_date' => 'date:Y-m-d',
        'total_days' => 'float',
        'approved_at' => 'datetime:Y-m-d H:i:s',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'emp_id', 'emp_id');
    }

    public function publicHoliday()
    {
        return $this->belongsTo(PublicHoliday::class, 'holiday_id', 'holiday_id');
    }

    public function approver()
    {
        return $this->belongsTo(Employee::class, 'approved_by', 'emp_id');
    }
}