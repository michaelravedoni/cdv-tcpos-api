<?php

namespace App\Jobs;

use Codexshaper\WooCommerce\Facades\Product;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use romanzipp\QueueMonitor\Traits\IsMonitored;

class SyncProductCreate implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    use IsMonitored;

    public $id;

    public $data;

    /**
     * The number of times the job may be attempted.
     *
     * @var int
     */
    public $tries = 1;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($data)
    {
        $this->data = $data;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $sku = $this->data['sku'] ?? null;

        try {
            // https://codexshaper.github.io/docs/laravel-woocommerce/#create-product
            Product::create($this->data);

            activity()->withProperties(['group' => 'sync', 'level' => 'warning', 'resource' => 'products'])->log('Product created in Woocommerce');
        } catch (\Throwable $e) {
            if (! $sku || ! str_contains($e->getMessage(), 'woocommerce_rest_product_not_created')) {
                throw $e;
            }

            $existing = $this->findExistingProductBySku((string) $sku);
            if (! $existing) {
                throw $e;
            }

            Product::update($existing->id, array_merge($this->data, ['status' => 'publish']));

            activity()->withProperties(['group' => 'sync', 'level' => 'warning', 'resource' => 'products'])->log('Product restored and updated in Woocommerce | WooId:'.$existing->id.' SKU:'.$sku);
        }
    }

    /**
     * Find an existing WooCommerce product by SKU, including trashed products.
     */
    protected function findExistingProductBySku(string $sku): ?object
    {
        $matches = Product::all(['sku' => $sku]);
        if ($matches->isNotEmpty()) {
            return $matches->first();
        }

        $trashed = Product::all(['sku' => $sku, 'status' => 'trash']);

        return $trashed->isNotEmpty() ? $trashed->first() : null;
    }
}
