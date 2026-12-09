<?php

use App\Models\Category;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

/** The phone menu's categories dropdown shows each category with its photo. */
it('shares each menu category with its image (null when it has none)', function () {
    Storage::fake('public');
    $withPhoto = Category::query()->create(['is_active' => true, 'sort_order' => 1, 'ar' => ['name' => 'شوكولاتة']]);
    $withPhoto->addMedia(UploadedFile::fake()->image('chocolate.jpg', 600, 450))->toMediaCollection('image');
    $noPhoto = Category::query()->create(['is_active' => true, 'sort_order' => 2, 'ar' => ['name' => 'سيروبات']]);
    makeSimpleProduct('شوكولاتة داكنة', '50.00', [], ['category_ids' => [$withPhoto->id]]);
    makeSimpleProduct('سيروب', '30.00', [], ['category_ids' => [$noPhoto->id]]);

    $this->get(route('storefront.shop'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('nav_categories', 2)
            ->where('nav_categories.0.name', 'شوكولاتة')
            ->where('nav_categories.0.image.src', fn ($src) => is_string($src) && $src !== '')
            ->where('nav_categories.1.image', null));
});
