<?php

namespace App\Models\HR;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\HR\Employee;

class AttendanceLog extends Model
{
    use HasFactory;

    protected $table = 'attendance_logs';
    protected $primaryKey = 'log_id';

    protected $fillable = [
        'emp_id',
        'work_date',
        'check_in',
        'check_out',
        'work_hours',
        'late_minutes',
        'early_leave_minutes',
        'status',
        'note',
    ];

    protected $casts = [
        'work_date' => 'date:Y-m-d',
        'check_in' => 'datetime:Y-m-d H:i:s',
        'check_out' => 'datetime:Y-m-d H:i:s',
        'work_hours' => 'float',
        'late_minutes' => 'integer',
        'early_leave_minutes' => 'integer',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'emp_id', 'emp_id');
    }
}