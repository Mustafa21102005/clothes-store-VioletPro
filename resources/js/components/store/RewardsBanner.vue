<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { Button } from "@/components/ui/button";
import { formatPrice } from "@/lib/format";
import { index as productsIndex } from "@/routes/products";
import type { RewardTier } from "@/types/store";

defineProps<{
    tiers: RewardTier[];
    validDays: number;
}>();
</script>

<template>
    <section
        class="overflow-hidden rounded-3xl bg-primary px-6 py-12 text-primary-foreground sm:px-12 sm:py-16"
    >
        <div class="grid items-center gap-10 lg:grid-cols-2">
            <div>
                <p
                    class="text-sm font-medium uppercase tracking-[0.2em] opacity-70"
                >
                    Rewards
                </p>
                <h2
                    class="mt-3 text-3xl font-semibold leading-tight tracking-tight sm:text-4xl"
                >
                    The more you shop, the more you save.
                </h2>
                <p class="mt-4 max-w-md opacity-80">
                    Once your order is delivered, we email you a coupon for your
                    next one. The bigger the order, the bigger the reward.
                    Coupons are valid for {{ validDays }} days.
                </p>
                <Button
                    size="lg"
                    class="mt-8 bg-primary-foreground text-primary hover:bg-primary-foreground/90"
                    as-child
                >
                    <Link :href="productsIndex()">Start shopping</Link>
                </Button>
            </div>

            <!-- One card per tier, straight from the coupon_tiers table -->
            <div class="grid grid-cols-2 gap-3">
                <div
                    v-for="tier in tiers"
                    :key="tier.min"
                    class="rounded-2xl bg-black/10 p-5"
                >
                    <p class="text-xs uppercase tracking-wider opacity-70">
                        Spend
                    </p>
                    <p class="mt-1 text-2xl font-semibold">
                        {{ formatPrice(tier.min) }}+
                    </p>
                    <p
                        class="mt-3 border-t border-current/20 pt-3 text-lg font-medium"
                    >
                        {{ tier.percent }}% off
                    </p>
                    <p class="text-xs opacity-70">your next order</p>
                </div>
            </div>
        </div>
    </section>
</template>
