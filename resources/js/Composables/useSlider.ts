import { computed, onBeforeUnmount, onMounted, ref, watch, type Ref } from 'vue';
import { gsap, prefersReducedMotion } from '@/Composables/useMotion';

/**
 * Behaviour of the homepage slider (WAI-ARIA APG "auto-rotating carousel"):
 *  - autoplay with a progress fill on the active indicator ([data-slider-fill]); it pauses while the mouse is over
 *    the slider, when it is scrolled out of view or the tab is hidden, and stops for good with the pause button or
 *    when keyboard focus enters the slider;
 *  - swipe on touch screens, arrow keys on the controls (mirrored in RTL);
 *  - entrance motion of the new slide ([data-slide] → [data-slide-img] settles from 1.06, [data-slide-in] rises in);
 *  - prefers-reduced-motion: no autoplay and no motion, the slides simply switch.
 */
export function useSlider(root: Ref<HTMLElement | null>, count: number, seconds = 6) {
    const active = ref(0);
    const playing = ref(count > 1);
    const hovering = ref(false);
    const inView = ref(true);
    const tabHidden = ref(false);
    const paused = computed(() => !playing.value || hovering.value || !inView.value || tabHidden.value);

    let reduced = false;
    let progress: gsap.core.Tween | null = null;
    let observer: IntersectionObserver | null = null;
    const all = (selector: string, scope: ParentNode | null = root.value) => Array.from(scope?.querySelectorAll<HTMLElement>(selector) ?? []);
    const isRtl = () => document.documentElement.dir === 'rtl';

    function runProgress(): void {
        progress?.kill();
        progress = null;
        const fills = all('[data-slider-fill]');
        gsap.set(fills, { scaleX: 0 });
        const fill = fills[active.value];
        if (!fill) return;
        if (!playing.value) {
            gsap.set(fill, { scaleX: 1 });
            return;
        }
        progress = gsap.fromTo(fill, { scaleX: 0 }, { scaleX: 1, duration: seconds, ease: 'none', paused: paused.value, onComplete: next });
    }

    function animateIn(index: number): void {
        const slide = all('[data-slide]')[index];
        if (reduced || !slide) return;
        gsap.fromTo(all('[data-slide-img]', slide), { scale: 1.06 }, { scale: 1, duration: 1.8, ease: 'power2.out', overwrite: true });
        gsap.fromTo(all('[data-slide-in]', slide), { autoAlpha: 0, y: 24 }, { autoAlpha: 1, y: 0, duration: 0.8, stagger: 0.08, delay: 0.2, ease: 'power3.out', overwrite: true });
    }

    function go(index: number): void {
        if (count < 2) return;
        active.value = (index + count) % count;
        runProgress();
        animateIn(active.value);
    }
    const next = () => go(active.value + 1);
    const prev = () => go(active.value - 1);
    const toggle = () => (playing.value = !playing.value);

    watch(playing, runProgress);
    watch(paused, (isPaused) => (isPaused ? progress?.pause() : progress?.resume()));

    // Touch swipe: a horizontal move of 40 px or more; the click that may follow it must not open the slide link.
    let startX = 0;
    let startY = 0;
    let tracking = false;
    let swiped = false;
    const handlers = {
        pointerdown(e: PointerEvent) {
            if (e.pointerType === 'mouse') return;
            [startX, startY, tracking, swiped] = [e.clientX, e.clientY, true, false];
        },
        pointerup(e: PointerEvent) {
            if (!tracking) return;
            tracking = false;
            const dx = e.clientX - startX;
            if (Math.abs(dx) < 40 || Math.abs(dx) < Math.abs(e.clientY - startY)) return;
            swiped = true;
            if (isRtl() ? dx > 0 : dx < 0) next();
            else prev();
        },
        pointercancel: () => (tracking = false),
        pointerenter: (e: PointerEvent) => (hovering.value = e.pointerType === 'mouse'),
        pointerleave: () => (hovering.value = false),
        clickCapture(e: MouseEvent) {
            if (!swiped) return;
            swiped = false;
            e.preventDefault();
            e.stopPropagation();
        },
        // APG: keyboard focus entering the carousel stops rotation; it resumes only through the play button.
        focusin(e: FocusEvent) {
            if ((e.target as HTMLElement).matches(':focus-visible')) playing.value = false;
        },
        // Arrow keys only on the controls (which never become inert), so focus is never lost with the old slide.
        keydown(e: KeyboardEvent) {
            if (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') return;
            if (!(e.target as HTMLElement).closest('[data-slider-control]')) return;
            e.preventDefault();
            if ((e.key === 'ArrowRight') !== isRtl()) next();
            else prev();
        },
    };

    const onVisibility = () => (tabHidden.value = document.hidden);

    onMounted(() => {
        reduced = prefersReducedMotion();
        if (reduced) playing.value = false;
        if (root.value && 'IntersectionObserver' in window) {
            observer = new IntersectionObserver(([entry]) => (inView.value = entry.isIntersecting), { threshold: 0.25 });
            observer.observe(root.value);
        }
        document.addEventListener('visibilitychange', onVisibility);
        runProgress();
        animateIn(0);
    });

    onBeforeUnmount(() => {
        progress?.kill();
        gsap.killTweensOf(all('[data-slide-img], [data-slide-in]'));
        observer?.disconnect();
        document.removeEventListener('visibilitychange', onVisibility);
    });

    return { active, playing, go, next, prev, toggle, handlers };
}
