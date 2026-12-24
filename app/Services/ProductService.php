<?php

namespace App\Services;

use App\Repositories\ProductRepository;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\RepositoryInterface\ProductInterface;

class ProductService
{
    protected ProductRepository $productRepository;

    public function __construct(ProductInterface $productRepository)
    {
        $this->productRepository = $productRepository;
    }

    public function getCountProducts()
    {
        return $this->productRepository->CountProducts();
    }

    public function posProducts(){
        return $this->productRepository->posProduct();
    }
    
    public function getProductsWithMinQty()
    {
        return $this->productRepository->getProductsWithMinQty();
    }

    public function getAllProducts()
    {
        return $this->productRepository->getAllProducts();
    }

    public function getAllCategories()
    {
        return $this->productRepository->getAllCategories();
    }

    public function getUnits()
    {
        return $this->productRepository->getUnits();
    }

    public function getBrands()
    {
        return $this->productRepository->getBrands();
    }

    public function getProductById($id)
    {
        return $this->productRepository->getProductById($id);
    }

    public function createProduct(array $data)
    {
        return $this->productRepository->createProduct($data);
    }

    public function updateProduct($id, array $data)
    {
        return $this->productRepository->updateProduct($id, $data);
    }

    public function deleteProduct($id)
    {
        return $this->productRepository->deleteProduct($id);
    }
    public function getBrandById($id)
    {
        return $this->productRepository->getBrandById($id);
    }

    public function getCategoryById($id)
    {
        return $this->productRepository->getCategoryById($id);
    }

    public function getProductByBarcode($barcode)
    {
        return $this->productRepository->getByBarcode($barcode);
    }

    public function getLowStockProducts(bool $sendAlert = false): array
    {
        $lowStockItems = $this->productRepository->getLowStockProducts();

        if ($sendAlert && $lowStockItems->isNotEmpty()) {
            $this->sendSummaryTelegramAlert($lowStockItems);
        }

        return [
            'count' => $lowStockItems->count(),
            'data'  => $lowStockItems,
        ];
    }

    public function sendSummaryTelegramAlert($items): void
    {
        $token  = config('services.telegram.bot_token') ?: env('TELEGRAM_BOT_TOKEN');
        $chatId = config('services.telegram.chat_id') ?: env('TELEGRAM_CHAT_ID');

        if (!$token || !$chatId || $items->isEmpty()) {
            return;
        }

        // បំបែកទំនិញជា ២ ក្រុម៖ អស់ពីស្តុក (<= 0) និង ជិតអស់ពីស្តុក (> 0)
        $outOfStock = $items->filter(fn($item) => (float) $item->stock_quantity <= 0);
        $lowStock   = $items->filter(fn($item) => (float) $item->stock_quantity > 0);

        $lines = [
            "🚨⚠️ <b>របាយការណ៍ស្តុកទំនិញ (STOCK ALERT REPORT)</b>",
            "━━━━━━━━━━━━━━━━━━━━",
            "📦 សរុបទំនិញត្រូវបញ្ជាទិញបន្ថែម៖ <b>{$items->count()} មុខ</b>",
        ];

        // ១. ផ្នែកទំនិញអស់ពីស្តុក (Out of Stock)
        if ($outOfStock->isNotEmpty()) {
            $lines[] = "";
            $lines[] = "❌🔴 <b>អស់ពីស្តុក ({$outOfStock->count()} មុខ) — ត្រូវនាំចូលបន្ទាន់!</b>";
            foreach ($outOfStock->values() as $idx => $item) {
                $no    = $idx + 1;
                $name  = e($item->name);
                $sku   = e($item->sku ?? 'N/A');
                $alert = (float) ($item->alert_quantity ?? 5);

                $lines[] = "  {$no}. 🏷️ <b>{$name}</b> (<code>{$sku}</code>)";
                $lines[] = "      └ ⛔ នៅសល់៖ <b>0</b> | 🔔 Alert: <code>{$alert}</code>";
            }
        }

        // ២. ផ្នែកទំនិញជិតអស់ពីស្តុក (Low Stock)
        if ($lowStock->isNotEmpty()) {
            $lines[] = "";
            $lines[] = "⚠️🟡 <b>ជិតអស់ពីស្តុក ({$lowStock->count()} មុខ)</b>";
            foreach ($lowStock->values() as $idx => $item) {
                $no    = $idx + 1;
                $name  = e($item->name);
                $sku   = e($item->sku ?? 'N/A');
                $stock = (float) $item->stock_quantity;
                $alert = (float) ($item->alert_quantity ?? 5);

                $lines[] = "  {$no}. 🏷️ <b>{$name}</b> (<code>{$sku}</code>)";
                $lines[] = "      └ 📉 នៅសល់៖ <b>{$stock}</b> | 🔔 Alert: <code>{$alert}</code>";
            }
        }

        $lines[] = "";
        $lines[] = "━━━━━━━━━━━━━━━━━━━━";
        $lines[] = "🕒 កាលបរិច្ឆេទ៖ <code>" . now()->format('d/m/Y h:i A') . "</code>";

        try {
            $response = Http::timeout(8)->post("https://api.telegram.org/bot{$token}/sendMessage", [
                'chat_id'    => $chatId,
                'text'       => implode("\n", $lines),
                'parse_mode' => 'HTML',
            ]);

            if ($response->failed()) {
                Log::warning('Telegram Low Stock Alert Failed: ' . $response->body());
            }
        } catch (\Throwable $e) {
            Log::warning('Telegram Low Stock Alert Error: ' . $e->getMessage());
        }
    }
}