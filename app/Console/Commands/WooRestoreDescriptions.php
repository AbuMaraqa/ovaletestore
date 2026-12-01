<?php

namespace App\Console\Commands;

use App\Migration\Woo\BilingualHtml;
use App\Models\Product;
use App\Support\RichText;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Fills product descriptions that are still empty, without touching anything the team wrote since.
 *
 *  - ar / en: from the WooCommerce post_content (JSON file {"<source_id>": "<html>"}), split per language.
 *  - other locales: from the curated files database/data/translations/{locale}/products*.json.
 *
 * Background: descriptions pasted from chat tools were wrapped in <article>/<div>, which the
 * sanitizer used to drop with their content, so ~430 products were imported without one.
 */
#[Signature('woo:restore-descriptions
    {file : JSON file {"<source_id>": "<WooCommerce post_content>"}}
    {--dry-run : Report what would be filled, write nothing}')]
#[Description('Fill empty product descriptions from the WooCommerce source and the curated translations (never overwrites)')]
class WooRestoreDescriptions extends Command
{
    public function handle(): int
    {
        // Bulk repair: hundreds of rows would bury the human audit trail.
        activity()->disableLogging();

        $file = (string) $this->argument('file');
        if (! File::exists($file)) {
            $this->components->error("File not found: {$file}");

            return self::FAILURE;
        }

        /** @var array<string, string|null> $source */
        $source = json_decode((string) File::get($file), true, flags: JSON_THROW_ON_ERROR);
        $curated = $this->curatedDescriptions();
        $dryRun = (bool) $this->option('dry-run');

        $filled = [];
        $stillEmpty = [];

        Product::query()->whereNotNull('source_id')->with('translations')->orderBy('id')
            ->each(function (Product $product) use ($source, $curated, $dryRun, &$filled, &$stillEmpty): void {
                $sourceId = (string) $product->source_id;
                $split = BilingualHtml::split(RichText::clean(self::autop($source[$sourceId] ?? null)));
                $candidates = ['ar' => $split['ar'], 'en' => $split['en']];
                foreach ($curated as $locale => $entries) {
                    // A curated text (e.g. an English fix) wins over the one split from the source.
                    $candidates[$locale] = $entries[$sourceId] ?? ($candidates[$locale] ?? null);
                }

                $changed = false;
                foreach ($candidates as $locale => $html) {
                    if (! $product->hasTranslation($locale)) {
                        continue;
                    }

                    $translation = $product->translate($locale, false);
                    if (! RichText::isBlank($translation?->getAttribute('description'))) {
                        continue;
                    }

                    $clean = RichText::clean($html);
                    if ($clean === null) {
                        $stillEmpty[$locale][] = $sourceId;

                        continue;
                    }

                    $translation?->setAttribute('description', $clean);
                    $filled[$locale] = ($filled[$locale] ?? 0) + 1;
                    $changed = true;
                }

                if ($changed && ! $dryRun) {
                    DB::transaction(fn () => $product->save());
                }
            });

        $locales = array_unique([...array_keys($filled), ...array_keys($stillEmpty)]);
        sort($locales);
        $this->table(['Locale', 'Filled', 'Still empty'], array_map(
            fn (string $locale) => [$locale, $filled[$locale] ?? 0, count($stillEmpty[$locale] ?? [])],
            $locales,
        ));

        foreach ($stillEmpty as $locale => $ids) {
            $this->line("<comment>{$locale} still empty</comment> (source ids): ".implode(', ', array_slice($ids, 0, 50)).(count($ids) > 50 ? ' …' : ''));
        }

        if ($dryRun) {
            $this->components->info('[dry-run] nothing written.');
        }

        return self::SUCCESS;
    }

    /**
     * Raw post_content without block markup relies on WordPress' wpautop() at render time:
     * blank lines are paragraphs, single newlines are line breaks.
     */
    public static function autop(?string $html): ?string
    {
        if ($html === null || preg_match('#<(p|br|ul|ol|table|h[1-6]|blockquote)[\s/>]#i', $html)) {
            return $html;
        }

        // Bare layout wrappers around the text are paragraph boundaries, nothing more.
        $text = (string) preg_replace('#</?(div|article|section)\b[^>]*>#i', "\n\n", str_replace("\r", '', $html));
        $paragraphs = preg_split('/\n\s*\n/u', trim($text)) ?: [];

        return implode("\n", array_map(
            fn (string $p) => '<p>'.preg_replace('/\s*\n\s*/u', '<br>', trim($p)).'</p>',
            array_filter($paragraphs, fn (string $p) => trim($p) !== ''),
        ));
    }

    /** @return array<string, array<string, string>> locale => source_id => description html */
    private function curatedDescriptions(): array
    {
        $out = [];
        foreach (File::directories(database_path('data/translations')) as $dir) {
            $locale = basename($dir);
            if ($locale === 'ar') {
                continue;
            }

            foreach (File::glob("{$dir}/products*.json") as $path) {
                foreach (json_decode((string) File::get($path), true, flags: JSON_THROW_ON_ERROR) as $id => $fields) {
                    if (is_array($fields) && is_string($fields['description'] ?? null)) {
                        $out[$locale][(string) $id] = $fields['description'];
                    }
                }
            }
        }

        return $out;
    }
}
