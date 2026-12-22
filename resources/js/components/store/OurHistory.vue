<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { ChevronDown, Shirt } from "@lucide/vue";
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from "vue";
import { Button } from "@/components/ui/button";
import { index as productsIndex } from "@/routes/products";
import type { HomeHistory } from "@/types/store";

// Everything shown here is edited by the admin on the Settings page.
const props = defineProps<{ history: HomeHistory }>();

const STICKY_TOP = 96; // px. The pinned card sits 6rem from the top of the screen (under the 4rem header)
const STEP_VH = 0.4; // how much scrolling each milestone needs, as a share of the screen height. Bigger = slower.

const total = computed(() => props.history.milestones.length);

// MODES
// "enhanced" turns true once the page is running in the browser. Before that (and if JavaScript never runs) every
// milestone is simply visible, so nothing is ever hidden for good.
const enhanced = ref(false);
const reduced = ref(false); // the device asked for less motion
const pinned = ref(false); // true = the card sticks while the milestones appear (large screens only)
const pinnedCount = ref(1); // pinned mode: how many milestones are showing right now
const shown = ref<number[]>([]); // other screens: the milestones that have scrolled into view so far

const track = ref<HTMLElement | null>(null); // the tall area that gives the card room to scroll through
const card = ref<HTMLElement | null>(null);
const items = ref<HTMLElement[]>([]); // the <li> of every milestone

// Called once per <li> by the template, to remember each element at its position.
function setItem(el: unknown, index: number) {
    if (el instanceof HTMLElement) items.value[index] = el;
}

// WHAT EACH MILESTONE LOOKS LIKE
const isRevealed = (index: number) =>
    !enhanced.value ||
    reduced.value ||
    (pinned.value ? index < pinnedCount.value : shown.value.includes(index));

// Pinned mode: the newest milestone is the "active" one, and only the active one shows its text.
const isActive = (index: number) =>
    pinned.value && index === pinnedCount.value - 1;

const isExpanded = (index: number) => !pinned.value || isActive(index);

const itemClass = (index: number) => {
    if (!isRevealed(index)) return "translate-y-6 opacity-0";

    return pinned.value && !isActive(index) ? "opacity-60" : "opacity-100";
};

// The height of the tall area in pinned mode: one screen, plus a bit of scrolling for every milestone.
const trackStyle = computed(() =>
    pinned.value
        ? { height: `calc(100vh + ${total.value * STEP_VH * 100}vh)` }
        : undefined,
);

// PINNED MODE: scroll position -> how many milestones to show
let ticking = false;

function onScroll() {
    if (ticking) return; // at most once per screen frame, so scrolling stays smooth
    ticking = true;

    requestAnimationFrame(() => {
        ticking = false;
        update();
    });
}

function update() {
    const el = track.value;

    if (!el || !pinned.value) return;

    // How far the tall area can be scrolled while the card stays pinned.
    const distance = el.offsetHeight - (window.innerHeight - STICKY_TOP);
    // 0 when the card has just stuck to the screen, 1 when it is about to let go.
    const progress = Math.min(
        1,
        Math.max(0, (STICKY_TOP - el.getBoundingClientRect().top) / distance),
    );

    // The first milestone shows at once. Each further share of the scrolling shows the next one,
    // and the last share is a pause on the finished timeline.
    pinnedCount.value = Math.min(
        total.value,
        Math.floor(progress * total.value) + 1,
    );
}

// OTHER SCREENS: reveal each milestone when it scrolls into view
let observer: IntersectionObserver | null = null;

function observeItems() {
    observer?.disconnect();
    observer = null;

    if (pinned.value || reduced.value || total.value === 0) return;

    observer = new IntersectionObserver(
        (entries) => {
            for (const entry of entries) {
                if (!entry.isIntersecting) continue;

                const index = Number(
                    (entry.target as HTMLElement).dataset.index,
                );

                if (!shown.value.includes(index)) {
                    shown.value = [...shown.value, index];
                }

                observer?.unobserve(entry.target); // once shown, it stays shown
            }
        },
        // "visible" means 35% of it is on screen and it is above the bottom edge a little.
        { threshold: 0.35, rootMargin: "0px 0px -8% 0px" },
    );

    items.value.forEach((el) => el && observer?.observe(el));
}

// CHOOSING THE MODE (on load, and again whenever the window is resized)
let forceFlow = false; // true when the card turned out too tall to pin, until the window is resized

function measure(resetForce = false) {
    if (resetForce) forceFlow = false;

    reduced.value = window.matchMedia(
        "(prefers-reduced-motion: reduce)",
    ).matches;

    const wide = window.matchMedia("(min-width: 1024px)").matches;

    pinned.value =
        total.value > 0 &&
        wide &&
        !reduced.value &&
        window.innerHeight >= 600 &&
        !forceFlow;

    // Wait for the page to redraw in the new mode, then double-check it.
    nextTick(() => {
        // A pinned card must fit on the screen, or its top or bottom would be cut off. If it doesn't
        // (a very long description, say), give up pinning and use the plain reveal instead.
        if (
            pinned.value &&
            card.value &&
            card.value.offsetHeight > window.innerHeight - STICKY_TOP - 8
        ) {
            forceFlow = true;
            pinned.value = false;
        }

        nextTick(() => {
            if (pinned.value) update();

            observeItems();
        });
    });
}

let resizeTimer: ReturnType<typeof setTimeout> | undefined;

function onResize() {
    clearTimeout(resizeTimer);
    resizeTimer = setTimeout(() => measure(true), 150); // wait until the resizing stops
}

onMounted(() => {
    enhanced.value = true;
    measure(true);

    window.addEventListener("scroll", onScroll, { passive: true });
    window.addEventListener("resize", onResize);
});

onBeforeUnmount(() => {
    window.removeEventListener("scroll", onScroll);
    window.removeEventListener("resize", onResize);
    clearTimeout(resizeTimer);
    observer?.disconnect();
});
</script>

<template>
    <section id="our-history" class="scroll-mt-24">
        <!-- THE TALL AREA. In pinned mode its height is what gives the card room to "stay" while the page scrolls. -->
        <div ref="track" :style="trackStyle">
            <!-- THE STICKY HOLDER: stuck below the header, exactly one screen tall, and the card sits in its middle. -->
            <div
                :class="
                    pinned
                        ? 'sticky top-24 flex h-[calc(100vh-6rem)] items-center'
                        : ''
                "
            >
                <!-- Two columns only when there is a timeline to show; without milestones the story takes the full width -->
                <div
                    ref="card"
                    class="grid w-full items-center gap-10 rounded-2xl border border-border bg-card p-6 sm:p-10 lg:gap-14"
                    :class="history.milestones.length ? 'lg:grid-cols-2' : ''"
                >
                    <!-- LEFT: the story -->
                    <div>
                        <p
                            class="text-sm font-medium uppercase tracking-widest text-primary"
                        >
                            Our history
                        </p>
                        <h2
                            class="mt-2 text-2xl font-semibold tracking-tight sm:text-3xl"
                        >
                            {{ history.title }}
                        </h2>

                        <!-- One <p> per paragraph. whitespace-pre-line keeps a single line break inside a paragraph. -->
                        <p
                            v-for="(paragraph, index) in history.paragraphs"
                            :key="index"
                            class="mt-3 whitespace-pre-line text-muted-foreground first:mt-4"
                        >
                            {{ paragraph }}
                        </p>

                        <Button as-child class="mt-6 cursor-pointer">
                            <Link :href="productsIndex()"
                                >Shop the collection</Link
                            >
                        </Button>

                        <!-- The photo, or a placeholder. Hidden on phones. While pinned it is shorter (24% of the
                             screen height), so the whole card fits on the screen. -->
                        <div
                            class="mt-8 hidden overflow-hidden rounded-xl lg:block"
                            :class="pinned ? 'h-[24vh]' : 'aspect-video'"
                        >
                            <img
                                v-if="history.image"
                                :src="history.image"
                                alt="Our story"
                                class="size-full object-cover"
                            />
                            <div
                                v-else
                                class="flex size-full items-center justify-center bg-accent text-muted-foreground"
                            >
                                <Shirt class="size-12 opacity-40" />
                            </div>
                        </div>
                    </div>

                    <!-- RIGHT: the timeline -->
                    <div v-if="history.milestones.length">
                        <ol
                            class="relative ml-1 space-y-8 border-l border-border pl-6"
                        >
                            <li
                                v-for="(item, index) in history.milestones"
                                :key="index"
                                :ref="(el) => setItem(el, index)"
                                :data-index="index"
                                :aria-hidden="!isRevealed(index)"
                                class="relative transition-all duration-700 ease-out motion-reduce:transition-none"
                                :class="itemClass(index)"
                            >
                                <!-- The line down to the NEXT dot. It grows (scale-y) in the main color once that
                                     milestone has appeared, so the line "draws itself" as you scroll. -->
                                <span
                                    v-if="index < history.milestones.length - 1"
                                    class="absolute -left-6.25 top-[0.7rem] w-0.5 origin-top bg-primary transition-transform duration-700 motion-reduce:transition-none"
                                    :class="
                                        isRevealed(index + 1)
                                            ? 'scale-y-100'
                                            : 'scale-y-0'
                                    "
                                    style="height: calc(100% + 2rem)"
                                />

                                <!-- The dot: ring-4 ring-card cuts a small gap in the line around it. The active one is a bit bigger. -->
                                <span
                                    class="absolute left-[-1.85rem] top-1.5 z-10 size-2.5 rounded-full bg-primary ring-4 ring-card transition-transform duration-500"
                                    :class="isActive(index) ? 'scale-125' : ''"
                                />

                                <p class="text-sm font-semibold text-primary">
                                    {{ item.year }}
                                </p>
                                <h3 class="mt-0.5 font-medium">
                                    {{ item.title }}
                                </h3>

                                <!-- The text opens and closes smoothly: a grid row animating between 0fr (closed) and 1fr (open). -->
                                <div
                                    class="grid transition-[grid-template-rows,opacity] duration-500 motion-reduce:transition-none"
                                    :class="
                                        isExpanded(index)
                                            ? 'grid-rows-[1fr] opacity-100'
                                            : 'grid-rows-[0fr] opacity-0'
                                    "
                                >
                                    <div class="overflow-hidden">
                                        <p
                                            class="mt-1 text-sm text-muted-foreground"
                                        >
                                            {{ item.text }}
                                        </p>
                                    </div>
                                </div>
                            </li>
                        </ol>

                        <!-- A small hint that there is more, until the last milestone has appeared -->
                        <p
                            v-if="
                                pinned &&
                                pinnedCount < history.milestones.length
                            "
                            class="mt-6 flex items-center gap-1 pl-7 text-xs text-muted-foreground"
                        >
                            <ChevronDown class="size-4 animate-bounce" />
                            Keep scrolling
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>
