<?php

namespace App\Support;

use App\Models\ProductVariant;

/**
 * Product barcodes (product_variants.barcode). Every variant has one:
 *  - the maker's barcode (EAN/UPC) when the owner enters it, or when the old SKU already was one;
 *  - otherwise a store barcode: EAN-13 in the GS1 in-store range "200…" (never clashes with a real product's code)
 *    built from the variant id, so it is stable and unique.
 */
final class Barcode
{
    /** Allowed characters for a typed barcode (what scanners and Code 128 can carry). */
    public const PATTERN = '/^[0-9A-Za-z\-.]{3,32}$/';

    /** The store prefix of generated codes (GS1 restricted circulation 200–299). */
    public const STORE_PREFIX = '200';

    /**
     * The old SKU as a barcode, when it is one: 8–14 digits. Woo made duplicated SKUs unique by adding
     * trailing "\" or "/" — those are stripped. Codes such as "OT0310" are not barcodes.
     */
    public static function fromSku(?string $sku): ?string
    {
        $code = preg_replace('/[^0-9A-Za-z]+$/', '', trim((string) $sku));

        return preg_match('/^\d{8,14}$/', (string) $code) ? $code : null;
    }

    /** A store EAN-13 for a variant id: "200" + 9-digit id + check digit (another prefix 201… if ever taken). */
    public static function generate(int $variantId, int $attempt = 0): string
    {
        $body = (string) ((int) self::STORE_PREFIX + $attempt).str_pad((string) ($variantId % 1_000_000_000), 9, '0', STR_PAD_LEFT);

        return $body.self::checkDigit($body);
    }

    /** The variant's code: its old SKU when that is a free barcode, else a generated store code. */
    public static function for(ProductVariant $variant): string
    {
        $taken = fn (string $code) => ProductVariant::query()->where('barcode', $code)->whereKeyNot($variant->id)->exists();

        $fromSku = self::fromSku($variant->sku);
        if ($fromSku !== null && ! $taken($fromSku)) {
            return $fromSku;
        }

        for ($attempt = 0; ; $attempt++) {
            $code = self::generate($variant->id, $attempt);
            if (! $taken($code)) {
                return $code;
            }
        }
    }

    /** GS1 check digit (EAN-8/UPC-A/EAN-13/GTIN-14) for the digits before it. */
    public static function checkDigit(string $digits): int
    {
        $sum = 0;
        foreach (array_reverse(str_split($digits)) as $i => $digit) {
            $sum += (int) $digit * ($i % 2 === 0 ? 3 : 1);
        }

        return (10 - $sum % 10) % 10;
    }

    /** A real GS1 number (8, 12, 13 or 14 digits with a correct check digit). */
    public static function isGtin(string $code): bool
    {
        return in_array(strlen($code), [8, 12, 13, 14], true)
            && ctype_digit($code)
            && self::checkDigit(substr($code, 0, -1)) === (int) substr($code, -1);
    }

    /**
     * The symbology to print with mPDF: EAN/UPC for valid GS1 numbers (what shop scanners expect),
     * Code 128 for anything else — it still scans back to exactly the same characters.
     */
    public static function symbology(string $code): string
    {
        if (self::isGtin($code)) {
            return match (strlen($code)) {
                13 => 'EAN13',
                12 => 'UPCA',
                8 => 'EAN8',
                default => 'C128C',
            };
        }

        return ctype_digit($code) && strlen($code) % 2 === 0 ? 'C128C' : 'C128B';
    }
}
