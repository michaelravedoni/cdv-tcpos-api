<?php

use App\Jobs\SyncProductDelete;
use Codexshaper\WooCommerce\Facades\Product;

it('sets a product to draft in woocommerce', function () {
    $id = 10;

    Product::shouldReceive('update')
        ->once()
        ->with($id, ['status' => 'draft'])
        ->andReturn((object) ['id' => $id, 'status' => 'draft']);

    (new SyncProductDelete($id))->handle();
});
