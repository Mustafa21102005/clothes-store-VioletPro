<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { Search } from "@lucide/vue";
import { useDebounceFn } from "@vueuse/core";
import { ref, watch } from "vue";
import { Input } from "@/components/ui/input";
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from "@/components/ui/select";
import type { AdminReviewFilters } from "@/types/admin";

// Used by BOTH review pages: the only differences are the address to reload and the search hint.
const props = defineProps<{
    url: string; // the page's own address, e.g. "/admin/reviews"
    filters: AdminReviewFilters;
    counts: Record<string, number>; // { all, visible, hidden }
    placeholder: string;
}>();

const ALL = "all"; // stands for "no filter" in the rating select, which can't hold an empty value

const tabs = [
    { value: "", label: "All", key: "all" },
    { value: "visible", label: "Visible", key: "visible" },
    { value: "hidden", label: "Hidden", key: "hidden" },
];

const search = ref(props.filters.search ?? "");

type Query = NonNullable<Parameters<typeof router.get>[1]>;

// Every filter change ends up here: build the address without empty values and ask the server.
function apply(next: AdminReviewFilters) {
    const query: Record<string, string> = {};

    if (next.status) query.status = next.status;
    if (next.rating) query.rating = String(next.rating);
    if (next.search) query.search = next.search;

    router.get(props.url, query as Query, {
        preserveState: true, // keep the typed text in the search box
        preserveScroll: true,
        replace: true, // don't fill the browser history with every keystroke
        only: ["reviews", "testimonials", "filters", "counts"], // each page has one of the first two
    });
}

// Wait 400ms after the last keystroke before asking the server.
const applySearch = useDebounceFn(
    () => apply({ ...props.filters, search: search.value }),
    400,
);
watch(search, applySearch);

function setRating(value: unknown) {
    apply({
        ...props.filters,
        rating: value === ALL ? undefined : String(value),
    });
}
</script>

<template>
    <div class="space-y-4">
        <!-- STATUS PILLS with counts -->
        <div class="flex flex-wrap gap-2">
            <button
                v-for="tab in tabs"
                :key="tab.key"
                type="button"
                class="inline-flex items-center gap-2 rounded-full border px-4 py-1.5 text-sm transition-colors"
                :class="
                    (filters.status ?? '') === tab.value
                        ? 'border-primary bg-primary text-primary-foreground'
                        : 'border-border hover:bg-accent'
                "
                @click="apply({ ...filters, status: tab.value })"
            >
                {{ tab.label }}
                <span class="text-xs opacity-70">{{ counts[tab.key] }}</span>
            </button>
        </div>

        <!-- SEARCH AND RATING -->
        <div class="flex flex-nowrap items-center gap-3">
            <div class="relative w-full sm:w-80">
                <Search
                    class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground"
                />
                <Input
                    v-model="search"
                    :placeholder="placeholder"
                    class="pl-9"
                />
            </div>

            <Select
                :model-value="String(filters.rating ?? ALL)"
                @update:model-value="setRating"
            >
                <SelectTrigger class="w-44">
                    <SelectValue placeholder="Rating" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem :value="ALL">All ratings</SelectItem>
                    <SelectItem value="5">5 stars</SelectItem>
                    <SelectItem value="4">4 stars</SelectItem>
                    <SelectItem value="3">3 stars</SelectItem>
                    <SelectItem value="2">2 stars</SelectItem>
                    <SelectItem value="1">1 star</SelectItem>
                </SelectContent>
            </Select>
        </div>
    </div>
</template>
