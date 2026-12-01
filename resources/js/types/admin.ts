export type Locale = 'ar' | 'en' | 'he';

export interface VariantForm {
    id?: number;
    term_ids: number[];
    sku: string | null;
    /** empty = keep the current one / generate one for a new variant */
    barcode: string | null;
    regular_price: string | number | null;
    sale_price: string | number | null;
    sale_starts_at: string | null;
    sale_ends_at: string | null;
    manage_stock: boolean;
    stock_quantity: number | null;
    stock_status: 'in_stock' | 'out_of_stock' | 'on_backorder';
    weight_grams: number | null;
    length_mm: number | null;
    width_mm: number | null;
    height_mm: number | null;
    is_active: boolean;
    is_default: boolean;
    /** price_tier_id => trader price (major units); missing/empty = the tier's automatic % */
    tier_prices?: Record<string, string | number | null>;
}

export interface PriceTierOption {
    id: number;
    name: string;
    discount_percent: number;
    is_active: boolean;
}

export interface ProductAttributeForm {
    attribute_id: number;
    term_ids: number[];
    used_for_variations: boolean;
    is_visible: boolean;
}

export interface ProductTranslationForm {
    name: string;
    slug: string;
    short_description: string;
    description: string;
    meta_title: string;
    meta_description: string;
}

export interface ProductForm {
    id?: number;
    type: 'simple' | 'variable';
    status: 'draft' | 'published' | 'archived';
    brand_id: number | null;
    is_featured: boolean;
    published_at: string | null;
    translations: Record<Locale, ProductTranslationForm>;
    category_ids: number[];
    primary_category_id: number | null;
    attributes: ProductAttributeForm[];
    variants: VariantForm[];
    media?: { id: number; url: string; name: string; size: string }[];
    view_url?: string | null;
    /** New gallery images: staged upload ids, attached on save (App\Support\StagedUploads). */
    uploads?: string[];
    /** laravel-seo overrides saved with the product. */
    seo?: ProductSeoForm;
    add_another?: boolean;
}

export interface ProductSeoForm {
    robots: string | null;
    canonical_url: string;
    image_upload: string | null;
    remove_image: boolean;
}

export interface AttributeOption {
    id: number;
    name: string;
    terms: { id: number; name: string }[];
}

export function emptyVariant(termIds: number[] = []): VariantForm {
    return {
        term_ids: termIds,
        sku: null,
        barcode: null,
        regular_price: null,
        sale_price: null,
        sale_starts_at: null,
        sale_ends_at: null,
        manage_stock: false,
        stock_quantity: null,
        stock_status: 'in_stock',
        weight_grams: null,
        length_mm: null,
        width_mm: null,
        height_mm: null,
        is_active: true,
        is_default: false,
        tier_prices: {}, // present from the start: filling it later would mark an untouched form as changed
    };
}
