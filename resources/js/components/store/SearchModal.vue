<script setup lang="ts">
import { Link, router } from "@inertiajs/vue3";
import { ArrowRight, Loader2, Search, Sparkles, Tag, X } from "@lucide/vue";
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from "vue";
import { Badge } from "@/components/ui/badge";
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from "@/components/ui/dialog";
import { index as productsIndex } from "@/routes/products";
import {
    index as searchIndex,
    suggest as searchSuggest,
} from "@/routes/search";
import type { SearchResult } from "@/types/store";
import { formatPrice } from "@/lib/format";

const open = defineModel<boolean>("open", { default: false });

const inputRef = ref<HTMLInputElement | null>(null);
const query = ref("");
const loading = ref(false);
const results = ref<SearchResult[]>([]);
const categories = ref<{ id: number; name: string; slug: string }[]>([]);
const total = ref(0);
const activeIndex = ref(-1);

const quickTerms = ["Jeans", "Cotton", "Jacket", "Linen"];

let debounceTimer: ReturnType<typeof setTimeout> | null = null;
let abortController: AbortController | null = null;

// Global Cmd+K / Ctrl+K shortcut
function onGlobalKeydown(e: KeyboardEvent) {
    if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === "k") {
        e.preventDefault();
        open.value = !open.value;
    }
}

onMounted(() => window.addEventListener("keydown", onGlobalKeydown));
onBeforeUnmount(() => {
    window.removeEventListener("keydown", onGlobalKeydown);
    if (debounceTimer) clearTimeout(debounceTimer);
    abortController?.abort();
});

watch(open, async (isOpen) => {
    if (isOpen) {
        await nextTick();
        inputRef.value?.focus();
    } else {
        activeIndex.value = -1;
    }
});

watch(query, (val) => {
    const trimmed = val.trim();
    activeIndex.value = -1;

    if (debounceTimer) clearTimeout(debounceTimer);
    abortController?.abort();

    if (!trimmed) {
        results.value = [];
        categories.value = [];
        total.value = 0;
        loading.value = false;
        return;
    }

    loading.value = true;
    debounceTimer = setTimeout(() => fetchSuggestions(trimmed), 250);
});

async function fetchSuggestions(term: string) {
    abortController = new AbortController();

    try {
        const url = `${searchSuggest().url}?q=${encodeURIComponent(term)}`;
        const res = await fetch(url, {
            headers: { Accept: "application/json" },
            signal: abortController.signal,
        });

        if (!res.ok) return;

        const data = await res.json();
        results.value = data.products ?? [];
        categories.value = data.categories ?? [];
        total.value = data.total ?? 0;
    } catch (err: unknown) {
        if ((err as Error)?.name !== "AbortError") {
            results.value = [];
        }
    } finally {
        loading.value = false;
    }
}

function goToFullResults() {
    const text = query.value.trim();
    open.value = false;
    router.get(searchIndex().url, text ? { q: text } : {});
}

function selectProduct(product: SearchResult) {
    if (!product.url) return;
    open.value = false;
    router.visit(product.url);
}

function onInputKeydown(e: KeyboardEvent) {
    const navigable = results.value.filter((p) => Boolean(p.url));

    if (e.key === "ArrowDown") {
        e.preventDefault();
        if (!navigable.length) return;
        activeIndex.value = (activeIndex.value + 1) % navigable.length;
    } else if (e.key === "ArrowUp") {
        e.preventDefault();
        if (!navigable.length) return;
        activeIndex.value =
            (activeIndex.value - 1 + navigable.length) % navigable.length;
    } else if (e.key === "Enter") {
        e.preventDefault();
        if (activeIndex.value >= 0 && navigable[activeIndex.value]) {
            selectProduct(navigable[activeIndex.value]);
        } else {
            goToFullResults();
        }
    }
}

function clearQuery() {
    query.value = "";
    inputRef.value?.focus();
}

function availabilityLabel(status: SearchResult["availability"]) {
    switch (status) {
        case "out_of_stock":
            return "Out of stock";
        case "out_of_season":
            return "Out of season";
        case "hidden":
            return "Hidden";
        default:
            return null;
    }
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent
            class="gap-0 overflow-hidden p-0 sm:max-w-2xl [&>button]:hidden"
        >
            <DialogTitle class="sr-only">Search products</DialogTitle>
            <DialogDescription class="sr-only">
                Search by product name, category, or fabric in real time.
            </DialogDescription>

            <!-- Top Search Input -->
            <div class="flex items-center border-b border-border px-4">
                <Loader2
                    v-if="loading"
                    class="size-4 shrink-0 animate-spin text-muted-foreground"
                />
                <Search v-else class="size-4 shrink-0 text-muted-foreground" />

                <input
                    ref="inputRef"
                    v-model="query"
                    type="text"
                    placeholder="Search by name, category, or fabric..."
                    aria-label="Search products"
                    class="h-13 w-full bg-transparent px-3 text-sm outline-none placeholder:text-muted-foreground"
                    @keydown="onInputKeydown"
                />

                <button
                    v-if="query"
                    type="button"
                    aria-label="Clear search"
                    class="mr-1 rounded-md p-1 text-muted-foreground hover:bg-accent hover:text-foreground"
                    @click="clearQuery"
                >
                    <X class="size-4" />
                </button>

                <button
                    type="button"
                    class="rounded border border-border px-1.5 py-0.5 text-[11px] font-medium text-muted-foreground hover:text-foreground"
                    @click="open = false"
                >
                    ESC
                </button>
            </div>

            <!-- Body -->
            <div class="max-h-[65vh] overflow-y-auto p-3">
                <!-- Empty State: Quick Suggestions -->
                <div v-if="!query.trim()" class="px-2 py-4">
                    <p
                        class="flex items-center gap-1.5 text-xs font-medium uppercase tracking-wider text-muted-foreground"
                    >
                        <Sparkles class="size-3.5" />
                        Popular searches
                    </p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <button
                            v-for="suggestion in quickTerms"
                            :key="suggestion"
                            type="button"
                            class="rounded-full border border-border bg-secondary/40 px-3 py-1.5 text-xs font-medium transition-colors hover:bg-accent"
                            @click="query = suggestion"
                        >
                            {{ suggestion }}
                        </button>
                    </div>
                </div>

                <!-- Loading Skeleton -->
                <div
                    v-else-if="loading && !results.length"
                    class="space-y-2 p-2"
                >
                    <div
                        v-for="n in 4"
                        :key="n"
                        class="flex items-center gap-3 rounded-lg p-2"
                    >
                        <div
                            class="size-12 animate-pulse rounded-md bg-muted"
                        />
                        <div class="flex-1 space-y-2">
                            <div
                                class="h-3.5 w-2/5 animate-pulse rounded bg-muted"
                            />
                            <div
                                class="h-3 w-1/4 animate-pulse rounded bg-muted"
                            />
                        </div>
                    </div>
                </div>

                <!-- Results -->
                <div
                    v-else-if="results.length || categories.length"
                    class="space-y-4"
                >
                    <!-- Matching Categories -->
                    <div v-if="categories.length" class="px-1">
                        <p
                            class="mb-1.5 px-2 text-[11px] font-medium uppercase tracking-wider text-muted-foreground"
                        >
                            Categories
                        </p>
                        <div class="flex flex-wrap gap-1.5 px-2">
                            <Link
                                v-for="cat in categories"
                                :key="cat.id"
                                :href="
                                    productsIndex({
                                        query: { category: cat.slug },
                                    })
                                "
                                class="inline-flex items-center gap-1.5 rounded-md border border-border px-2.5 py-1 text-xs font-medium transition-colors hover:bg-accent"
                                @click="open = false"
                            >
                                <Tag class="size-3 text-muted-foreground" />
                                {{ cat.name }}
                            </Link>
                        </div>
                    </div>

                    <!-- Matching Products -->
                    <div v-if="results.length">
                        <p
                            class="mb-1 px-3 text-[11px] font-medium uppercase tracking-wider text-muted-foreground"
                        >
                            Products
                        </p>
                        <ul class="space-y-1">
                            <li
                                v-for="(product, idx) in results"
                                :key="product.id"
                            >
                                <button
                                    type="button"
                                    :disabled="!product.url"
                                    class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left transition-colors"
                                    :class="[
                                        product.url
                                            ? 'hover:bg-accent'
                                            : 'cursor-not-allowed opacity-60',
                                        activeIndex === idx ? 'bg-accent' : '',
                                    ]"
                                    @mouseenter="activeIndex = idx"
                                    @click="selectProduct(product)"
                                >
                                    <img
                                        v-if="product.image"
                                        :src="product.image"
                                        :alt="product.name"
                                        class="size-12 shrink-0 rounded-md border border-border object-cover"
                                    />
                                    <div
                                        v-else
                                        class="flex size-12 shrink-0 items-center justify-center rounded-md border border-border bg-muted text-xs text-muted-foreground"
                                    >
                                        No img
                                    </div>

                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-2">
                                            <p
                                                class="truncate text-sm font-medium"
                                            >
                                                {{ product.name }}
                                            </p>
                                            <Badge
                                                v-if="
                                                    availabilityLabel(
                                                        product.availability,
                                                    )
                                                "
                                                variant="secondary"
                                                class="shrink-0 text-[10px]"
                                            >
                                                {{
                                                    availabilityLabel(
                                                        product.availability,
                                                    )
                                                }}
                                            </Badge>
                                        </div>
                                        <p
                                            v-if="product.category"
                                            class="truncate text-xs text-muted-foreground"
                                        >
                                            {{ product.category }}
                                        </p>
                                    </div>

                                    <div
                                        class="shrink-0 text-right text-sm font-semibold"
                                    >
                                        <span
                                            v-if="product.on_sale"
                                            class="mr-1.5 text-xs font-normal text-muted-foreground line-through"
                                        >
                                            {{
                                                formatPrice(product.base_price)
                                            }}
                                        </span>
                                        <span>{{
                                            formatPrice(product.final_price)
                                        }}</span>
                                    </div>
                                </button>
                            </li>
                        </ul>
                    </div>
                </div>

                <!-- No Matches -->
                <div
                    v-else
                    class="px-4 py-12 text-center text-sm text-muted-foreground"
                >
                    No products match "<span
                        class="font-medium text-foreground"
                        >{{ query.trim() }}</span
                    >". Try a shorter keyword like "jeans" or "cotton".
                </div>
            </div>

            <!-- Footer -->
            <div
                v-if="query.trim() && total > 0"
                class="border-t border-border bg-muted/30 px-4 py-2.5"
            >
                <button
                    type="button"
                    class="flex w-full items-center justify-between text-xs font-medium text-foreground hover:underline"
                    @click="goToFullResults"
                >
                    <span>
                        View all {{ total }}
                        {{ total === 1 ? "result" : "results" }} for "{{
                            query.trim()
                        }}"
                    </span>
                    <ArrowRight class="size-3.5" />
                </button>
            </div>
        </DialogContent>
    </Dialog>
</template>
