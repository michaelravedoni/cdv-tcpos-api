<?php

use App\Jobs\SyncProductCreate;
use Codexshaper\WooCommerce\Facades\Product;

it('creates a product in woocommerce', function () {
    $data = ['name' => 'New Product'];

    Product::shouldReceive('create')
        ->once()
        ->with($data)
        ->andReturn((object) $data);

    (new SyncProductCreate($data))->handle();
});

it('restores and updates a trashed product when SKU already exists in lookup table', function () {
    $data = ['name' => 'Existing Product', 'sku' => '9723'];

    Product::shouldReceive('create')
        ->once()
        ->with($data)
        ->andThrow(new \Exception('Error: [woocommerce_rest_product_not_created]'));

    Product::shouldReceive('all')
        ->once()
        ->with(['sku' => '9723'])
        ->andReturn(collect());

    Product::shouldReceive('all')
        ->once()
        ->with(['sku' => '9723', 'status' => 'trash'])
        ->andReturn(collect([(object) ['id' => 42, 'sku' => '9723', 'status' => 'trash']]));

    Product::shouldReceive('update')
        ->once()
        ->with(42, array_merge($data, ['status' => 'publish']))
        ->andReturn((object) ['id' => 42, 'status' => 'publish']);

    (new SyncProductCreate($data))->handle();
});
