<?php

namespace App\Actions\Home;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Settings → Homepage slider. The form sends the full, ordered list of slides; existing slides are matched by
 * `key` so their photos are kept unless a new file is picked. Photos of removed or replaced slides are deleted.
 *
 * Stored slide: key, image (width => path), mobile_image (width => path, may be empty), title / subtitle /
 * cta_label (locale => text), url (null = the shop page).
 */
final class SaveHeroSlides
{
    public function __construct(private readonly StoreHeroImage $images) {}

    /**
     * @param  list<array<string, mixed>>  $input  validated `slides`
     * @param  list<array<string, mixed>>  $current  HomeSettings::$hero_slides
     * @return list<array<string, mixed>>
     */
    public function handle(array $input, array $current): array
    {
        $existing = collect($current)->keyBy('key');
        $obsolete = [];
        $slides = [];

        foreach ($input as $row) {
            $old = isset($row['key']) ? $existing->pull($row['key']) : null;
            $image = $old['image'] ?? [];
            $mobile = $old['mobile_image'] ?? [];

            if (($row['image'] ?? null) instanceof UploadedFile) {
                $obsolete[] = $image;
                $image = $this->images->handle($row['image'], StoreHeroImage::DESKTOP);
            }
            if (($row['mobile_image'] ?? null) instanceof UploadedFile) {
                $obsolete[] = $mobile;
                $mobile = $this->images->handle($row['mobile_image'], StoreHeroImage::MOBILE);
            } elseif (! empty($row['remove_mobile'])) {
                $obsolete[] = $mobile;
                $mobile = [];
            }

            $slides[] = [
                'key' => $old['key'] ?? Str::lower(Str::random(12)),
                'image' => $image,
                'mobile_image' => $mobile,
                'title' => $this->texts($row['title'] ?? []),
                'subtitle' => $this->texts($row['subtitle'] ?? []),
                'cta_label' => $this->texts($row['cta_label'] ?? []),
                'url' => filled($row['url'] ?? null) ? trim((string) $row['url']) : null,
            ];
        }

        // Slides that are no longer in the list take their photos with them.
        foreach ($existing as $removed) {
            $obsolete[] = $removed['image'] ?? [];
            $obsolete[] = $removed['mobile_image'] ?? [];
        }
        foreach ($obsolete as $paths) {
            $this->images->delete($paths);
        }

        return $slides;
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, string>
     */
    private function texts(array $values): array
    {
        return array_map(fn ($v) => trim((string) $v), array_filter($values, fn ($v) => filled($v)));
    }
}
