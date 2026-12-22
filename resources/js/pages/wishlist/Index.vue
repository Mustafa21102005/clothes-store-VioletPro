<script setup lang="ts">
import { Head, Link } from "@inertiajs/vue3";
import { Heart } from "@lucide/vue";
import ProductCard from "@/components/store/ProductCard.vue";
import { Button } from "@/components/ui/button";
import StoreLayout from "@/layouts/StoreLayout.vue";
import { index as productsIndex } from "@/routes/products";
import type { ProductSummary } from "@/types/store";

defineOptions({ layout: StoreLayout });

defineProps<{ products: ProductSummary[] }>();
</script>

<template>
    <Head title="Wishlist" />

    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <div class="flex items-baseline gap-3">
            <h1 class="text-2xl font-semibold tracking-tight">Your wishlist</h1>
            <span v-if="products.length" class="text-sm text-muted-foreground">
                {{ products.length }}
                {{ products.length === 1 ? "item" : "items" }}
            </span>
        </div>

        <!-- Each card has its own heart, so clicking it here removes the item and the grid updates. -->
        <div
            v-if="products.length"
            class="mt-8 grid grid-cols-2 gap-x-4 gap-y-8 sm:gap-x-6 md:grid-cols-3 lg:grid-cols-4"
        >
            <ProductCard
                v-for="product in products"
                :key="product.id"
                :product="product"
            />
        </div>

        <div
            v-else
            class="mt-10 rounded-xl border border-dashed border-border py-20 text-center"
        >
            <Heart class="mx-auto size-10 text-muted-foreground" />
            <p class="mt-4 text-lg font-medium">Your wishlist is empty</p>
            <p class="mt-1 text-sm text-muted-foreground">
                Tap the heart on any product to save it here.
            </p>
            <Button class="mt-6" as-child>
                <Link :href="productsIndex()">Browse products</Link>
            </Button>
        </div>
    </div>
</template>
