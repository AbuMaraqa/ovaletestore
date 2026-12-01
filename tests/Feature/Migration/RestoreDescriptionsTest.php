<?php

use App\Migration\Woo\WooImporter;
use App\Models\Product;
use App\Support\RichText;

function restoreRow(array $overrides = []): array
{
    return array_replace([
        'id' => 501,
        'name' => 'كريما طبيخ مستر شيف 500 مل.Mr. Chef Cooking Cream – 500 ml',
        'slug' => 'cream',
        'sku' => 'MC-500',
        'description' => '',
        'short_description' => '',
        'prices' => ['regular_price' => '1850', 'currency_minor_unit' => 2],
        'categories' => [],
        'images' => [],
    ], $overrides);
}

/** Shape of the descriptions pasted from a chat tool into WooCommerce. */
function chatPastedDescription(): string
{
    return '<article class="text-token" data-turn="assistant"><div class="flex"><div class="markdown prose">'
        .'<p data-start="1">انتعش مع <strong>آيس كفي</strong> ☕.</p>'
        .'<p data-start="2">Refresh yourself with <strong>Ice Coffee</strong> ☕.</p>'
        .'</div></div></article><div aria-hidden="true"></div>&nbsp;';
}

it('keeps the text inside layout wrappers and still removes scripts', function () {
    expect(RichText::clean('<article><div><p>نص</p></div></article><script>alert(1)</script>'))->toBe('<p>نص</p>')
        ->and(RichText::clean('<p>&nbsp;</p>'))->toBeNull()
        ->and(RichText::isBlank('<p> &nbsp; </p>'))->toBeTrue()
        ->and(RichText::isBlank('<p>x</p>'))->toBeFalse();
});

it('imports descriptions wrapped in article/div markup', function () {
    (new WooImporter)->importProduct(restoreRow(['description' => chatPastedDescription()]));

    $product = Product::query()->with('translations')->sole();

    expect($product->translate('ar')->description)->toContain('انتعش مع')->not->toContain('Refresh')
        ->and($product->translate('en')->description)->toContain('Refresh yourself');
});

it('fills only empty descriptions from the source file', function () {
    (new WooImporter)->importProduct(restoreRow(['id' => 1, 'slug' => 'a', 'sku' => 'A', 'description' => '<p>&nbsp;</p>']));
    (new WooImporter)->importProduct(restoreRow(['id' => 2, 'slug' => 'b', 'sku' => 'B', 'description' => '<p>وصف كتبه الفريق</p>']));

    $file = tempnam(sys_get_temp_dir(), 'desc');
    file_put_contents($file, json_encode(['1' => chatPastedDescription(), '2' => chatPastedDescription()]));

    $this->artisan('woo:restore-descriptions', ['file' => $file])->assertSuccessful();

    $empty = Product::query()->where('source_id', 1)->with('translations')->sole();
    $edited = Product::query()->where('source_id', 2)->with('translations')->sole();

    expect($empty->translate('ar')->description)->toContain('انتعش مع')
        ->and($empty->translate('en')->description)->toContain('Refresh yourself')
        ->and($edited->translate('ar')->description)->toBe('<p>وصف كتبه الفريق</p>');

    unlink($file);
});

it('adds paragraphs to raw WordPress text like wpautop before splitting the languages', function () {
    (new WooImporter)->importProduct(restoreRow(['description' => '']));

    $file = tempnam(sys_get_temp_dir(), 'desc');
    file_put_contents($file, json_encode(['501' => "<div>\r\n<div>\r\n\r\n<strong>كريما طبخ</strong>\r\n\r\nكريما للطبخ.\r\nمثالية للصوصات.\r\n\r\n<strong>Cooking Cream</strong>\r\n\r\nCream for cooking.\r\nGreat for sauces.\r\n</div>\r\n</div>"]));

    $this->artisan('woo:restore-descriptions', ['file' => $file])->assertSuccessful();
    $product = Product::query()->with('translations')->sole();

    expect($product->translate('ar')->description)->toBe('<p><strong>كريما طبخ</strong></p><p>كريما للطبخ.<br />مثالية للصوصات.</p>')
        ->and($product->translate('en')->description)->toContain('Cream for cooking.')->not->toContain('كريما');

    unlink($file);
});

it('writes nothing in dry-run mode', function () {
    (new WooImporter)->importProduct(restoreRow(['description' => '']));

    $file = tempnam(sys_get_temp_dir(), 'desc');
    file_put_contents($file, json_encode(['501' => chatPastedDescription()]));

    $this->artisan('woo:restore-descriptions', ['file' => $file, '--dry-run' => true])->assertSuccessful();

    expect(Product::query()->with('translations')->sole()->translate('ar')->description)->toBeNull();

    unlink($file);
});
