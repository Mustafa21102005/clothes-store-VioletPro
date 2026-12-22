<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { Shirt } from "@lucide/vue";
import { computed } from "vue";
import WishlistButton from "@/components/store/WishlistButton.vue";
import { Badge } from "@/components/ui/badge";
import { formatPrice } from "@/lib/format";
import { show } from "@/routes/products";
import type { ProductSummary, SearchResult } from "@/types/store";
import StarRating from "./StarRating.vue";

const props = defineProps<{
    product: ProductSummary | SearchResult;
}>();

const MAX_SWATCHES = 4;

const availability = computed(() =>
    "availability" in props.product ? props.product.availability : "available",
);

const isUnavailable = computed(() => availability.value !== "available");

const targetUrl = computed(() => {
    if ("url" in props.product) {
        return props.product.url; // null for out_of_season, admin edit URL for hidden
    }
    return show(props.product.slug).url;
});

const statusBadge = computed(() => {
    switch (availability.value) {
        case "out_of_stock":
            return "Out of stock";
        case "out_of_season":
            return "Out of season";
        case "hidden":
            return "Hidden";
        default:
            return null;
    }
});
</script>

<template>
    <div class="group relative" :class="{ 'opacity-75': isUnavailable }">
        <component
            :is="targetUrl ? Link : 'div'"
            :href="targetUrl ?? undefined"
            class="block"
            :class="{ 'cursor-default': !targetUrl }"
        >
            <div
                class="relative aspect-3/4 overflow-hidden rounded-lg bg-muted"
            >
                <img
                    v-if="product.image"
                    :src="product.image"
                    :alt="product.name"
                    loading="lazy"
                    class="size-full object-cover transition-transform duration-500"
                    :class="{
                        'group-hover:scale-105': Boolean(targetUrl),
                        'grayscale-35': isUnavailable,
                    }"
                />
                <div
                    v-else
                    class="flex size-full items-center justify-center text-muted-foreground"
                >
                    <Shirt class="size-12 opacity-40" />
                </div>

                <!-- Top-left badges: Availability takes priority over discount -->
                <div class="absolute left-3 top-3 flex flex-col gap-1.5">
                    <Badge
                        v-if="statusBadge"
                        :variant="
                            availability === 'hidden'
                                ? 'destructive'
                                : 'secondary'
                        "
                    >
                        {{ statusBadge }}
                    </Badge>
                    <Badge v-else-if="product.on_sale">
                        -{{ product.discount_percent }}%
                    </Badge>
                </div>
            </div>

            <div class="mt-3 space-y-1">
                <p
                    class="text-xs uppercase tracking-wider text-muted-foreground"
                >
                    {{ product.category }}
                </p>
                <h3
                    class="text-sm font-medium leading-snug"
                    :class="{ 'group-hover:underline': Boolean(targetUrl) }"
                >
                    {{ product.name }}
                </h3>

                <div v-if="product.rating" class="flex items-center gap-1.5">
                    <StarRating :value="product.rating.average" size="sm" />
                    <span class="text-xs text-muted-foreground">
                        ({{ product.rating.count }})
                    </span>
                </div>

                <div class="flex items-baseline gap-2">
                    <span class="font-semibold">{{
                        formatPrice(product.final_price)
                    }}</span>
                    <span
                        v-if="product.on_sale"
                        class="text-sm text-muted-foreground line-through"
                    >
                        {{ formatPrice(product.base_price) }}
                    </span>
                </div>

                <div class="flex items-center gap-1.5 pt-1">
                    <span
                        v-for="color in product.colors.slice(0, MAX_SWATCHES)"
                        :key="color.name"
                        :title="color.name"
                        class="size-4 rounded-full border border-border"
                        :style="{ backgroundColor: color.hex }"
                    />
                    <span
                        v-if="product.colors.length > MAX_SWATCHES"
                        class="text-xs text-muted-foreground"
                    >
                        +{{ product.colors.length - MAX_SWATCHES }}
                    </span>
                </div>
            </div>
        </component>

        <WishlistButton
            v-if="availability !== 'hidden'"
            :product="product"
            class="absolute right-3 top-3 z-10"
        />
    </div>
</template>
