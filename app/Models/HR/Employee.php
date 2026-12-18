<?php

namespace App\Models\HR;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use App\Models\HR\Shift;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'employees';
    protected $primaryKey = 'emp_id';

    protected $fillable = [
        'user_id',
        'emp_code',
        'full_name_en',
        'full_name_kh',
        'gender',
        'dob',
        'phone',
        'national_id',
        'address',
        'currend_address', // បន្ថែម
        'marital_status', // បន្ថែម,
        'photo',
        'dept_id',
        'position_id',
        'shift_id',
        'join_date',
        'base_salary',
        'status',
    ];

    protected $casts = [
        'emp_id'      => 'integer',
        'user_id'     => 'integer',
        'dept_id'     => 'integer',
        'position_id' => 'integer',
        'shift_id'    => 'integer',
        'base_salary' => 'float',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function department()
    {
        return $this->belongsTo(Department::class, 'dept_id', 'dept_id');
    }

    public function position()
    {
        return $this->belongsTo(Position::class, 'position_id', 'position_id');
    }

    public function shift()
    {
        return $this->belongsTo(Shift::class, 'shift_id', 'shift_id');
    }
}