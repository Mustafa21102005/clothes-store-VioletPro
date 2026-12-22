<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { Check, Copy, Gift, Sparkles } from "@lucide/vue";
import { computed, onBeforeUnmount, ref } from "vue";
import { toast } from "vue-sonner";
import { Button } from "@/components/ui/button";
import { copyText } from "@/lib/clipboard";
import { formatPrice } from "@/lib/format";
import { index as productsIndex } from "@/routes/products";
import type { HomePromo } from "@/types/store";

const props = defineProps<{ promo: HomePromo }>();

const copied = ref(false);
let resetTimer: ReturnType<typeof setTimeout> | undefined;

async function copy() {
    if (await copyText(props.promo.code)) {
        copied.value = true;
        toast.success(`${props.promo.code} copied`);

        // Show "Copied" for two seconds, then go back to "Copy".
        clearTimeout(resetTimer);
        resetTimer = setTimeout(() => (copied.value = false), 2000);
    } else {
        toast.error("Could not copy. Select the code and copy it by hand.");
    }
}

onBeforeUnmount(() => clearTimeout(resetTimer));

// The text under the headline: the admin's own words, or a sentence built from the promo's data.
const text = computed(
    () =>
        props.promo.text ??
        `Enter ${props.promo.code} at checkout and take ${props.promo.percent}% off your order.`,
);

// How long is left. expires_at is the END of the last day, so "less than a day" means it ends today.
const endsLabel = computed(() => {
    if (!props.promo.expires_at) return null;

    const ms = new Date(props.promo.expires_at).getTime() - Date.now();
    const days = Math.ceil(ms / 86_400_000);

    if (days <= 1) return "Ends today";
    if (days <= 3) return `Ends in ${days} days`;

    return `Ends ${new Date(props.promo.expires_at).toLocaleDateString(
        "en-US",
        {
            dateStyle: "medium",
            timeZone: "Asia/Riyadh",
        },
    )}`;
});

// The small print under the code: each condition of this promo, only if it has one.
const details = computed(() => {
    const list: string[] = [];

    if (props.promo.min_subtotal > 0) {
        list.push(`Minimum order ${formatPrice(props.promo.min_subtotal)}`);
    }

    if (props.promo.max_discount !== null) {
        list.push(`Up to ${formatPrice(props.promo.max_discount)} off`);
    }

    if (props.promo.once_per_customer) list.push("One use per customer");
    if (props.promo.uses_left !== null)
        list.push(`${props.promo.uses_left} left`);

    return list;
});
</script>

<template>
    <section
        class="promo relative overflow-hidden rounded-3xl border border-border bg-card"
        aria-label="Special offer"
    >
        <!-- WRAPPING PAPER: tiny dots that fade out toward the text -->
        <div class="paper absolute inset-0" aria-hidden="true" />

        <!-- The thin ribbon across the top -->
        <div class="band absolute inset-x-0" aria-hidden="true" />

        <!-- THE GIFT DECORATION on the right: the ribbon, the bow and the hanging tag -->
        <div class="decor absolute inset-y-0 right-0" aria-hidden="true">
            <div class="ribbon absolute inset-y-0" />

            <!-- THE BOW: the loops and tails in the theme's main color, the tails and knot a little darker -->
            <svg
                class="bow absolute drop-shadow-md"
                viewBox="0 0 160 100"
                fill="none"
            >
                <g class="fill-primary" style="filter: brightness(0.8)">
                    <path d="M76 60 L46 96 L62 92 L66 100 L84 62 Z" />
                    <path d="M84 60 L114 96 L98 92 L94 100 L76 62 Z" />
                </g>
                <g class="fill-primary">
                    <path
                        d="M80 57 C 62 8, 6 4, 12 40 C 17 68, 58 66, 80 57 Z"
                    />
                    <path
                        d="M80 57 C 98 8, 154 4, 148 40 C 143 68, 102 66, 80 57 Z"
                    />
                </g>
                <g
                    stroke="rgba(0,0,0,.22)"
                    stroke-width="2"
                    stroke-linecap="round"
                >
                    <path
                        d="M76 54 C 62 26, 30 20, 28 38 C 30 52, 56 56, 76 54"
                    />
                    <path
                        d="M84 54 C 98 26, 130 20, 132 38 C 130 52, 104 56, 84 54"
                    />
                </g>
                <rect
                    x="67"
                    y="45"
                    width="26"
                    height="24"
                    rx="9"
                    class="fill-primary"
                    style="filter: brightness(0.9)"
                />
                <path
                    d="M72 50 Q 80 46 88 50"
                    stroke="rgba(255,255,255,.45)"
                    stroke-width="2"
                    stroke-linecap="round"
                />
            </svg>

            <!-- THE GIFT TAG: hangs from a string and swings. Only on wider screens. -->
            <div class="tag-wrap">
                <div class="swing">
                    <span class="mx-auto block h-9 w-px bg-primary" />
                    <div
                        class="w-26 rounded-xl border-2 border-primary bg-card px-3 pb-3 pt-2 text-center shadow-lg"
                    >
                        <span
                            class="mx-auto mb-1 block size-2 rounded-full border-2 border-primary bg-background"
                        />
                        <span
                            class="block text-[0.65rem] font-medium uppercase tracking-widest text-muted-foreground"
                        >
                            Save
                        </span>
                        <span
                            class="block text-3xl font-semibold leading-none text-primary"
                        >
                            {{ promo.percent }}%
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- TWINKLING SPARKLES -->
        <Sparkles
            class="spark absolute right-[34%] top-[28%] hidden size-4 text-primary/60 sm:block"
            aria-hidden="true"
        />
        <Sparkles
            class="spark absolute right-[26%] bottom-[18%] hidden size-3 text-primary/50 md:block"
            style="animation-delay: 0.9s"
            aria-hidden="true"
        />
        <Sparkles
            class="spark absolute right-[22%] top-[44%] size-3 text-primary/50"
            style="animation-delay: 1.6s"
            aria-hidden="true"
        />

        <!-- THE CONTENT. The right padding leaves room for the ribbon. -->
        <div
            class="relative z-10 pb-8 pl-6 pr-18 pt-12 sm:pl-10 md:pb-12 md:pr-52 md:pt-18"
        >
            <p
                class="flex items-center gap-2 text-xs font-medium uppercase tracking-[0.2em] text-primary"
            >
                <Gift class="size-4" />
                Special offer
            </p>

            <h2
                class="mt-2 text-2xl font-semibold tracking-tight sm:text-3xl md:text-4xl"
            >
                {{ promo.title }}
            </h2>

            <p class="mt-2 max-w-xl text-muted-foreground">{{ text }}</p>

            <div class="mt-5 flex flex-wrap items-center gap-3">
                <!-- The code, like a cut-out coupon. Clicking it copies it. -->
                <button
                    type="button"
                    class="flex cursor-pointer items-center gap-3 rounded-xl border-2 border-dashed border-primary bg-background/70 px-4 py-2.5 transition-colors hover:bg-accent"
                    :aria-label="`Copy the code ${promo.code}`"
                    @click="copy"
                >
                    <span
                        class="font-mono text-lg font-semibold tracking-widest"
                    >
                        {{ promo.code }}
                    </span>
                    <span
                        class="flex items-center gap-1 text-xs text-muted-foreground"
                    >
                        <Check v-if="copied" class="size-4 text-success" />
                        <Copy v-else class="size-4" />
                        {{ copied ? "Copied" : "Copy" }}
                    </span>
                </button>

                <Button as-child class="cursor-pointer">
                    <Link :href="productsIndex()">Shop now</Link>
                </Button>
            </div>

            <ul
                v-if="endsLabel || details.length"
                class="mt-4 flex flex-wrap gap-x-4 gap-y-1 text-xs text-muted-foreground"
            >
                <li v-if="endsLabel" class="font-medium text-primary">
                    {{ endsLabel }}
                </li>
                <li v-for="detail in details" :key="detail">{{ detail }}</li>
            </ul>
        </div>
    </section>
</template>

<style scoped>
/* WRAPPING PAPER dots. color-mix mixes the theme's main color with transparent, so it adapts to light and dark mode. */
.paper {
    background-image: radial-gradient(
        circle at 1px 1px,
        color-mix(in oklab, var(--primary) 24%, transparent) 1.2px,
        transparent 0
    );
    background-size: 16px 16px;
    /* strongest on the right (near the ribbon), gone on the left where the text is */
    -webkit-mask-image: linear-gradient(to right, transparent 15%, black 80%);
    mask-image: linear-gradient(to right, transparent 15%, black 80%);
}

/* The thin ribbon across the top. Its vertical position matches the knot of the bow (see .bow below). */
.band {
    top: 1.4rem;
    height: 0.75rem;
    background-color: var(--primary);
    /* the "shine": dark edges, a light stripe in the middle */
    background-image: linear-gradient(
        180deg,
        rgb(0 0 0 / 0.18),
        transparent 35%,
        rgb(255 255 255 / 0.25) 55%,
        transparent 80%,
        rgb(0 0 0 / 0.18)
    );
}

/* The column on the right that holds the ribbon, the bow and the tag */
.decor {
    width: 3.5rem;
}

/* The tall ribbon, centered in its column, with the same shine but sideways */
.ribbon {
    left: 50%;
    width: 2.25rem;
    transform: translateX(-50%);
    background-color: var(--primary);
    background-image: linear-gradient(
        90deg,
        rgb(0 0 0 / 0.18),
        transparent 28%,
        rgb(255 255 255 / 0.22) 50%,
        transparent 72%,
        rgb(0 0 0 / 0.18)
    );
    /* the swallow-tail cut at the bottom end of the ribbon */
    clip-path: polygon(0 0, 100% 0, 100% 100%, 50% calc(100% - 14px), 0 100%);
}

/* The bow sits on the crossing point of the two ribbons. */
.bow {
    left: 50%;
    top: 0.35rem;
    width: 4rem;
    transform: translateX(-50%);
}

.tag-wrap {
    display: none;
}

.swing {
    transform-origin: top center;
    animation: swing 4.5s ease-in-out infinite;
}

.spark {
    animation: twinkle 3s ease-in-out infinite;
}

@keyframes swing {
    0%,
    100% {
        transform: rotate(-5deg);
    }
    50% {
        transform: rotate(5deg);
    }
}

@keyframes twinkle {
    0%,
    100% {
        opacity: 0.2;
        transform: scale(0.8);
    }
    50% {
        opacity: 1;
        transform: scale(1.15);
    }
}

/* Wider screens: a bigger bow, a thicker ribbon, and the swinging tag. The numbers are recalculated so the
   thin ribbon still passes exactly through the bow's knot. */
@media (min-width: 768px) {
    .decor {
        width: 11rem;
    }

    .ribbon {
        width: 3.25rem;
    }

    .bow {
        top: 0.4rem;
        width: 7rem;
    }

    .band {
        top: 2.5rem;
        height: 0.8rem;
    }

    .tag-wrap {
        display: block;
        position: absolute;
        left: 50%;
        top: 4.5rem;
        transform: translateX(-50%);
    }
}

/* People who asked their device for less motion get a still picture */
@media (prefers-reduced-motion: reduce) {
    .swing,
    .spark {
        animation: none;
    }
}
</style>
