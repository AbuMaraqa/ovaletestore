<?php

use App\Models\Product;

/** Saves that used to end in a 500 instead of saving (or a readable validation message). */
function variablePayload(array $attr, array $variants, array $overrides = []): array
{
    return array_replace_recursive([
        'type' => 'variable',
        'status' => 'published',
        'translations' => ['ar' => ['name' => 'منتج بمتغيرات']],
        'attributes' => [['attribute_id' => $attr['id'], 'term_ids' => $attr['term_ids'], 'used_for_variations' => true, 'is_visible' => true]],
        'variants' => $variants,
    ], $overrides);
}

function variantRow(int $termId, ?string $sku, string $price = '10.00'): array
{
    return ['term_ids' => [$termId], 'sku' => $sku, 'regular_price' => $price, 'stock_status' => 'in_stock'];
}

beforeEach(function () {
    $this->actingAs(staffUser('product-manager'));
    $attribute = makeAttribute('size', ['S', 'M', 'L']);
    $this->attr = ['id' => $attribute->id, 'term_ids' => $attribute->terms->pluck('id')->all()];
    [$this->s, $this->m, $this->l] = $this->attr['term_ids'];
});

it('swaps SKUs between two variants of the same product', function () {
    $this->post(route('admin.products.store'), variablePayload($this->attr, [variantRow($this->s, 'SKU-A'), variantRow($this->m, 'SKU-B')]))
        ->assertSessionHasNoErrors();
    $product = Product::query()->latest('id')->first();

    $this->put(route('admin.products.update', $product), variablePayload($this->attr, [variantRow($this->s, 'SKU-B'), variantRow($this->m, 'SKU-A')]))
        ->assertRedirect()->assertSessionHasNoErrors();

    expect($product->variants()->orderBy('sort_order')->pluck('sku')->all())->toBe(['SKU-B', 'SKU-A']);
});

it('moves a SKU to a new variant when the old variant is removed', function () {
    $this->post(route('admin.products.store'), variablePayload($this->attr, [variantRow($this->s, 'SKU-A')]))
        ->assertSessionHasNoErrors();
    $product = Product::query()->latest('id')->first();

    // Staff change the size of the only variant from S to L and keep its SKU.
    $this->put(route('admin.products.update', $product), variablePayload($this->attr, [variantRow($this->l, 'SKU-A')]))
        ->assertRedirect()->assertSessionHasNoErrors();

    expect($product->variants()->pluck('sku')->all())->toBe(['SKU-A']);
});

it('turns a simple product into a variable one that keeps the SKU', function () {
    $this->post(route('admin.products.store'), [
        'type' => 'simple', 'status' => 'published',
        'translations' => ['ar' => ['name' => 'منتج بسيط']],
        'variants' => [['sku' => 'SKU-A', 'regular_price' => '10.00', 'stock_status' => 'in_stock']],
    ])->assertSessionHasNoErrors();
    $product = Product::query()->latest('id')->first();

    $this->put(route('admin.products.update', $product), variablePayload($this->attr, [variantRow($this->s, 'SKU-A')]))
        ->assertRedirect()->assertSessionHasNoErrors();

    expect($product->variants()->pluck('sku')->all())->toBe(['SKU-A']);
});

it('saves a sale end date without a start date', function () {
    $this->post(route('admin.products.store'), [
        'type' => 'simple', 'status' => 'published',
        'translations' => ['ar' => ['name' => 'منتج بخصم']],
        'variants' => [['regular_price' => '10.00', 'sale_price' => '8.00', 'sale_ends_at' => now()->addWeek()->toDateString(), 'stock_status' => 'in_stock']],
    ])->assertRedirect()->assertSessionHasNoErrors();
});

it('answers malformed input with validation errors, not a server error', function () {
    $this->post(route('admin.products.store'), [
        'type' => 'simple', 'status' => 'published',
        'translations' => ['ar' => ['name' => 'منتج'], 'en' => 'not-an-array'],
        'category_ids' => 'nope',
        'primary_category_id' => 1,
        'attributes' => ['not-a-row'],
        'variants' => [['regular_price' => '10.00', 'stock_status' => 'in_stock']],
    ])->assertStatus(302)->assertSessionHasErrors(['category_ids', 'attributes.0.attribute_id']);
});

it('lets a new product reuse the SKU and barcode of a deleted one', function () {
    $simple = fn (string $name) => [
        'type' => 'simple', 'status' => 'published',
        'translations' => ['ar' => ['name' => $name]],
        'variants' => [['sku' => 'SKU-REUSED', 'barcode' => '7290010402038', 'regular_price' => '10.00', 'stock_status' => 'in_stock']],
    ];
    $this->post(route('admin.products.store'), $simple('منتج قديم'))->assertSessionHasNoErrors();
    $old = Product::query()->latest('id')->first();

    $this->delete(route('admin.products.destroy', $old))->assertRedirect();
    expect($old->variants()->first()->only(['sku', 'barcode']))->toBe(['sku' => null, 'barcode' => null]);

    $this->post(route('admin.products.store'), $simple('منتج جديد'))->assertSessionHasNoErrors();
    $new = Product::query()->latest('id')->first();

    expect($new->id)->not->toBe($old->id)
        ->and($new->variants()->first()->only(['sku', 'barcode']))->toBe(['sku' => 'SKU-REUSED', 'barcode' => '7290010402038']);
});
