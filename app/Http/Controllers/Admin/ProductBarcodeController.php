<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\Pdf\OrderDocuments;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Barcode stickers (PDF) for products: ?ids=1,2,3 (from the products list or the product page), one sticker
 * per active variant, ?copies=N of each (1–50).
 */
class ProductBarcodeController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $this->authorize('viewAny', Product::class);
        $ids = array_slice(array_filter(array_map('intval', explode(',', (string) $request->query('ids')))), 0, 200);
        $copies = max(1, min(50, $request->integer('copies', 1)));

        $variants = ProductVariant::query()
            ->whereIn('product_id', $ids)->whereHas('product')->where('is_active', true)
            ->with(['product.translations', 'terms.translations'])
            ->orderBy('product_id')->orderBy('sort_order')
            ->get();
        abort_if($variants->isEmpty(), 404);

        return response(OrderDocuments::barcodeLabels($variants, $copies)->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="barcodes-'.now()->format('Ymd-His').'.pdf"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
