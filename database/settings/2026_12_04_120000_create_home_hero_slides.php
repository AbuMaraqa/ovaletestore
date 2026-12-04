<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The single hero (photo + headline + text) becomes the first slide of the homepage slider. Its WebP files are
 * re-keyed by their real width: the old "1920" file of a 1672 px photo was announced to browsers as 1920w.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $image = [];
        foreach ((array) $this->old('hero_image') as $path) {
            $file = Storage::disk('public')->path((string) $path);
            $width = is_file($file) ? (int) (getimagesize($file)[0] ?? 0) : 0;
            if ($width > 0) {
                $image[$width] = (string) $path;
            }
        }
        ksort($image, SORT_NUMERIC);

        $title = array_filter((array) $this->old('hero_title'));
        $slides = $image === [] && $title === [] ? [] : [[
            'key' => Str::lower(Str::random(12)),
            'image' => $image,
            'mobile_image' => [],
            'title' => $title,
            'subtitle' => array_filter((array) $this->old('hero_subtitle')),
            'cta_label' => [],
            'url' => null,
        ]];

        $this->migrator->add('home.hero_slides', $slides);
        $this->migrator->deleteIfExists('home.hero_image');
        $this->migrator->deleteIfExists('home.hero_title');
        $this->migrator->deleteIfExists('home.hero_subtitle');
    }

    private function old(string $name): mixed
    {
        $payload = DB::table('settings')->where('group', 'home')->where('name', $name)->value('payload');

        return $payload === null ? null : json_decode((string) $payload, true);
    }
};
