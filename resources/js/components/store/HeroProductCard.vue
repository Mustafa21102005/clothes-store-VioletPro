<script setup lang="ts">
import { Shirt } from "@lucide/vue";
import { formatPrice } from "@/lib/format";
import type { ProductSummary } from "@/types/store";

defineProps<{ product: ProductSummary }>();
</script>

<template>
    <div class="aspect-3/4 bg-muted">
        <img
            v-if="product.image"
            :src="product.image"
            :alt="product.name"
            class="size-full object-cover"
        />
        <div
            v-else
            class="flex size-full items-center justify-center text-muted-foreground"
        >
            <Shirt class="size-10 opacity-40" />
        </div>
    </div>
    <div class="p-3">
        <p class="truncate text-sm font-medium">{{ product.name }}</p>
        <p class="text-xs text-muted-foreground">
            {{ formatPrice(product.final_price) }}
        </p>
    </div>
</template>
