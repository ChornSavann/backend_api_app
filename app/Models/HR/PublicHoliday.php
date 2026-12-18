<?php

namespace App\Models\HR;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\HR\LeaveRequest;

class PublicHoliday extends Model
{
    use HasFactory;

    protected $table = 'public_holidays';
    protected $primaryKey = 'holiday_id';

    protected $fillable = [
        'title_kh',
        'title_en',
        'holiday_date',
        'year',
        'is_paid',
        'note',
    ];

    protected $casts = [
        'holiday_date' => 'date:Y-m-d',
        'year' => 'integer',
        'is_paid' => 'boolean',
    ];

    public function leaveRequests()
    {
        return $this->hasMany(LeaveRequest::class, 'holiday_id', 'holiday_id');
    }
}