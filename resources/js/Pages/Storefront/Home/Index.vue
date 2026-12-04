<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { ref } from 'vue';
import BrandMarquee from '@/Components/Storefront/Home/BrandMarquee.vue';
import CategoryRail from '@/Components/Storefront/Home/CategoryRail.vue';
import HeroSlider, { type HeroSlide } from '@/Components/Storefront/Home/HeroSlider.vue';
import OffersSection from '@/Components/Storefront/Home/OffersSection.vue';
import ProductRailSection from '@/Components/Storefront/Home/ProductRailSection.vue';
import SpotlightSection from '@/Components/Storefront/Home/SpotlightSection.vue';
import UspStrip from '@/Components/Storefront/Home/UspStrip.vue';
import ProductGrid from '@/Components/Storefront/ProductGrid.vue';
import ScrollVelocity from '@/Components/Storefront/ScrollVelocity.vue';
import SectionHeading from '@/Components/Storefront/SectionHeading.vue';
import { revealOnScroll, useGsap } from '@/Composables/useMotion';
import { useTrans } from '@/Composables/useTrans';
import type { CategoryCard, ProductCard, SharedProps } from '@/types';

/** Same sections as the original store, in the same order — editorial "soft pâtisserie" design (documentation/ui-ux-system.md). */
defineProps<{
    slides: HeroSlide[];
    brands: { id: number; name: string; url: string; logo: string | null }[];
    categories: CategoryCard[];
    featured: ProductCard[];
    spotlight: { title: string; text: string | null; url: string; images: string[]; products: ProductCard[] } | null;
    bestSellers: { is_sales_based: boolean; products: ProductCard[] };
    offers: ProductCard[];
}>();

const { t } = useTrans();
// Slide headlines are h2 (they rotate): the page keeps one stable h1 for search engines and screen readers.
const site = usePage<SharedProps>().props.site;
const root = ref<HTMLElement | null>(null);
useGsap(root, ({ root: el }) => revealOnScroll(el));
</script>

<template>
    <div ref="root">
        <h1 class="sr-only">{{ site.name }}<template v-if="site.tagline"> — {{ site.tagline }}</template></h1>
        <HeroSlider :slides="slides" />
        <UspStrip />
        <BrandMarquee :brands="brands" />
        <CategoryRail :categories="categories" />

        <section class="container-store mt-20 lg:mt-24">
            <SectionHeading
                data-reveal
                :title="t('storefront.featured')"
                :link="route('storefront.shop')"
                :link-label="t('storefront.view_all')"
            />
            <ProductGrid :products="featured" reveal wide class="mt-8" />
        </section>

        <ScrollVelocity :items="categories.slice(0, 10).map((c) => c.name)" class="mt-20 lg:mt-24" />

        <SpotlightSection v-if="spotlight" :spotlight="spotlight" />

        <ProductRailSection
            :title="bestSellers.is_sales_based ? t('storefront.best_sellers') : t('storefront.picked_for_you')"
            :products="bestSellers.products"
            :link="route('storefront.shop')"
            :link-label="t('storefront.view_all')"
        />

        <OffersSection :products="offers" />
    </div>
</template>
