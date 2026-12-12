<?php

/** The admin search box is free text: commas and English words must never break a list (was a 500 on "Lotus, Biscoff"). */
it('searches admin lists with free english text including commas', function (string $route, string $term) {
    makeSimpleProduct('لوتس Lotus, Biscoff');

    $this->actingAs(staffUser('admin'))
        ->get(route($route, ['filter' => ['search' => $term]]))
        ->assertOk();
})->with([
    'admin.products.index', 'admin.orders.index', 'admin.customers.index', 'admin.categories.index', 'admin.brands.index',
])->with(['Lotus', 'Lotus, Biscoff', 'Nutella 3kg', "O'Reilly"]);

it('finds a product whose english name contains a comma', function () {
    $product = makeSimpleProduct('لوتس Lotus, Biscoff');

    $this->actingAs(staffUser('admin'))
        ->get(route('admin.products.index', ['filter' => ['search' => 'Lotus, Biscoff']]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->has('products.data', 1)->where('products.data.0.id', $product->id));
});

it('lets product photos load when the store is opened on another host than APP_URL (www vs bare domain)', function () {
    config(['csp.enabled' => true, 'app.url' => 'https://ovaletestore.com', 'filesystems.disks.public.url' => 'https://ovaletestore.com/storage']);

    $csp = (string) $this->get(route('storefront.home'))->headers->get('Content-Security-Policy');

    expect($csp)->toMatch('#img-src [^;]*https://ovaletestore\.com#');
});

it('sends www visitors to the one canonical host with a single 301, keeping path and query', function () {
    config(['app.url' => 'https://ovaletestore.com']);

    $this->get('https://www.ovaletestore.com/ar/shop?q=cake')
        ->assertStatus(301)
        ->assertRedirect('https://ovaletestore.com/ar/shop?q=cake');

    $this->get('https://ovaletestore.com/ar')->assertOk();
});
