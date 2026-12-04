<script setup lang="ts">
import { computed } from 'vue';
import ImageInput from '@/Components/Forms/ImageInput.vue';
import KtButton from '@/Components/UI/KtButton.vue';
import { useTrans } from '@/Composables/useTrans';

export type SlideForm = {
    key: string | null;
    /** Client-only id of an unsaved slide: keeps its picked photo preview with it when rows move. */
    uid?: string;
    image: File | null;
    mobile_image: File | null;
    remove_mobile: boolean;
    title: Record<string, string>;
    subtitle: Record<string, string>;
    cta_label: Record<string, string>;
    url: string;
};
type SavedSlide = { key: string; image: string | null; image_width: number; mobile_image: string | null };

/**
 * Settings → Homepage: the slider. Ordered slides, each with a desktop photo, an optional phone photo, optional
 * texts per language, and a link. Saved photos are previewed by slide key; a narrow photo gets a plain warning
 * (that was the cause of the blurry hero: a 1672 px photo stretched over a large screen).
 */
const form = defineModel<Record<string, any>>({ required: true });
const props = defineProps<{ values: Record<string, any>; locales: string[] }>();
const { t } = useTrans();

const names: Record<string, string> = { ar: 'العربية', en: 'English', he: 'עברית' };
const dirFor = (l: string) => (l === 'en' ? 'ltr' : 'rtl');
const saved = computed(() => new Map<string, SavedSlide>((props.values.slides ?? []).map((s: SavedSlide) => [s.key, s])));
const savedOf = (slide: SlideForm) => (slide.key ? saved.value.get(slide.key) : undefined);
const errors = computed(() => form.value.errors as Record<string, string> | undefined);
const slides = computed<SlideForm[]>(() => form.value.slides);

const blank = () => Object.fromEntries(props.locales.map((l) => [l, '']));
const uid = () => (globalThis.crypto?.randomUUID?.() ?? `${Date.now()}-${Math.random()}`);
const add = () => slides.value.push({ key: null, uid: uid(), image: null, mobile_image: null, remove_mobile: false, title: blank(), subtitle: blank(), cta_label: blank(), url: '' });
const remove = (index: number) => slides.value.splice(index, 1);
const move = (index: number, by: number) => slides.value.splice(index + by, 0, ...slides.value.splice(index, 1));
const lowResolution = (slide: SlideForm) => !slide.image && (savedOf(slide)?.image_width ?? 0) > 0 && (savedOf(slide)?.image_width ?? 0) < 2000;
</script>

<template>
    <fieldset class="grid gap-4">
        <legend class="mb-1 text-sm font-semibold">{{ t('admin.slides') }}</legend>
        <p class="text-xs text-muted-foreground">{{ t('admin.slides_help') }}</p>
        <p v-if="errors?.slides" class="text-xs text-destructive">{{ errors.slides }}</p>

        <div v-for="(slide, index) in slides" :key="slide.key ?? slide.uid" class="grid gap-5 rounded-lg border border-border p-4">
            <div class="flex items-center justify-between gap-2">
                <p class="text-sm font-semibold">{{ t('admin.slide') }} {{ index + 1 }}<span v-if="slide.title.ar" class="font-normal text-muted-foreground"> — {{ slide.title.ar }}</span></p>
                <div class="flex gap-1">
                    <KtButton variant="ghost" size="sm" icon="arrow-up" icon-only :disabled="index === 0" :aria-label="t('admin.move_up')" @click="move(index, -1)" />
                    <KtButton variant="ghost" size="sm" icon="arrow-down" icon-only :disabled="index === slides.length - 1" :aria-label="t('admin.move_down')" @click="move(index, 1)" />
                    <KtButton variant="ghost" size="sm" icon="trash" icon-only :disabled="slides.length === 1" :aria-label="t('common.delete')" @click="remove(index)" />
                </div>
            </div>

            <div class="grid gap-5 lg:grid-cols-[3fr_2fr]">
                <div>
                    <label :for="`slide-image-${index}`" class="mb-1 block text-sm font-medium">{{ t('admin.slide_image') }}<span v-if="!slide.key" class="text-destructive"> *</span></label>
                    <ImageInput :id="`slide-image-${index}`" v-model="slide.image" :current="savedOf(slide)?.image ?? null" accept="image/jpeg,image/png,image/webp" shape="banner" />
                    <p class="mt-1.5 text-xs text-muted-foreground">{{ t('admin.slide_image_help') }}</p>
                    <p v-if="lowResolution(slide)" class="mt-1.5 text-xs font-medium text-warning">{{ t('admin.slide_low_resolution', { width: savedOf(slide)?.image_width ?? 0 }) }}</p>
                    <p v-if="errors?.[`slides.${index}.image`]" class="mt-1 text-xs text-destructive">{{ errors[`slides.${index}.image`] }}</p>
                </div>
                <div>
                    <label :for="`slide-mobile-${index}`" class="mb-1 block text-sm font-medium">{{ t('admin.slide_mobile_image') }}</label>
                    <ImageInput
                        :id="`slide-mobile-${index}`"
                        v-model="slide.mobile_image"
                        :current="slide.remove_mobile ? null : (savedOf(slide)?.mobile_image ?? null)"
                        accept="image/jpeg,image/png,image/webp"
                    />
                    <p class="mt-1.5 text-xs text-muted-foreground">{{ t('admin.slide_mobile_image_help') }}</p>
                    <label v-if="savedOf(slide)?.mobile_image && !slide.mobile_image" class="mt-2 flex items-center gap-2 text-xs">
                        <input v-model="slide.remove_mobile" type="checkbox" class="kt-checkbox kt-checkbox-sm" />{{ t('admin.remove_mobile_image') }}
                    </label>
                    <p v-if="errors?.[`slides.${index}.mobile_image`]" class="mt-1 text-xs text-destructive">{{ errors[`slides.${index}.mobile_image`] }}</p>
                </div>
            </div>

            <div class="grid gap-4 border-t border-border pt-4">
                <p class="text-xs text-muted-foreground">{{ t('admin.slide_texts_help') }}</p>
                <div class="grid gap-4 md:grid-cols-3">
                    <div v-for="l in locales" :key="l" class="grid content-start gap-3">
                        <div>
                            <label :for="`slide-${index}-title-${l}`" class="mb-1 block text-xs font-medium">{{ t('admin.hero_title') }} ({{ names[l] ?? l }})</label>
                            <input :id="`slide-${index}-title-${l}`" v-model="slide.title[l]" class="kt-input" maxlength="120" :dir="dirFor(l)" />
                            <p v-if="errors?.[`slides.${index}.title.${l}`]" class="mt-1 text-xs text-destructive">{{ errors[`slides.${index}.title.${l}`] }}</p>
                        </div>
                        <div>
                            <label :for="`slide-${index}-sub-${l}`" class="mb-1 block text-xs font-medium">{{ t('admin.hero_subtitle') }} ({{ names[l] ?? l }})</label>
                            <textarea :id="`slide-${index}-sub-${l}`" v-model="slide.subtitle[l]" class="kt-textarea" rows="2" maxlength="300" :dir="dirFor(l)" />
                        </div>
                        <div>
                            <label :for="`slide-${index}-cta-${l}`" class="mb-1 block text-xs font-medium">{{ t('admin.slide_cta_label') }} ({{ names[l] ?? l }})</label>
                            <input :id="`slide-${index}-cta-${l}`" v-model="slide.cta_label[l]" class="kt-input" maxlength="40" :dir="dirFor(l)" :placeholder="l === 'ar' ? t('admin.slide_cta_placeholder') : ''" />
                        </div>
                    </div>
                </div>
                <div>
                    <label :for="`slide-${index}-url`" class="mb-1 block text-xs font-medium">{{ t('admin.slide_url') }}</label>
                    <input :id="`slide-${index}-url`" v-model="slide.url" class="kt-input" dir="ltr" maxlength="300" placeholder="https://ovaletestore.com/ar/..." />
                    <p class="mt-1 text-xs text-muted-foreground">{{ t('admin.slide_url_help') }}</p>
                    <p v-if="errors?.[`slides.${index}.url`]" class="mt-1 text-xs text-destructive">{{ errors[`slides.${index}.url`] }}</p>
                </div>
            </div>
        </div>

        <div><KtButton variant="outline" size="sm" icon="plus" :disabled="slides.length >= 8" @click="add">{{ t('admin.add_slide') }}</KtButton></div>
    </fieldset>
</template>
