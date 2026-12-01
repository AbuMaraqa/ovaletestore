<script setup lang="ts">
import JsBarcode from 'jsbarcode';
import { computed } from 'vue';

/**
 * The barcode drawn as an SVG, the way it prints on the sticker (App\Support\Barcode::symbology): EAN/UPC for
 * valid GS1 numbers, Code 128 for anything else. JsBarcode only encodes (object mode); Vue draws the bars, so
 * nothing writes style attributes (strict CSP).
 */
const props = defineProps<{ code: string }>();

function isGtin(code: string): boolean {
    if (!/^\d+$/.test(code) || ![8, 12, 13, 14].includes(code.length)) return false;
    const digits = code.slice(0, -1).split('').reverse();
    const sum = digits.reduce((total, d, i) => total + Number(d) * (i % 2 === 0 ? 3 : 1), 0);
    return (10 - (sum % 10)) % 10 === Number(code.slice(-1));
}

const format = computed(() => {
    const code = props.code;
    if (isGtin(code)) return ({ 13: 'EAN13', 12: 'UPC', 8: 'EAN8' } as Record<number, string>)[code.length] ?? 'CODE128';
    return 'CODE128';
});

/** Bar runs [x, width] in modules; null when the value cannot be encoded. */
const bars = computed<{ runs: [number, number][]; modules: number } | null>(() => {
    const value = props.code.trim();
    if (!value) return null;
    const target: { encodings?: { data: string }[] } = {};
    let valid = true;
    JsBarcode(target, value, { format: format.value, flat: true, valid: (ok: boolean) => (valid = ok) } as JsBarcode.Options);
    const data = (target.encodings ?? []).map((e) => e.data).join('');
    if (!valid || !data) return null;

    const runs: [number, number][] = [];
    for (let i = 0; i < data.length; i++) {
        if (data[i] !== '1') continue;
        const start = i;
        while (data[i + 1] === '1') i++;
        runs.push([start, i - start + 1]);
    }
    return { runs, modules: data.length };
});
</script>

<template>
    <figure v-if="bars" class="flex flex-col items-center gap-1 rounded-lg border border-border bg-white px-4 py-3">
        <svg :viewBox="`0 0 ${bars.modules} 40`" preserveAspectRatio="none" class="h-14 w-full max-w-64" role="img" :aria-label="code">
            <rect v-for="[x, w] in bars.runs" :key="x" :x="x" y="0" :width="w" height="40" fill="#000" />
        </svg>
        <figcaption class="font-mono text-xs tracking-wider text-gray-900" dir="ltr">{{ code }}</figcaption>
    </figure>
</template>
