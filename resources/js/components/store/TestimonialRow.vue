<script setup lang="ts">
import { ChevronLeft, ChevronRight } from "@lucide/vue";
import { onBeforeUnmount, onMounted, ref } from "vue";
import TestimonialCard from "@/components/store/TestimonialCard.vue";
import type { Testimonial } from "@/types/store";

// One moving, scrollable row. "reverse" makes it drift to the other side. "speed" is pixels per second
// (about what your old animation did). To make it faster or slower, change 45 (0 = it won't move by itself).
const props = withDefaults(
    defineProps<{ items: Testimonial[]; reverse?: boolean; speed?: number }>(),
    { reverse: false, speed: 45 },
);

const scroller = ref<HTMLElement | null>(null); // the scrollable box

// Plain variables (not ref): the animation loop reads them 60 times a second, and nothing on screen depends on them.
let frame = 0; // id of the next animation frame, so we can cancel it
let lastTime = 0; // the time of the previous frame
let pos = 0; // where we want the row to be, in pixels. A decimal number, so slow movement stays smooth.
let paused = false; // true while the person is using the row
let hovering = false; // true while a MOUSE is over the row
let dragging = false; // true while the mouse button is held down to drag
let resumeTimer: ReturnType<typeof setTimeout> | undefined;
let reducedMotion = false; // the person asked their device for less motion

// DRAG WITH THE MOUSE
let dragStartX = 0;
let dragStartScroll = 0;

// THE AUTO-MOVE LOOP: runs once per screen frame (about 60 times a second)
function tick(time: number) {
    const el = scroller.value;

    if (el && !paused) {
        // The track holds the list TWICE (the copy is for the loop), so one list is half of the full width.
        const half = el.scrollWidth / 2;

        // Only move when one list is wider than the window, otherwise there is nothing to scroll.
        if (lastTime && half > el.clientWidth) {
            // Seconds since the last frame. Capped, so coming back to a hidden tab doesn't make a big jump.
            const seconds = Math.min((time - lastTime) / 1000, 0.1);

            pos += (props.reverse ? -1 : 1) * props.speed * seconds;

            // Past the end of the first list? Jump back by exactly one list. The copy looks identical to the
            // original, so nobody sees the jump: this is what makes the loop endless.
            if (pos >= half) pos -= half;
            else if (pos < 0) pos += half;

            el.scrollLeft = pos;
        }
    }

    lastTime = time;
    frame = requestAnimationFrame(tick); // schedule the next frame
}

// Stop moving by itself (the person is using the row).
function pause() {
    paused = true;
    clearTimeout(resumeTimer);
}

// Start moving again after "delay" milliseconds, unless a mouse is still over the row or dragging it.
function scheduleResume(delay: number) {
    clearTimeout(resumeTimer);

    resumeTimer = setTimeout(() => {
        if (hovering || dragging) return;

        // Continue from wherever the person left the row, not from where the loop last wrote.
        if (scroller.value) pos = scroller.value.scrollLeft;

        paused = false;
    }, delay);
}

// MOUSE HOVER: pause while the pointer is over the row. "mouse" only, because a touch also fires these events.
function onPointerEnter(event: PointerEvent) {
    if (event.pointerType !== "mouse") return;

    hovering = true;
    pause();
}

function onPointerLeave(event: PointerEvent) {
    if (event.pointerType !== "mouse") return;

    hovering = false;
    scheduleResume(800);
}

// PRESS: a finger or mouse button went down. Pause. With the MOUSE we also start a drag.
// (A finger scrolls natively, the browser does it for us.)
function onPointerDown(event: PointerEvent) {
    pause();

    const el = scroller.value;

    if (!el || event.pointerType !== "mouse" || event.button !== 0) return;

    dragging = true;
    dragStartX = event.clientX;
    dragStartScroll = el.scrollLeft;
    el.setPointerCapture(event.pointerId); // keep receiving the mouse even if it leaves the box while dragging
}

function onPointerMove(event: PointerEvent) {
    if (!dragging || !scroller.value) return;

    // Dragging 100px to the left shows what is 100px further to the right: so scroll by the opposite amount.
    scroller.value.scrollLeft = dragStartScroll - (event.clientX - dragStartX);
}

// RELEASE (pointerup), or the browser took over for native touch scrolling (pointercancel)
function onPointerEnd() {
    dragging = false;
    scheduleResume(2500);
}

// Every scroll while paused is the person's doing (a finger's momentum, an arrow, the keyboard).
// Each one pushes the restart further away, so it restarts only after everything has settled.
function onScroll() {
    if (paused && !hovering && !dragging) scheduleResume(2500);
}

// THE ARROWS: scroll by exactly one card
function nudge(direction: 1 | -1) {
    const el = scroller.value;

    if (!el) return;

    const card = el.querySelector<HTMLElement>(".card");
    // one card = its width plus the space after it
    const step = card
        ? card.offsetWidth + parseFloat(getComputedStyle(card).marginRight)
        : 320;

    pause();
    el.scrollBy({
        left: direction * step,
        behavior: reducedMotion ? "auto" : "smooth",
    });
    scheduleResume(2500);
}

onMounted(() => {
    const el = scroller.value;

    if (!el) return;

    reducedMotion = window.matchMedia(
        "(prefers-reduced-motion: reduce)",
    ).matches;

    // Start inside the first list instead of at the very edge: the first row a quarter in, the reverse row
    // three quarters in. So the two rows don't line up, and there is room to scroll in BOTH directions.
    const half = el.scrollWidth / 2;
    pos = half * (props.reverse ? 0.75 : 0.25);
    el.scrollLeft = pos;

    // People who asked for less motion get no auto-move: they can still scroll by hand.
    if (!reducedMotion) frame = requestAnimationFrame(tick);
});

onBeforeUnmount(() => {
    cancelAnimationFrame(frame);
    clearTimeout(resumeTimer);
});
</script>

<template>
    <!-- focusin / focusout: tabbing into the row (keyboard) also pauses it -->
    <div
        class="row relative"
        @pointerenter="onPointerEnter"
        @pointerleave="onPointerLeave"
        @focusin="pause"
        @focusout="scheduleResume(2500)"
    >
        <button
            type="button"
            aria-label="Scroll testimonials left"
            class="arrow arrow-left cursor-pointer items-center justify-center rounded-full border border-border bg-card/90 shadow-sm transition-colors hover:bg-accent"
            @click="nudge(-1)"
        >
            <ChevronLeft class="size-5" />
        </button>

        <!-- tabindex="0" lets keyboard users focus the row and scroll it with the arrow keys -->
        <div
            ref="scroller"
            class="scroller"
            tabindex="0"
            @pointerdown="onPointerDown"
            @pointermove="onPointerMove"
            @pointerup="onPointerEnd"
            @pointercancel="onPointerEnd"
            @scroll.passive="onScroll"
        >
            <div class="track">
                <TestimonialCard
                    v-for="item in items"
                    :key="item.id"
                    :item="item"
                    class="card"
                />
                <!-- The copy is only for the loop, so screen readers skip it -->
                <TestimonialCard
                    v-for="item in items"
                    :key="`${item.id}-copy`"
                    :item="item"
                    class="card clone"
                    aria-hidden="true"
                />
            </div>
        </div>

        <button
            type="button"
            aria-label="Scroll testimonials right"
            class="arrow arrow-right cursor-pointer items-center justify-center rounded-full border border-border bg-card/90 shadow-sm transition-colors hover:bg-accent"
            @click="nudge(1)"
        >
            <ChevronRight class="size-5" />
        </button>
    </div>
</template>

<style scoped>
/* The window each row slides through. The edges fade out, so cards appear and disappear softly. */
.scroller {
    overflow-x: auto; /* this is what makes it scrollable by hand */
    overscroll-behavior-x: contain; /* swiping past the end doesn't trigger the browser's "back" gesture */
    scrollbar-width: none; /* hide the scrollbar (Firefox) */
    cursor: grab; /* shows that it can be dragged */
    user-select: none; /* dragging shouldn't select the text */
    -webkit-mask-image: linear-gradient(
        to right,
        transparent,
        black 6%,
        black 94%,
        transparent
    );
    mask-image: linear-gradient(
        to right,
        transparent,
        black 6%,
        black 94%,
        transparent
    );
}

.scroller::-webkit-scrollbar {
    display: none; /* hide the scrollbar (Chrome, Safari, Edge) */
}

.scroller:active {
    cursor: grabbing;
}

/* max-content: the row is as wide as all its cards together. */
.track {
    display: flex;
    width: max-content;
}

/* The space after each card is a MARGIN (not a flex gap), so "half of the row" is exactly one whole list:
   that is what makes the loop seamless. */
.card {
    width: 20rem;
    flex-shrink: 0;
    margin-right: 1.5rem;
}

@media (min-width: 640px) {
    .card {
        width: 24rem;
    }
}

/* The arrows: hidden by default, shown ONLY on devices with a real mouse (a phone's touch screen has no hover). */
.arrow {
    display: none;
    position: absolute;
    top: 50%;
    z-index: 10;
    width: 2.5rem;
    height: 2.5rem;
    transform: translateY(-50%);
}

.arrow-left {
    left: 0.5rem;
}

.arrow-right {
    right: 0.5rem;
}

@media (hover: hover) and (pointer: fine) {
    .arrow {
        display: flex;
    }
}

/* People who asked for less motion: no copy of the list, they scroll by hand. */
@media (prefers-reduced-motion: reduce) {
    .clone {
        display: none;
    }
}
</style>
