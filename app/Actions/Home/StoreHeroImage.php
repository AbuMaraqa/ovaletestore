<?php

namespace App\Actions\Home;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Image\Enums\Fit;
use Spatie\Image\Image;

/**
 * One homepage slider photo: keeps the original (home/originals) and writes WebP widths for the srcset.
 *
 * The map is keyed by the REAL width of each file (a 1672 px photo gives 828/1280/1672, never a file labelled
 * "1920w" that is narrower): a wrong `w` descriptor makes the browser pick a file that is too small and stretch it.
 * Never upscaled. Files get fresh random names, so browsers and CDNs never show a cached old photo.
 */
final class StoreHeroImage
{
    /** Desktop / tablet photo: covers a ~1376 css-px frame at 1× and 2× screens. */
    public const DESKTOP = [828, 1280, 1920, 2560];

    /** Optional portrait photo for phones (frame ≈ 360–430 css px wide at 2–3×). */
    public const MOBILE = [640, 960, 1280];

    /**
     * @param  list<int>  $widths
     * @return array<int, string> real width => public-disk path
     */
    public function handle(UploadedFile $file, array $widths = self::DESKTOP): array
    {
        $disk = Storage::disk('public');
        $name = 'hero-'.Str::lower(Str::random(10));
        $disk->makeDirectory('home/originals');
        $original = (string) $file->storeAs('home/originals', $name.'.'.$file->extension(), 'public');

        return $this->fromPath($disk->path($original), $name, $widths);
    }

    /**
     * WebP widths of a local image file (e.g. one downloaded by `woo:import-home-assets`).
     *
     * @param  list<int>  $widths
     * @return array<int, string> real width => public-disk path
     */
    public function fromPath(string $source, string $name, array $widths = self::DESKTOP): array
    {
        $disk = Storage::disk('public');
        $disk->makeDirectory('home');
        $originalWidth = (int) (getimagesize($source)[0] ?? 0);

        $paths = [];
        foreach ($widths as $width) {
            $real = $originalWidth > 0 ? min($width, $originalWidth) : $width;
            if (isset($paths[$real])) {
                continue; // the photo is narrower than this size: the previous file already is the original width
            }
            $path = "home/{$name}-{$real}.webp";
            Image::load($source)->fit(Fit::Max, $real, $real * 3)->format('webp')->quality(85)->save($disk->path($path));
            $paths[$real] = $path;
        }
        ksort($paths, SORT_NUMERIC);

        return $paths;
    }

    /** @param  array<int|string, string>  $paths */
    public function delete(array $paths): void
    {
        Storage::disk('public')->delete(array_values($paths));
    }
}
