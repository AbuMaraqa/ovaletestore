<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** The admin order page shows each bought item with its product photo and a link to the product. */
it('shows the product photo and a link to the product on each order line', function () {
    Storage::fake('public');
    $order = placeWebOrder();
    $item = $order->items()->firstOrFail();
    $item->product->addMedia(UploadedFile::fake()->image('cake.jpg', 600, 600))->toMediaCollection('gallery');

    $this->actingAs(staffUser('admin'))
        ->get(route('admin.orders.show', $order))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('order.items.0.image', fn ($url) => is_string($url) && $url !== '')
            ->where('order.items.0.product_url', route('admin.products.edit', $item->product_id)));
});

it('still shows the line without a photo or link once the product is deleted', function () {
    $order = placeWebOrder();
    $order->items()->firstOrFail()->product->forceDelete();

    $this->actingAs(staffUser('order-manager'))
        ->get(route('admin.orders.show', $order))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('order.items.0.image', null)->where('order.items.0.product_url', null));
});
