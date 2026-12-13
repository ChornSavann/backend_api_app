<?php

namespace App\Console\Commands;

use App\Services\ProductService;
use Illuminate\Console\Command;

class CheckLowStockAlert extends Command
{
    protected $signature = 'stock:check-low';
    protected $description = 'ផ្ញើដំណឹងទំនិញជិតអស់ស្តុកទៅ Telegram នៅម៉ោង 8:00 ព្រឹក';

    public function handle(ProductService $productService): int
    {
        $result = $productService->getLowStockProducts(true);
        $this->info("Sent low stock alert for {$result['count']} items.");
        return self::SUCCESS;
    }
}