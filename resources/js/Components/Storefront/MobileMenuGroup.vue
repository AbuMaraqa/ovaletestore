<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useId } from 'vue';
import ResponsiveImage from '@/Components/Common/ResponsiveImage.vue';
import Icon from '@/Components/Storefront/Icon.vue';
import type { Image } from '@/types';

/** One expandable row of the phone menu: tapping the label reveals its links underneath (accordion). */
export interface MenuGroupItem {
    label: string;
    href: string;
    active?: boolean;
    /** Closing "view all" style link of the group. */
    strong?: boolean;
    /** Thumbnail (categories). `null` shows a neutral placeholder so names stay aligned; omit for text-only rows. */
    image?: Image | null;
}

defineProps<{ label: string; items: MenuGroupItem[]; active?: boolean }>();
const open = defineModel<boolean>('open', { default: false });
const panelId = useId();
</script>

<template>
    <div>
        <button
            type="button"
            :class="['flex w-full items-center justify-between py-4 text-start text-lg font-bold transition', active ? 'text-brand-700' : 'text-cocoa hover:text-brand-700']"
            :aria-expanded="open"
            :aria-controls="panelId"
            @click="open = !open"
        >
            {{ label }}
            <Icon name="chevron" :class="['size-4 text-stone-400 transition-transform duration-200 motion-reduce:transition-none', open ? '-rotate-90' : 'rotate-90']" />
        </button>
        <!-- 0fr → 1fr grid rows: animates to the content's real height without measuring it. -->
        <div
            :id="panelId"
            :class="['grid transition-[grid-template-rows] duration-200 ease-out motion-reduce:transition-none', open ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]']"
            :inert="!open"
        >
            <ul class="min-h-0 overflow-hidden">
                <li v-for="item in items" :key="item.href" :class="item.strong ? 'pb-3 pt-1' : ''">
                    <Link
                        :href="item.href"
                        :class="[
                            'flex items-center justify-between gap-3 rounded-xl px-3 transition',
                            item.strong
                                ? 'h-11 bg-sand text-sm font-bold text-cocoa hover:bg-sand-deep'
                                : [item.image !== undefined ? 'py-1.5' : 'py-2.5', 'text-[15px]', item.active ? 'font-bold text-brand-700' : 'font-medium text-stone-700 hover:bg-sand hover:text-cocoa'],
                        ]"
                        :aria-current="item.active ? 'page' : undefined"
                    >
                        <span class="flex min-w-0 items-center gap-3">
                            <span v-if="item.image !== undefined" class="block size-10 shrink-0 overflow-hidden rounded-lg bg-white ring-1 ring-hairline">
                                <ResponsiveImage :image="item.image" alt="" sizes="40px" img-class="size-full object-cover" />
                            </span>
                            <span class="min-w-0 truncate">{{ item.label }}</span>
                        </span>
                        <Icon v-if="item.strong" name="arrow" class="size-4 shrink-0 rtl:-scale-x-100" />
                    </Link>
                </li>
            </ul>
        </div>
    </div>
</template>
