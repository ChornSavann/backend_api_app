<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Table extends Model
{
    use HasFactory;

    protected $table = 'tables';

    protected $fillable = [
        'name',
        'zone',
        'capacity',
        'status',
        'is_active',
    ];

    protected $casts = [
        'capacity' => 'integer',
        'is_active' => 'boolean',
    ];

    // Scope សម្រាប់ទាញតែតុដែលកំពុងបើកប្រើប្រាស់
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    // Scope សម្រាប់ទាញតែតុដែលទំនេរ
    public function scopeAvailable($query)
    {
        return $query->where('status', 'available')->where('is_active', true);
    }
}