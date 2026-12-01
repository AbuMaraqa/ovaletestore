<?php

use App\Models\Product;
use App\Queries\PosCatalog;
use App\Support\Barcode;

/** Every variant has a barcode: the maker's (typed in / old SKU) or a generated store EAN-13; printable as stickers. */
it('computes GS1 check digits and recognises real barcodes', function () {
    expect(Barcode::checkDigit('729001040203'))->toBe(8)
        ->and(Barcode::isGtin('7290010402038'))->toBeTrue()
        ->and(Barcode::isGtin('7290010402039'))->toBeFalse()
        ->and(Barcode::isGtin('OT0310'))->toBeFalse()
        ->and(Barcode::symbology('7290010402038'))->toBe('EAN13')
        ->and(Barcode::symbology('231234577092'))->toBe('C128C')
        ->and(Barcode::symbology('OT-0310'))->toBe('C128B');
});

it('reads the old SKU as a barcode only when it is one', function () {
    expect(Barcode::fromSku('7290010402038'))->toBe('7290010402038')
        ->and(Barcode::fromSku('1231234568625\\\\'))->toBe('1231234568625') // Woo's de-duplicated SKU
        ->and(Barcode::fromSku('OT0310'))->toBeNull()
        ->and(Barcode::fromSku(null))->toBeNull();
});

it('gives a new variant a valid store barcode when none is entered', function () {
    $variant = makeSimpleProduct()->variants()->first();

    expect($variant->barcode)->toStartWith(Barcode::STORE_PREFIX)
        ->and(strlen($variant->barcode))->toBe(13)
        ->and(Barcode::isGtin($variant->barcode))->toBeTrue();
});

it('uses a numeric SKU as the barcode, unless another item already has it', function () {
    $first = makeSimpleProduct(variant: ['sku' => '7290010402038'])->variants()->first();
    $second = makeSimpleProduct(variant: ['sku' => '7290010402038\\'])->variants()->first();

    expect($first->barcode)->toBe('7290010402038')
        ->and($second->barcode)->toStartWith(Barcode::STORE_PREFIX);
});

it('saves a scanned barcode from the product form and keeps it when the field is left empty', function () {
    $this->actingAs(staffUser('product-manager'));
    $payload = fn (?string $barcode) => [
        'type' => 'simple', 'status' => 'published',
        'translations' => ['ar' => ['name' => 'منتج بباركود']],
        'variants' => [['sku' => 'A-1', 'barcode' => $barcode, 'regular_price' => '10.00', 'stock_status' => 'in_stock']],
    ];

    $this->post(route('admin.products.store'), $payload('7290102848027'))->assertSessionHasNoErrors();
    $product = Product::query()->latest('id')->first();
    expect($product->variants()->value('barcode'))->toBe('7290102848027');

    $this->put(route('admin.products.update', $product), $payload(null))->assertSessionHasNoErrors();
    expect($product->variants()->value('barcode'))->toBe('7290102848027');

    $this->put(route('admin.products.update', $product), $payload('ABC 123'))->assertSessionHasErrors('variants.0.barcode');
});

it('refuses a barcode that another product already uses', function () {
    makeSimpleProduct(variant: ['barcode' => '7290102848027']);
    $this->actingAs(staffUser('product-manager'));

    $this->post(route('admin.products.store'), [
        'type' => 'simple', 'status' => 'published',
        'translations' => ['ar' => ['name' => 'منتج آخر']],
        'variants' => [['barcode' => '7290102848027', 'regular_price' => '10.00', 'stock_status' => 'in_stock']],
    ])->assertSessionHasErrors('variants.0.barcode');
});

it('swaps barcodes between two variants of the same product', function () {
    $this->actingAs(staffUser('product-manager'));
    $attribute = makeAttribute('size', ['S', 'M']);
    [$s, $m] = $attribute->terms->pluck('id')->all();
    $payload = fn (string $a, string $b) => [
        'type' => 'variable', 'status' => 'published',
        'translations' => ['ar' => ['name' => 'منتج بمتغيرات']],
        'attributes' => [['attribute_id' => $attribute->id, 'term_ids' => [$s, $m], 'used_for_variations' => true, 'is_visible' => true]],
        'variants' => [
            ['term_ids' => [$s], 'barcode' => $a, 'regular_price' => '10.00', 'stock_status' => 'in_stock'],
            ['term_ids' => [$m], 'barcode' => $b, 'regular_price' => '10.00', 'stock_status' => 'in_stock'],
        ],
    ];

    $this->post(route('admin.products.store'), $payload('11111111', '22222222'))->assertSessionHasNoErrors();
    $product = Product::query()->latest('id')->first();
    $this->put(route('admin.products.update', $product), $payload('22222222', '11111111'))->assertSessionHasNoErrors();

    expect($product->variants()->orderBy('sort_order')->pluck('barcode')->all())->toBe(['22222222', '11111111']);
});

it('prints barcode stickers for the selected products, for staff only', function () {
    $a = makeSimpleProduct(variant: ['barcode' => '7290010402038']);
    $b = makeSimpleProduct(variant: ['barcode' => 'OVL-1']);

    $this->actingAs(staffUser('product-manager'))
        ->get(route('admin.products.barcodes', ['ids' => "{$a->id},{$b->id}", 'copies' => 2]))
        ->assertOk()->assertHeader('Content-Type', 'application/pdf');

    $this->actingAs(staffUser('sales-rep'))
        ->get(route('admin.products.barcodes', ['ids' => $a->id]))
        ->assertForbidden();
});

it('finds products by barcode in the admin list and lists it in the POS catalog', function () {
    $product = makeSimpleProduct('منتج للبحث', variant: ['barcode' => '7290102849253']);

    $this->actingAs(staffUser('product-manager'))
        ->get(route('admin.products.index', ['filter' => ['search' => '7290102849253']]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->has('products.data', 1)->where('products.data.0.id', $product->id));

    $item = collect(app(PosCatalog::class)->get()['items'])->firstWhere('id', $product->variants()->value('id'));
    expect($item['barcode'])->toBe('7290102849253');
});
