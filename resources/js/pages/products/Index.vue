<script setup lang="ts">
import { Head, router } from "@inertiajs/vue3";
import { SlidersHorizontal, X } from "@lucide/vue";
import { computed, ref } from "vue";
import ProductCard from "@/components/store/ProductCard.vue";
import ProductFilters from "@/components/store/ProductFilters.vue";
import { Button } from "@/components/ui/button";
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from "@/components/ui/select";
import {
    Sheet,
    SheetContent,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from "@/components/ui/sheet";
import StoreLayout from "@/layouts/StoreLayout.vue";
import { cleanFilters, isOnSale } from "@/lib/filters";
import { formatPrice } from "@/lib/format";
import { index as productsIndex } from "@/routes/products";
import type {
    Filters,
    Paginated,
    ProductSummary,
    Sidebar,
} from "@/types/store";
import Pagination from "@/components/store/Pagination.vue";

defineOptions({ layout: StoreLayout }); // wraps the page in the header and footer

const props = defineProps<{
    products: Paginated<ProductSummary>;
    filters: Filters;
    sidebar: Sidebar;
}>();

const processing = ref(false); // true while a new page of results is loading
const filtersOpen = ref(false); // is the mobile filter drawer open?

type Query = NonNullable<Parameters<typeof router.get>[1]>;

// THE ONE FUNCTION THAT CHANGES THE URL. Every filter, chip, and sort option ends up here.
function apply(next: Filters) {
    router.get(productsIndex().url, cleanFilters(next) as Query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        only: ["products", "filters"],
        onStart: () => (processing.value = true),
        onFinish: () => (processing.value = false),
    });
}

// SORT
const sortOptions = [
    { value: "newest", label: "Newest" },
    { value: "best_selling", label: "Best selling" },
    { value: "price_asc", label: "Price: low to high" },
    { value: "price_desc", label: "Price: high to low" },
];

const currentSort = computed(() => props.filters.sort ?? "newest");

function setSort(value: unknown) {
    apply({ ...props.filters, sort: String(value) });
}

// Remove everything except the sort order.
function clearAll() {
    apply({ sort: props.filters.sort });
}

function categoryName(slug: string): string {
    for (const parent of props.sidebar.categories) {
        if (parent.slug === slug) return parent.name;
        const child = parent.children.find((c) => c.slug === slug);
        if (child) return child.name;
    }
    return slug;
}

const title = computed(() => {
    if (props.filters.category) return categoryName(props.filters.category);
    if (isOnSale(props.filters.on_sale)) return "Sale";
    return "All products";
});

function attributeLabel(attributeSlug: string, valueSlug: string): string {
    const group = props.sidebar.attributes.find(
        (a) => a.slug === attributeSlug,
    );
    return group?.values.find((v) => v.slug === valueSlug)?.value ?? valueSlug;
}

const chips = computed(() => {
    const f = props.filters;
    const list: { key: string; label: string; next: Filters }[] = [];

    if (f.category) {
        list.push({
            key: "category",
            label: categoryName(f.category),
            next: { ...f, category: undefined },
        });
    }

    for (const [attributeSlug, values] of Object.entries(f.attr ?? {})) {
        for (const valueSlug of values) {
            list.push({
                key: `attr-${attributeSlug}-${valueSlug}`,
                label: attributeLabel(attributeSlug, valueSlug),
                next: {
                    ...f,
                    attr: {
                        ...f.attr,
                        [attributeSlug]: values.filter((v) => v !== valueSlug),
                    },
                },
            });
        }
    }

    for (const color of f.color ?? []) {
        list.push({
            key: `color-${color}`,
            label: color,
            next: { ...f, color: (f.color ?? []).filter((c) => c !== color) },
        });
    }

    for (const size of f.size ?? []) {
        list.push({
            key: `size-${size}`,
            label: `Size ${size}`,
            next: { ...f, size: (f.size ?? []).filter((s) => s !== size) },
        });
    }

    const min =
        f.min_price !== undefined && f.min_price !== ""
            ? Number(f.min_price)
            : null;
    const max =
        f.max_price !== undefined && f.max_price !== ""
            ? Number(f.max_price)
            : null;
    if (min !== null || max !== null) {
        const label =
            min !== null && max !== null
                ? `${formatPrice(min)} – ${formatPrice(max)}`
                : min !== null
                  ? `From ${formatPrice(min)}`
                  : `Up to ${formatPrice(max as number)}`;
        list.push({
            key: "price",
            label,
            next: { ...f, min_price: undefined, max_price: undefined },
        });
    }

    if (isOnSale(f.on_sale)) {
        list.push({
            key: "sale",
            label: "On sale",
            next: { ...f, on_sale: undefined },
        });
    }

    return list;
});
</script>

<template>
    <Head :title="title" />

    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <!-- Top bar: title and count on the left, mobile filter button and sort on the right -->
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">
                    {{ title }}
                </h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    {{ products.total }}
                    {{ products.total === 1 ? "product" : "products" }}
                </p>
            </div>

            <div class="flex items-center gap-2">
                <!-- The drawer button only exists below "lg"; the sidebar covers bigger screens -->
                <Sheet v-model:open="filtersOpen">
                    <SheetTrigger as-child>
                        <Button variant="outline" class="lg:hidden">
                            <SlidersHorizontal class="size-4" />
                            Filters
                            <span
                                v-if="chips.length"
                                class="rounded-full bg-primary px-1.5 text-xs text-primary-foreground"
                            >
                                {{ chips.length }}
                            </span>
                        </Button>
                    </SheetTrigger>
                    <SheetContent side="left" class="w-80 overflow-y-auto">
                        <SheetHeader>
                            <SheetTitle>Filters</SheetTitle>
                        </SheetHeader>
                        <div class="px-4 pb-8">
                            <ProductFilters
                                :sidebar="sidebar"
                                :filters="filters"
                                @change="apply"
                            />
                        </div>
                    </SheetContent>
                </Sheet>

                <Select
                    :model-value="currentSort"
                    @update:model-value="setSort"
                >
                    <SelectTrigger class="w-48">
                        <SelectValue placeholder="Sort by" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem
                            v-for="option in sortOptions"
                            :key="option.value"
                            :value="option.value"
                        >
                            {{ option.label }}
                        </SelectItem>
                    </SelectContent>
                </Select>
            </div>
        </div>

        <!-- Active filter chips -->
        <div v-if="chips.length" class="mt-4 flex flex-wrap items-center gap-2">
            <button
                v-for="chip in chips"
                :key="chip.key"
                type="button"
                class="inline-flex items-center gap-1 rounded-full border border-border bg-card px-3 py-1 text-xs hover:bg-accent"
                @click="apply(chip.next)"
            >
                {{ chip.label }}
                <X class="size-3" />
            </button>
            <button
                type="button"
                class="text-xs text-muted-foreground underline hover:text-foreground"
                @click="clearAll"
            >
                Clear all
            </button>
        </div>

        <div class="mt-8 flex gap-10">
            <!-- Desktop sidebar: hidden below "lg", sticky so it follows the scroll -->
            <aside class="hidden w-60 shrink-0 lg:block">
                <div
                    class="sticky top-24 max-h-[calc(100vh-7rem)] overflow-y-auto pb-6 pr-2"
                >
                    <ProductFilters
                        :sidebar="sidebar"
                        :filters="filters"
                        @change="apply"
                    />
                </div>
            </aside>

            <div class="min-w-0 flex-1">
                <!-- Results grid, dimmed while loading -->
                <div
                    v-if="products.data.length"
                    class="grid grid-cols-2 gap-x-4 gap-y-8 transition-opacity sm:gap-x-6 md:grid-cols-3"
                    :class="processing ? 'opacity-50' : 'opacity-100'"
                >
                    <ProductCard
                        v-for="product in products.data"
                        :key="product.id"
                        :product="product"
                    />
                </div>

                <!-- Empty state -->
                <div
                    v-else
                    class="rounded-lg border border-dashed border-border py-20 text-center"
                >
                    <p class="text-lg font-medium">
                        No products match your filters
                    </p>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Try removing a filter or two.
                    </p>
                    <Button class="mt-6" @click="clearAll"
                        >Clear all filters</Button
                    >
                </div>

                <Pagination :paginator="products" />
            </div>
        </div>
    </div>
</template>
