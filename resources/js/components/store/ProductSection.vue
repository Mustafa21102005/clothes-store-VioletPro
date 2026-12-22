<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { ArrowRight } from "@lucide/vue";
import ProductCard from "@/components/store/ProductCard.vue";
import { Button } from "@/components/ui/button";
import type { ProductSummary } from "@/types/store";

defineProps<{
    title: string;
    subtitle?: string;
    href: string;
    products: ProductSummary[];
}>();
</script>

<template>
    <section>
        <div class="flex items-end justify-between gap-4">
            <div>
                <h2 class="text-2xl font-semibold tracking-tight">
                    {{ title }}
                </h2>
                <p v-if="subtitle" class="mt-1 text-sm text-muted-foreground">
                    {{ subtitle }}
                </p>
            </div>
            <Button variant="link" class="shrink-0 px-0" as-child>
                <Link :href="href">
                    View all
                    <ArrowRight class="size-4" />
                </Link>
            </Button>
        </div>

        <div
            class="mt-6 grid grid-cols-2 gap-x-4 gap-y-8 sm:gap-x-6 md:grid-cols-4"
        >
            <ProductCard
                v-for="product in products"
                :key="product.id"
                :product="product"
            />
        </div>
    </section>
</template>
