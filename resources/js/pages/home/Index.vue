<script setup lang="ts">
import { Head } from "@inertiajs/vue3";
import { computed } from "vue";
import HomeHero from "@/components/store/HomeHero.vue";
import OurHistory from "@/components/store/OurHistory.vue";
import PerksStrip from "@/components/store/PerksStrip.vue";
import ProductSection from "@/components/store/ProductSection.vue";
import RewardsBanner from "@/components/store/RewardsBanner.vue";
import TestimonialsSection from "@/components/store/TestimonialsSection.vue";
import StoreLayout from "@/layouts/StoreLayout.vue";
import { index as productsIndex } from "@/routes/products";
import type {
    HomeCategorySection,
    HomeHistory,
    HomePromo,
    ProductSummary,
    RewardTier,
    Testimonial,
} from "@/types/store";
import PromoBanner from "@/components/store/PromoBanner.vue";

defineOptions({ layout: StoreLayout });

const props = defineProps<{
    hero: ProductSummary[];
    best_sellers: ProductSummary[];
    on_sale: ProductSummary[];
    category_sections: HomeCategorySection[];
    rewards: { tiers: RewardTier[]; valid_days: number };
    free_shipping_over: number;
    testimonials: Testimonial[];
    promo: HomePromo | null;
    history: HomeHistory;
}>();

// The largest percentage on the sale list, for the section subtitle ("Up to 21% off").
// "...array" spreads the numbers into Math.max; the leading 0 makes an empty list safe.
const maxDiscount = computed(() =>
    Math.max(0, ...props.on_sale.map((p) => p.discount_percent ?? 0)),
);

// The biggest reward percentage, for the perks strip.
const topReward = computed(() =>
    Math.max(0, ...props.rewards.tiers.map((t) => t.percent)),
);
</script>

<template>
    <Head title="Home" />

    <div class="mx-auto max-w-7xl space-y-20 px-4 py-8 sm:px-6 lg:px-8">
        <!-- At the very top of the page. null (nothing featured, or it ended) means no banner at all. -->
        <PromoBanner v-if="promo" :promo="promo" />

        <HomeHero :products="hero" :free-shipping-over="free_shipping_over" />

        <PerksStrip
            :free-shipping-over="free_shipping_over"
            :top-reward="topReward"
        />

        <ProductSection
            v-if="best_sellers.length"
            title="Best sellers"
            subtitle="The pieces our customers love most"
            :href="productsIndex({ query: { sort: 'best_selling' } }).url"
            :products="best_sellers"
        />

        <RewardsBanner
            v-if="rewards.tiers.length"
            :tiers="rewards.tiers"
            :valid-days="rewards.valid_days"
        />

        <ProductSection
            v-if="on_sale.length"
            title="On sale"
            :subtitle="
                maxDiscount > 0 ? `Up to ${maxDiscount}% off` : undefined
            "
            :href="productsIndex({ query: { on_sale: 1 } }).url"
            :products="on_sale"
        />

        <OurHistory :history="history" />

        <ProductSection
            v-for="section in category_sections"
            :key="section.slug"
            :title="section.name"
            :href="productsIndex({ query: { category: section.slug } }).url"
            :products="section.products"
        />

        <TestimonialsSection
            v-if="testimonials.length"
            :testimonials="testimonials"
        />
    </div>
</template>
