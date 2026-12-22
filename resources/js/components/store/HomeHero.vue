<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import HeroProductCard from "@/components/store/HeroProductCard.vue";
import { Button } from "@/components/ui/button";
import { formatPrice } from "@/lib/format";
import { index as productsIndex, show } from "@/routes/products";
import type { ProductSummary } from "@/types/store";

const props = defineProps<{
    products: ProductSummary[];
    freeShippingOver: number;
}>();

// Where each of the three cards sits: index 0 is the front card, 1 and 2 are the tilted ones behind it.
// The stacking levels are kept in a separate list, because the twins need their OWN stacking level
// (z-30) and two z-classes on one element would fight each other.
const placement = [
    "left-[22%] bottom-0",
    "left-0 top-10 -rotate-6",
    "right-0 top-0 rotate-6",
];
const layer = ["z-20", "z-10", "z-10"];

// The (at most) three products shown in the collage.
const cards = computed(() => props.products.slice(0, 3));

// The two back cards, each remembered with its position number (1 or 2) so we can look up its placement.
// slice(1) skips the front card; the "+ 1" turns the loop counter (0, 1) into the real index (1, 2).
const backCards = computed(() =>
    cards.value.slice(1).map((product, i) => ({ product, index: i + 1 })),
);

// Which back card is being hovered right now: 1, 2, or null for none.
const active = ref<number | null>(null);
</script>

<template>
    <section
        class="relative overflow-hidden rounded-3xl border border-border bg-card"
    >
        <div
            class="pointer-events-none absolute inset-0 bg-[radial-gradient(ellipse_at_top_right,var(--primary),transparent_60%)] opacity-20"
        />

        <div
            class="relative grid items-center gap-12 px-6 py-12 sm:px-12 sm:py-16 lg:grid-cols-2"
        >
            <div>
                <p
                    class="text-sm font-medium uppercase tracking-[0.2em] text-muted-foreground"
                >
                    New season essentials
                </p>
                <h1
                    class="mt-4 text-4xl font-semibold leading-tight tracking-tight sm:text-5xl lg:text-6xl"
                >
                    Menswear, made simple.
                </h1>
                <p class="mt-5 max-w-md text-base text-muted-foreground">
                    Tees, shirts, denim and outerwear in cotton, linen and wool.
                    Free shipping over
                    {{ formatPrice(freeShippingOver) }}, and you can pay cash on
                    delivery.
                </p>

                <div class="mt-8 flex flex-wrap gap-3">
                    <Button size="lg" as-child>
                        <Link :href="productsIndex()">Shop all</Link>
                    </Button>
                    <Button size="lg" variant="outline" as-child>
                        <Link :href="productsIndex({ query: { on_sale: 1 } })">
                            View sale
                        </Link>
                    </Button>
                </div>
            </div>

            <div
                v-if="cards.length"
                class="relative mx-auto h-104 w-full max-w-sm sm:h-120 sm:max-w-md"
            >
                <Link
                    v-for="(product, index) in cards"
                    :key="product.id"
                    :href="show(product.slug)"
                    class="absolute w-[56%] overflow-hidden rounded-2xl border border-border bg-card shadow-2xl"
                    :class="[
                        placement[index],
                        layer[index],
                        index === 0
                            ? 'transition-transform duration-300 hover:-translate-y-1'
                            : '',
                    ]"
                    @mouseenter="index > 0 && (active = index)"
                >
                    <HeroProductCard :product="product" />
                </Link>

                <Link
                    v-for="{ product, index } in backCards"
                    :key="`twin-${product.id}`"
                    :href="show(product.slug)"
                    tabindex="-1"
                    aria-hidden="true"
                    class="absolute z-30 w-[56%] overflow-hidden rounded-2xl border border-border bg-card shadow-2xl transition-opacity duration-300 ease-out motion-reduce:transition-none"
                    :class="[
                        placement[index],
                        active === index
                            ? 'pointer-events-auto opacity-100'
                            : 'pointer-events-none opacity-0',
                    ]"
                    @mouseleave="active = null"
                >
                    <HeroProductCard :product="product" />
                </Link>
            </div>
        </div>
    </section>
</template>
