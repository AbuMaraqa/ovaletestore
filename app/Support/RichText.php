<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Whitelist sanitizer for admin/imported rich text that is rendered with v-html on the storefront.
 * Scripts, event handlers, iframes, styles and javascript: URLs are removed.
 */
final class RichText
{
    private static ?HtmlSanitizer $sanitizer = null;

    public static function clean(?string $html): ?string
    {
        if ($html === null || trim($html) === '') {
            return null;
        }

        $clean = trim(self::sanitizer()->sanitize($html));

        return self::isBlank($clean) ? null : $clean;
    }

    /** True when the HTML has no visible text (e.g. "<p>&nbsp;</p>"). */
    public static function isBlank(?string $html): bool
    {
        if ($html === null) {
            return true;
        }

        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return preg_replace('/[\s\x{00A0}\x{200B}-\x{200F}\x{FEFF}]+/u', '', $text) === '';
    }

    private static function sanitizer(): HtmlSanitizer
    {
        if (self::$sanitizer !== null) {
            return self::$sanitizer;
        }

        $config = new HtmlSanitizerConfig;

        // Layout wrappers (text pasted from editors/chat tools arrives inside <article>/<div>/<section>):
        // drop the tag, keep its content. Unknown elements are otherwise removed with everything inside.
        foreach (['div', 'article', 'section', 'main', 'header', 'footer', 'aside', 'figure', 'figcaption', 'h1', 'h5', 'h6', 'font', 'center', 'small', 'mark'] as $wrapper) {
            $config = $config->blockElement($wrapper);
        }

        return self::$sanitizer = new HtmlSanitizer(
            $config
                ->allowElement('p')->allowElement('br')->allowElement('strong')->allowElement('b')
                ->allowElement('em')->allowElement('i')->allowElement('u')->allowElement('ul')
                ->allowElement('ol')->allowElement('li')->allowElement('h2')->allowElement('h3')
                ->allowElement('h4')->allowElement('blockquote')->allowElement('span')
                ->allowElement('table')->allowElement('thead')->allowElement('tbody')
                ->allowElement('tr')->allowElement('th')->allowElement('td')
                ->allowElement('a', ['href', 'title'])
                ->allowLinkSchemes(['https', 'http', 'mailto', 'tel'])
                ->forceAttribute('a', 'rel', 'noopener nofollow')
                ->withMaxInputLength(200_000),
        );
    }
}
