<?php

use App\Settings\HomeSettings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** Settings → Homepage: the slider (ordered slides, WebP photo sizes keyed by real width, texts, links). */
function slideRow(array $overrides = []): array
{
    return array_replace_recursive([
        'title' => ['ar' => 'كل ما تحتاجه للحلويات', 'en' => 'Everything for pastry', 'he' => ''],
        'subtitle' => ['ar' => 'شوكولاتة وحشوات وقهوة', 'en' => '', 'he' => ''],
        'cta_label' => ['ar' => '', 'en' => '', 'he' => ''],
        'url' => '',
    ], $overrides);
}

function savedSlide(string $key, array $image = ['828' => 'home/a-828.webp', '1672' => 'home/a-1672.webp']): array
{
    return ['key' => $key, 'image' => $image, 'mobile_image' => [], 'title' => ['ar' => 'قديم'], 'subtitle' => [], 'cta_label' => [], 'url' => null];
}

it('adds slides with WebP sizes keyed by their real width, never upscaled', function () {
    Storage::fake('public');
    $home = app(HomeSettings::class);
    $home->hero_slides = [];
    $home->save();

    $this->actingAs(staffUser('admin'))
        ->post(route('admin.settings.update', 'home'), ['_method' => 'put', 'slides' => [
            slideRow(['image' => UploadedFile::fake()->image('cake.jpg', 2000, 900), 'url' => '/ar/shop']),
            slideRow(['image' => UploadedFile::fake()->image('banner.jpg', 3000, 1300), 'title' => ['ar' => '', 'en' => '']]),
        ]])
        ->assertSessionHasNoErrors();

    $slides = app(HomeSettings::class)->refresh()->hero_slides;
    expect($slides)->toHaveCount(2)
        ->and(array_keys($slides[0]['image']))->toBe([828, 1280, 1920, 2000]) // a 2000 px photo: no "2560w" file that is really 2000 px
        ->and(array_keys($slides[1]['image']))->toBe([828, 1280, 1920, 2560])
        ->and($slides[0]['url'])->toBe('/ar/shop')
        ->and($slides[1]['title'])->toBe([]);
    foreach ([...$slides[0]['image'], ...$slides[1]['image']] as $path) {
        Storage::disk('public')->assertExists($path);
    }

    $this->get(route('storefront.home'))->assertInertia(fn ($page) => $page
        ->has('slides', 2)
        ->where('slides.0.title', 'كل ما تحتاجه للحلويات')
        ->where('slides.0.url', '/ar/shop')
        ->where('slides.0.image.srcset', fn (string $set) => str_contains($set, ' 2000w') && ! str_contains($set, '2560w'))
        ->where('slides.1.title', null)
        ->where('slides.1.url', route('storefront.shop')));
});

it('keeps, reorders, replaces and removes slides, deleting photos that are no longer used', function () {
    Storage::fake('public');
    foreach (['home/a-828.webp', 'home/a-1672.webp', 'home/b-828.webp'] as $path) {
        Storage::disk('public')->put($path, 'x');
    }
    $home = app(HomeSettings::class);
    $home->hero_slides = [savedSlide('aaa'), savedSlide('bbb', ['828' => 'home/b-828.webp'])];
    $home->save();

    // bbb first and unchanged, aaa removed, a new slide added.
    $this->actingAs(staffUser('admin'))
        ->post(route('admin.settings.update', 'home'), ['_method' => 'put', 'slides' => [
            slideRow(['key' => 'bbb']),
            slideRow(['image' => UploadedFile::fake()->image('new.jpg', 1800, 800)]),
        ]])
        ->assertSessionHasNoErrors();

    $slides = app(HomeSettings::class)->refresh()->hero_slides;
    expect(array_column($slides, 'key')[0])->toBe('bbb')
        ->and($slides[0]['image'])->toBe(['828' => 'home/b-828.webp'])
        ->and($slides[0]['title']['ar'])->toBe('كل ما تحتاجه للحلويات');
    Storage::disk('public')->assertMissing('home/a-828.webp');
    Storage::disk('public')->assertMissing('home/a-1672.webp');
    Storage::disk('public')->assertExists('home/b-828.webp');
});

it('validates photos, links and unknown slides', function () {
    Storage::fake('public');
    $home = app(HomeSettings::class);
    $home->hero_slides = [savedSlide('aaa')];
    $home->save();
    $this->actingAs(staffUser('admin'));
    $post = fn (array $slides) => $this->post(route('admin.settings.update', 'home'), ['_method' => 'put', 'slides' => $slides]);

    $post([slideRow()])->assertSessionHasErrors('slides.0.image'); // a new slide needs a photo
    $post([slideRow(['image' => UploadedFile::fake()->image('small.jpg', 1200, 700)])])->assertSessionHasErrors('slides.0.image');
    $post([slideRow(['key' => 'aaa', 'url' => '//evil.example'])])->assertSessionHasErrors('slides.0.url');
    $post([slideRow(['key' => 'aaa', 'url' => 'javascript:alert(1)'])])->assertSessionHasErrors('slides.0.url');
    $post([slideRow(['key' => 'not-a-slide'])])->assertSessionHasErrors('slides.0.key');
    $post([])->assertSessionHasErrors('slides');
    $post([slideRow(['key' => 'aaa', 'url' => 'https://ovaletestore.com/ar/shop'])])->assertSessionHasNoErrors();
});

it('needs the homepage settings permission', function () {
    $this->actingAs(staffUser('order-manager'))->get(route('admin.settings.edit', 'home'))->assertForbidden();
    $this->actingAs(staffUser('admin'))->get(route('admin.settings.edit', 'home'))->assertOk();
});
