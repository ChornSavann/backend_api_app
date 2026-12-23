<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Bank extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'bank';

    protected $fillable = [
        'name',
        'account_name',
        'account_number',
        'currency',
        'payment_type',
        'logo',
        'bakong_id',
        'qr_image',
        'branch',
        'branch_id',
        'status',
        'is_default',
        'show_on_pos',
        'show_on_receipt',
        'sort_order',
        'require_reference',
    ];

    protected $casts = [
        'status'            => 'boolean',
        'is_default'        => 'boolean',
        'show_on_pos'       => 'boolean',
        'show_on_receipt'   => 'boolean',
        'require_reference' => 'boolean',
        'sort_order'        => 'integer',
        'branch_id'         => 'integer',
    ];

    protected $appends = [
        'logo_url',
        'qr_image_url',
    ];



    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'bank_id');
    }

    public function branchInfo(): BelongsTo
    {
        return $this->belongsTo(Store::class, 'branch_id');
    }

    private function buildBankAssetUrl(?string $path): ?string
    {
        if (!$path) {
            return null;
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        $clean = ltrim(str_replace('\\', '/', $path), '/');

        if (str_starts_with($clean, 'bank/')) {
            return asset($clean);
        }
        if (str_starts_with($clean, 'storage/')) {
            return asset($clean);
        }

        return asset("bank/{$clean}");
    }

    public function getLogoUrlAttribute(): ?string
    {
        return $this->buildBankAssetUrl($this->logo);
    }

    public function getQrImageUrlAttribute(): ?string
    {
        return $this->buildBankAssetUrl($this->qr_image);
    }



    public function scopeActive($query)
    {
        return $query->where('status', 1);
    }

    public function scopeForPos($query)
    {
        return $query->where('status', 1)->where('show_on_pos', true);
    }

    public function scopeForReceipt($query)
    {
        return $query->where('status', 1)->where('show_on_receipt', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderByDesc('is_default')
            ->orderBy('sort_order')
            ->orderBy('id');
    }



    protected static function booted(): void
    {
        static::saving(function (Bank $bank) {
            if ($bank->is_default) {
                $query = static::where('id', '!=', $bank->id ?? 0);
                if ($bank->branch_id) {
                    $query->where('branch_id', $bank->branch_id);
                } else {
                    $query->whereNull('branch_id');
                }
                $query->update(['is_default' => false]);
            }
        });
    }
}