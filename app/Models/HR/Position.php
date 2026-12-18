<?php

namespace App\Models\HR;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\HR\Employee;

class Position extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'positions';
    protected $primaryKey = 'position_id';

    protected $fillable = [
        'title',
        'dept_id',
        'min_salary',
        'max_salary',
        'description',
    ];

    protected $casts = [
        'position_id' => 'integer',
        'dept_id'     => 'integer',
        'min_salary'  => 'float',
        'max_salary'  => 'float',
    ];

    // ទំនាក់ទំនងជាមួយ Department
    public function department()
    {
        return $this->belongsTo(Department::class, 'dept_id', 'dept_id');
    }

    // ទំនាក់ទំនងជាមួយ Employees
    public function employees()
    {
        return $this->hasMany(Employee::class, 'position_id', 'position_id');
    }
}