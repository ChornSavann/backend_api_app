<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\Category;
use App\Models\ProductSize;
use App\Models\Promotion;

class Product extends Model
{
    use HasFactory;

    protected $table = 'products';

    protected $fillable = [
        'name',
        'slug',
        'category_id',
        'brand_id',
        'unit_id',
        'sku',
        'barcode',
        'cost_price',
        'selling_price',
        'stock_quantity',
        'alert_quantity',
        'image',
        'description',
        'is_active',
    ];

    protected $appends = ['image_url'];
    public function getImageUrlAttribute()
    {
        if (!$this->image) {
            return null;
        }

        if (str_starts_with($this->image, 'http')) {
            return $this->image;
        }

        return asset($this->image);
    }


    public function sizes()
    {
        return $this->hasMany(ProductSize::class);
    }
    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }

    public function unit()
    {
        return $this->belongsTo(Units::class, 'unit_id');
    }
    protected $casts = [
        'images' => 'array',
    ];


    public function promotion()
    {

        return $this->hasOne(Promotion::class)
            ->where('is_active', true)
            ->where(function ($query) {
                $query->whereNull('start_date')->orWhere('start_date', '<=', now());
            })
            ->where(function ($query) {
                $query->whereNull('end_date')->orWhere('end_date', '>=', now());
            });
    }

    protected static function booted(): void
    {
        static::updated(function (Product $product) {
            if (!$product->wasChanged('stock_quantity')) {
                return;
            }

            $oldStock = (int) $product->getOriginal('stock_quantity');
            $newStock = (int) $product->stock_quantity;
            $alertQty = (int) ($product->alert_quantity ?? 0);
            if ($newStock < $oldStock && $newStock <= $alertQty) {
                $product->sendLowStockTelegramNotification();
            }
        });
    }

    public function sendLowStockTelegramNotification(): void
    {
        $token  = config('services.telegram.bot_token') ?: env('TELEGRAM_BOT_TOKEN');
        $chatId = config('services.telegram.chat_id') ?: env('TELEGRAM_CHAT_ID');

        if (!$token || !$chatId) {
            return;
        }

        $sku = $this->sku ?? 'N/A';
        $statusText = $this->stock_quantity <= 0 ? '❌ អស់ពីស្តុក (OUT OF STOCK)' : '⚠️ ជិតអស់ពីស្តុក (LOW STOCK)';

        $message =
            "🚨 *ជូនដំណឹង៖ {$statusText}*\n" .
            "━━━━━━━━━━━━━━━\n" .
            "📦 ទំនិញ៖ *{$this->name}*\n" .
            "🏷️ កូដ (SKU)៖ `{$sku}`\n" .
            "📉 ស្តុកនៅសល់៖ *{$this->stock_quantity}*\n" .
            "🔔 កម្រិតកំណត់ (Alert)៖ `{$this->alert_quantity}`\n" .
            "━━━━━━━━━━━━━━━\n" .
            "🕒 ម៉ោង៖ " . now()->format('d/m/Y H:i');

        try {
            Http::timeout(5)->post("https://api.telegram.org/bot{$token}/sendMessage", [
                'chat_id'    => $chatId,
                'text'       => $message,
                'parse_mode' => 'Markdown',
            ]);
        } catch (\Throwable $e) {
            Log::warning("Telegram Low Stock Alert Error (Product ID {$this->id}): " . $e->getMessage());
        }
    }
}