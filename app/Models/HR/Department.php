<?php

namespace App\Models\HR;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\HR\Employee;

class Department extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'departments';
    protected $primaryKey = 'dept_id';

    protected $fillable = [
        'dept_name',
        'manager_id',
        'description',
    ];

    protected $casts = [
        'dept_id' => 'integer',
        'manager_id' => 'integer',
    ];

  
    public function manager()
    {
        return $this->belongsTo(Employee::class, 'manager_id', 'emp_id');
    }

    // ទំនាក់ទំនងជាមួយ Positions
    public function positions()
    {
        return $this->hasMany(Position::class, 'dept_id', 'dept_id');
    }

  
    public function employees()
    {
        return $this->hasMany(Employee::class, 'dept_id', 'dept_id');
    }
}