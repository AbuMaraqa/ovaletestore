<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Homepage content blocks. Image values are public-disk paths of optimized WebP files
 * (originals kept under home/originals). Plain comments on purpose: laravel-settings derives casts from @var generics.
 */
class HomeSettings extends Settings
{
    // Homepage slider, in order. Each slide: key, image (real width => path), mobile_image (width => path or []),
    // title / subtitle / cta_label (locale => text), url (null = shop). See App\Actions\Home\SaveHeroSlides.
    public array $hero_slides;

    // list of paths (brand logos strip)
    public array $brand_logos;

    // list of paths (spotlight collage)
    public array $spotlight_images;

    // locale => text
    public array $spotlight_title;

    // locale => text
    public array $spotlight_text;

    public ?int $spotlight_category_id;

    public static function group(): string
    {
        return 'home';
    }
}
