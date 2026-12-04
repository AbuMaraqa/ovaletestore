<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import Icon from '@/Components/Storefront/Icon.vue';
import { useSlider } from '@/Composables/useSlider';
import { useTrans } from '@/Composables/useTrans';

export type HeroSlide = {
    key: string;
    title: string | null;
    subtitle: string | null;
    cta_label: string;
    url: string;
    image: { src: string; srcset: string } | null;
    mobile_image: { src: string; srcset: string } | null;
};

/**
 * Homepage slider: full-width photographs inside the page frame, one radius, the words on a dark scrim at the
 * start side, thin progress indicators with a slide counter, and round controls. Slides cross-fade (CSS); the
 * photo settles and the words rise in (GSAP, see useSlider). A slide without a headline is a clickable banner.
 *
 * Image sizes: the frame is 4:5 on phones, 16:9 on tablets and 16:7 on desktop. Without a phone photo, a
 * landscape photo covering the 4:5 frame is drawn about 2.3× the frame width, so `sizes` asks for that much.
 */
const props = defineProps<{ slides: HeroSlide[] }>();
const { t } = useTrans();
const root = ref<HTMLElement | null>(null);
const { active, playing, go, next, prev, toggle, handlers } = useSlider(root, props.slides.length);

const desktopSizes = (slide: HeroSlide) =>
    `${slide.mobile_image ? '' : '(max-width: 639px) 230vw, '}(min-width: 1440px) 1376px, (min-width: 1024px) calc(100vw - 4rem), calc(100vw - 3rem)`;
const isInternal = (url: string) => url.startsWith('/') || url.startsWith(window.location.origin);
const pad = (n: number) => String(n).padStart(2, '0');
</script>

<template>
    <section
        v-if="slides.length"
        ref="root"
        class="container-store pt-3 sm:pt-5"
        aria-roledescription="carousel"
        :aria-label="t('storefront.slider_label')"
        @keydown="handlers.keydown"
        @focusin="handlers.focusin"
    >
        <div
            class="relative aspect-[4/5] touch-pan-y overflow-hidden rounded-2xl bg-cocoa select-none sm:aspect-[16/9] lg:aspect-[16/7] lg:rounded-3xl"
            @pointerdown="handlers.pointerdown"
            @pointerup="handlers.pointerup"
            @pointercancel="handlers.pointercancel"
            @pointerenter="handlers.pointerenter"
            @pointerleave="handlers.pointerleave"
            @click.capture="handlers.clickCapture"
        >
            <!-- Controls come first in the DOM (APG: the rotation control is the first tab stop); flex `order` places them visually. -->
            <div
                v-if="slides.length > 1"
                class="pointer-events-none absolute inset-x-0 bottom-0 z-20 flex items-center gap-2 bg-linear-to-t from-black/50 to-transparent px-4 pt-12 pb-3 sm:gap-4 sm:px-10 sm:pb-6 lg:px-16 lg:pb-8 xl:px-20"
            >
                <div class="pointer-events-auto order-3 ms-auto flex items-center gap-2">
                    <button
                        type="button"
                        data-slider-control
                        class="flex size-11 items-center justify-center rounded-full text-white ring-1 ring-white/50 transition hover:bg-white/15"
                        :aria-label="playing ? t('storefront.slider_pause') : t('storefront.slider_play')"
                        @click="toggle"
                    >
                        <Icon :name="playing ? 'pause' : 'play'" class="size-4" />
                    </button>
                    <button
                        type="button"
                        data-slider-control
                        class="flex size-11 items-center justify-center rounded-full text-white ring-1 ring-white/50 transition hover:bg-white/15 max-sm:hidden"
                        :aria-label="t('storefront.slider_prev')"
                        @click="prev"
                    >
                        <Icon name="chevron" class="size-5 -scale-x-100 rtl:scale-x-100" />
                    </button>
                    <button
                        type="button"
                        data-slider-control
                        class="flex size-11 items-center justify-center rounded-full text-white ring-1 ring-white/50 transition hover:bg-white/15 max-sm:hidden"
                        :aria-label="t('storefront.slider_next')"
                        @click="next"
                    >
                        <Icon name="chevron" class="size-5 rtl:-scale-x-100" />
                    </button>
                </div>
                <div class="pointer-events-auto order-1 flex items-center">
                    <button
                        v-for="(slide, i) in slides"
                        :key="slide.key"
                        type="button"
                        data-slider-control
                        class="group flex h-11 min-w-11 items-center px-1 sm:w-14"
                        :aria-label="t('storefront.slider_go_to', { number: i + 1 })"
                        :aria-current="i === active ? 'true' : undefined"
                        @click="go(i)"
                    >
                        <span :class="['block h-0.5 w-full overflow-hidden rounded-full transition-colors group-hover:bg-white/70', i === active ? 'bg-white/60' : 'bg-white/35']">
                            <span data-slider-fill class="block h-full w-full origin-left bg-white [transform:scaleX(0)] rtl:origin-right" />
                        </span>
                    </button>
                </div>
                <p class="order-2 text-sm text-white/85 tabular-nums" aria-hidden="true" dir="ltr">{{ pad(active + 1) }} / {{ pad(slides.length) }}</p>
            </div>

            <div class="absolute inset-0" :aria-live="playing ? 'off' : 'polite'">
                <div
                    v-for="(slide, i) in slides"
                    :key="slide.key"
                    data-slide
                    role="group"
                    aria-roledescription="slide"
                    :aria-label="t('storefront.slide_position', { current: i + 1, total: slides.length })"
                    :aria-hidden="i !== active"
                    :inert="i !== active"
                    :class="['absolute inset-0 transition-[opacity,visibility] duration-700 ease-out', i === active ? 'visible z-10 opacity-100' : 'invisible z-0 opacity-0']"
                >
                    <picture v-if="slide.image">
                        <source v-if="slide.mobile_image" media="(max-width: 639px)" :srcset="slide.mobile_image.srcset" sizes="calc(100vw - 2rem)" />
                        <img
                            data-slide-img
                            :src="slide.image.src"
                            :srcset="slide.image.srcset"
                            :sizes="desktopSizes(slide)"
                            alt=""
                            :fetchpriority="i === 0 ? 'high' : 'low'"
                            :loading="i === 0 ? 'eager' : 'lazy'"
                            decoding="async"
                            draggable="false"
                            class="absolute inset-0 size-full object-cover"
                        />
                    </picture>

                    <!-- Banner slide: the whole photo is the link (two-tone focus ring: visible on light and dark banners). -->
                    <component
                        :is="isInternal(slide.url) ? Link : 'a'"
                        v-if="!slide.title"
                        :href="slide.url"
                        class="absolute inset-0 z-10 rounded-[inherit] focus-visible:outline-offset-[-6px] focus-visible:outline-white focus-visible:ring-4 focus-visible:ring-cocoa focus-visible:ring-inset"
                        :aria-label="slide.cta_label"
                    />

                    <template v-else>
                        <div
                            class="absolute inset-0 bg-linear-to-t from-black/85 via-black/55 via-55% to-black/10 lg:bg-linear-to-r lg:from-black/65 lg:via-black/25 lg:via-50% lg:to-transparent lg:rtl:bg-linear-to-l"
                            aria-hidden="true"
                        />
                        <div class="absolute inset-x-0 bottom-0 z-10 p-6 pb-16 sm:p-10 sm:pb-24 lg:inset-y-0 lg:flex lg:max-w-[46rem] lg:flex-col lg:justify-center lg:p-16 lg:pb-24 xl:p-20">
                            <h2
                                data-slide-in
                                class="text-[1.75rem] leading-[1.3] font-extrabold text-balance text-white [text-shadow:0_1px_12px_rgb(0_0_0/0.35)] sm:text-5xl lg:text-[3.5rem] [:lang(en)_&]:leading-[1.1]"
                            >
                                {{ slide.title }}
                            </h2>
                            <p
                                v-if="slide.subtitle"
                                data-slide-in
                                class="mt-3 max-w-xl text-base leading-relaxed text-white/90 [text-shadow:0_1px_12px_rgb(0_0_0/0.35)] max-sm:line-clamp-2 sm:mt-4 sm:text-lg"
                            >
                                {{ slide.subtitle }}
                            </p>
                            <div data-slide-in class="mt-5 sm:mt-8">
                                <component :is="isInternal(slide.url) ? Link : 'a'" :href="slide.url" class="btn h-12 bg-white px-7 text-base text-cocoa hover:bg-sand sm:h-13">
                                    {{ slide.cta_label }}
                                    <Icon name="arrow" class="size-5 rtl:-scale-x-100" />
                                </component>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </section>
</template>
