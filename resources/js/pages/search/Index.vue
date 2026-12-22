<script setup lang="ts">
import { Head, Link } from "@inertiajs/vue3";
import { Search, SlidersHorizontal, Sparkles } from "@lucide/vue";
import { ref } from "vue";
import Pagination from "@/components/store/Pagination.vue";
import SearchModal from "@/components/store/SearchModal.vue";
import { Button } from "@/components/ui/button";
import StoreLayout from "@/layouts/StoreLayout.vue";
import { index as productsIndex } from "@/routes/products";
import type { Paginated, SearchResult } from "@/types/store";
import ProductCard from "@/components/store/ProductCard.vue";

defineOptions({ layout: StoreLayout });

const props = defineProps<{
    products: Paginated<SearchResult>;
    query: string;
    is_admin: boolean;
}>();

const searchModalOpen = ref(false);
</script>

<template>
    <Head :title="query ? `Search: ${query}` : 'All products'" />

    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        <!-- Header & Action Bar -->
        <div
            class="flex flex-col gap-4 border-b border-border pb-6 sm:flex-row sm:items-end sm:justify-between"
        >
            <div class="space-y-1.5">
                <div
                    class="inline-flex items-center gap-1.5 text-xs font-medium uppercase tracking-wider text-muted-foreground"
                >
                    <Sparkles class="size-3.5" />
                    <span>{{ query ? "Search results" : "Catalog" }}</span>
                </div>

                <h1 class="text-2xl font-semibold tracking-tight sm:text-3xl">
                    <template v-if="query">
                        Results for
                        <span class="text-foreground">"{{ query }}"</span>
                    </template>
                    <template v-else>All products</template>
                </h1>

                <p class="text-sm text-muted-foreground">
                    <span class="font-medium text-foreground">
                        {{ products.total }}
                    </span>
                    {{ products.total === 1 ? "item" : "items" }} found.
                    Unavailable items are clearly labeled.
                </p>
            </div>

            <Button variant="ghost" as-child class="gap-1.5">
                <Link :href="productsIndex()">
                    <SlidersHorizontal class="size-4" />
                    <span>Browse & filter</span>
                </Link>
            </Button>
        </div>

        <!-- Admin Notice -->
        <div
            v-if="is_admin"
            class="mt-5 rounded-xl border border-border/70 bg-muted/40 px-4 py-2.5 text-xs text-muted-foreground"
        >
            Admin view active: hidden and out-of-season products are included.
        </div>

        <!-- Results Grid -->
        <div
            v-if="products.data.length"
            class="mt-8 grid grid-cols-2 gap-x-4 gap-y-8 sm:gap-x-6 md:grid-cols-3 lg:grid-cols-4"
        >
            <ProductCard
                v-for="product in products.data"
                :key="product.id"
                :product="product"
            />
        </div>

        <!-- Empty State -->
        <div
            v-else
            class="mt-10 flex flex-col items-center justify-center rounded-2xl border border-dashed border-border bg-muted/20 px-6 py-16 text-center"
        >
            <div
                class="flex size-11 items-center justify-center rounded-full border border-border bg-background text-muted-foreground"
            >
                <Search class="size-5" />
            </div>
            <h2 class="mt-4 text-base font-medium">No matching products</h2>
            <p class="mt-1 max-w-md text-sm text-muted-foreground">
                Nothing matched "<span class="font-medium text-foreground">{{
                    query
                }}</span
                >". Try a broader keyword like "jeans", "cotton", or "jacket".
            </p>
            <div
                class="mt-5 flex flex-wrap items-center justify-center gap-2.5"
            >
                <Button type="button" @click="searchModalOpen = true">
                    Search again
                </Button>
                <Button variant="outline" as-child>
                    <Link :href="productsIndex()">View all products</Link>
                </Button>
            </div>
        </div>

        <!-- Pagination -->
        <div v-if="products.last_page > 1" class="mt-12">
            <Pagination :paginator="products" />
        </div>
    </div>

    <SearchModal v-model:open="searchModalOpen" />
</template>
