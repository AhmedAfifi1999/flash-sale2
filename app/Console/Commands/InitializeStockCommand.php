<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Services\StockService;
use Illuminate\Console\Command;

class InitializeStockCommand extends Command
{
    protected $signature = 'stock:init {--clear : Clear existing stock data}';
    protected $description = 'Initialize product stock in Redis from database';

    public function handle(StockService $stockService): int
    {
        if ($this->option('clear')) {
            $stockService->clearAllStock();
            $this->info('✓ Cleared existing stock data');
        }

        $products = Product::all();

        $this->info("Initializing stock for {$products->count()} products...");

        $bar = $this->output->createProgressBar($products->count());

        foreach ($products as $product) {
            $stockService->initializeStock($product->id, $product->current_stock);
            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);
        $this->info('✓ Stock initialization completed!');

        // عرض ملخص
        $this->table(
            ['Product ID', 'Name', 'Stock in Redis'],
            $products->map(fn($p) => [
                $p->id,
                $p->name,
                $stockService->getStock($p->id),
            ])
        );

        return self::SUCCESS;
    }
}
