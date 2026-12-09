<?php

use Inertia\Testing\AssertableInertia as Assert;

it('lists only products whose sale price applies right now', function () {
    makeSimpleProduct('شوكولاتة بعرض', '50.00', ['sale_price' => 4000]);
    makeSimpleProduct('عرض قادم', '30.00', ['sale_price' => 2000, 'sale_starts_at' => now()->addDay()->toDateTimeString()]);
    makeSimpleProduct('عرض منتهي', '30.00', ['sale_price' => 2000, 'sale_ends_at' => now()->subDay()->toDateTimeString()]);
    makeSimpleProduct('بدون عرض', '30.00');
    makeSimpleProduct('مسودة بعرض', '30.00', ['sale_price' => 2000], ['status' => 'draft']);

    $this->get(route('storefront.offers'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Storefront/Catalog/Index')
            ->has('products.data', 1)
            ->where('products.data.0.name', 'شوكولاتة بعرض')
            ->where('offers.url', route('storefront.offers'))
            ->where('filters.sale', true)
            ->where('seo', fn ($tags) => str_contains(seoTag($tags, 'title'), __('storefront.offers'))));
});

it('keeps the offer filter on while other filters change', function () {
    makeSimpleProduct('عرض رخيص', '20.00', ['sale_price' => 1000]);
    makeSimpleProduct('عرض غالي', '90.00', ['sale_price' => 8000]);
    makeSimpleProduct('رخيص بدون عرض', '15.00');

    $this->get(route('storefront.offers', ['price_max' => 50, 'sale' => 0]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 1)
            ->where('products.data.0.name', 'عرض رخيص'));
});
