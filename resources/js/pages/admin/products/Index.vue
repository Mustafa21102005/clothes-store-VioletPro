<script setup lang="ts">
import { Head, Link, router } from "@inertiajs/vue3";
import { ExternalLink, Search, Shirt, Plus } from "@lucide/vue";
import { useDebounceFn } from "@vueuse/core";
import { computed, ref, watch } from "vue";
import { toast } from "vue-sonner";
import { updateFlags } from "@/actions/App/Http/Controllers/Admin/ProductController";
import ToggleSwitch from "@/components/admin/ToggleSwitch.vue";
import Pagination from "@/components/store/Pagination.vue";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from "@/components/ui/dialog";
import { Input } from "@/components/ui/input";
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from "@/components/ui/select";
import AdminLayout from "@/layouts/AdminLayout.vue";
import { formatPrice } from "@/lib/format";
import {
    create as productCreate,
    edit as productEdit,
    index as adminProducts,
} from "@/routes/admin/products";
import { show } from "@/routes/products";
import type { AdminProduct, AdminProductFilters } from "@/types/admin";
import type { Paginated } from "@/types/store";

defineOptions({ layout: AdminLayout });

const props = defineProps<{
    products: Paginated<AdminProduct>;
    filters: AdminProductFilters;
    categories: { slug: string; label: string }[];
}>();

// "all" stands for "no filter", because a select item can't have an empty value.
const ALL = "all";

const search = ref(props.filters.search ?? "");

type Query = NonNullable<Parameters<typeof router.get>[1]>;

// Every filter change ends up here: build the address, and ask the server for the new list.
function apply(next: AdminProductFilters) {
    const query: Record<string, string> = {};

    if (next.search) query.search = next.search;
    if (next.category) query.category = next.category;
    if (next.status) query.status = next.status;

    router.get(adminProducts().url, query as Query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        only: ["products", "filters"], // the category list never changes, so don't ask for it again
    });
}

// Typing in the search box waits until you stop typing for 400 ms, so we don't search on every key.
const applySearch = useDebounceFn(
    () => apply({ ...props.filters, search: search.value }),
    400,
);
watch(search, applySearch);

function setFilter(key: "category" | "status", value: unknown) {
    apply({
        ...props.filters,
        [key]: value === ALL ? undefined : String(value),
    });
}

const statusOptions = [
    { value: ALL, label: "All products" },
    { value: "best_sellers", label: "Best sellers" },
    { value: "on_sale", label: "On sale" },
    { value: "hidden", label: "Hidden" },
];

// THE SWITCHES. "pending" remembers which one is being saved, as "productId:field".
const pending = ref<string | null>(null);

type Field = "is_best_seller" | "is_active";

// This really saves the change. It now runs only AFTER the admin confirmed in the dialog below.
function toggle(product: AdminProduct, field: Field, value: boolean) {
    pending.value = `${product.id}:${field}`;

    router.patch(
        updateFlags.url(product.id),
        { [field]: value },
        {
            preserveScroll: true,
            preserveState: true,
            onFinish: () => (pending.value = null),
            onSuccess: () =>
                toast.success(
                    field === "is_best_seller"
                        ? `${product.name} ${value ? "is now" : "is no longer"} a best seller`
                        : `${product.name} is now ${value ? "visible" : "hidden"}`,
                ),
            onError: (errors) =>
                toast.error(
                    errors.is_active ??
                        errors.is_best_seller ??
                        "Could not save the change.",
                ),
        },
    );
}

const isPending = (product: AdminProduct, field: string) =>
    pending.value === `${product.id}:${field}`;

// CONFIRMATION. Clicking a switch does NOT change anything yet: it only remembers what was asked
// and opens the dialog. The switch is controlled by the product's real value, so it stays where it
// was until the server saves the change (and if the admin cancels, nothing moves).
type Change = { product: AdminProduct; field: Field; value: boolean };

const change = ref<Change | null>(null); // what the admin asked for
const confirmOpen = ref(false);
// `change` is kept when the dialog closes (only `confirmOpen` goes false), so the text doesn't
// go blank during the closing animation.

// A product can only be a best seller if it has at least one photo (the homepage shows its photo).
// So turning "Best seller" ON for a product without photos shows this alert instead of the confirmation.
// (The server checks the same rule, so this alert is only the friendly version of it.)
const noPhotosProduct = ref<AdminProduct | null>(null); // kept after closing, so the text doesn't go blank while it fades
const noPhotosOpen = ref(false);

function askToggle(product: AdminProduct, field: Field, value: boolean) {
    if (field === "is_best_seller" && value && !product.has_images) {
        noPhotosProduct.value = product;
        noPhotosOpen.value = true;

        return; // nothing to confirm: this change is not allowed yet
    }

    change.value = { product, field, value };
    confirmOpen.value = true;
}

// The words in the dialog depend on WHICH switch it was and whether it is turning ON or OFF.
const dialogText = computed(() => {
    const current = change.value;

    if (!current) {
        return { title: "", description: "", button: "", destructive: false };
    }

    const { product, field, value } = current;

    if (field === "is_best_seller") {
        return value
            ? {
                  title: `Make "${product.name}" a best seller?`,
                  description:
                      "It will be shown in the Best sellers section of the homepage.",
                  button: "Yes, add it",
                  destructive: false,
              }
            : {
                  title: `Remove "${product.name}" from the best sellers?`,
                  description:
                      "It will no longer be shown in the Best sellers section of the homepage. It stays in the store.",
                  button: "Yes, remove it",
                  destructive: false,
              };
    }

    return value
        ? {
              title: `Show "${product.name}" in the store?`,
              description:
                  "Customers will be able to see and buy it, as long as its season is switched on.",
              button: "Yes, show it",
              destructive: false,
          }
        : {
              title: `Hide "${product.name}" from the store?`,
              description:
                  "Customers will no longer see it or be able to buy it. You can show it again at any time.",
              button: "Yes, hide it",
              destructive: true, // hiding a product is the riskier one, so its button is red
          };
});

function confirmChange() {
    if (!change.value) return;

    const { product, field, value } = change.value;

    confirmOpen.value = false;
    toggle(product, field, value);
}
</script>

<template>
    <Head title="Products" />

    <div class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">Products</h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    {{ products.total }}
                    {{ products.total === 1 ? "product" : "products" }}. Choose
                    the best sellers and what the store shows.
                </p>
            </div>
            <Button as-child>
                <Link :href="productCreate()">
                    <Plus class="size-4" />
                    New product
                </Link>
            </Button>
        </div>

        <!-- FILTERS -->
        <div class="flex flex-wrap gap-3">
            <div class="relative w-full sm:w-72">
                <Search
                    class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground"
                />
                <Input
                    v-model="search"
                    placeholder="Search by name"
                    class="pl-9"
                />
            </div>

            <Select
                :model-value="filters.category ?? ALL"
                @update:model-value="(value) => setFilter('category', value)"
            >
                <SelectTrigger class="w-48"
                    ><SelectValue placeholder="Category"
                /></SelectTrigger>
                <SelectContent>
                    <SelectItem :value="ALL">All categories</SelectItem>
                    <SelectItem
                        v-for="category in categories"
                        :key="category.slug"
                        :value="category.slug"
                        >{{ category.label }}</SelectItem
                    >
                </SelectContent>
            </Select>

            <Select
                :model-value="filters.status ?? ALL"
                @update:model-value="(value) => setFilter('status', value)"
            >
                <SelectTrigger class="w-44"
                    ><SelectValue placeholder="Show"
                /></SelectTrigger>
                <SelectContent>
                    <SelectItem
                        v-for="option in statusOptions"
                        :key="option.value"
                        :value="option.value"
                        >{{ option.label }}</SelectItem
                    >
                </SelectContent>
            </Select>
        </div>

        <!-- THE TABLE (scrolls sideways on small screens instead of breaking the page) -->
        <div class="overflow-x-auto rounded-xl border border-border bg-card">
            <table class="w-full min-w-4xl text-sm">
                <thead>
                    <tr
                        class="border-b border-border text-left text-xs uppercase tracking-wider text-muted-foreground"
                    >
                        <th class="px-4 py-3 font-medium">Product</th>
                        <th class="px-4 py-3 font-medium">Price</th>
                        <th class="px-4 py-3 font-medium">Stock</th>
                        <th class="px-4 py-3 text-center font-medium">
                            Best seller
                        </th>
                        <th class="px-4 py-3 text-center font-medium">
                            Visible
                        </th>
                        <th class="px-4 py-3" />
                    </tr>
                </thead>

                <tbody>
                    <tr
                        v-for="product in products.data"
                        :key="product.id"
                        class="border-b border-border/60 last:border-0"
                    >
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                <div
                                    class="h-13 w-10 shrink-0 overflow-hidden rounded-md bg-muted"
                                >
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
                                        <Shirt class="size-4 opacity-40" />
                                    </div>
                                </div>
                                <div class="min-w-0">
                                    <p class="truncate font-medium">
                                        {{ product.name }}
                                    </p>
                                    <p class="text-xs text-muted-foreground">
                                        {{ product.category }} &middot;
                                        {{ product.colors_count }}
                                        {{
                                            product.colors_count === 1
                                                ? "color"
                                                : "colors"
                                        }}
                                    </p>
                                    <Badge
                                        v-if="!product.is_active"
                                        variant="secondary"
                                        class="mt-1"
                                        >Hidden</Badge
                                    >
                                    <Badge
                                        v-else-if="product.hidden_by_season"
                                        variant="secondary"
                                        class="mt-1"
                                    >
                                        Hidden by season
                                    </Badge>
                                    <Badge
                                        v-if="!product.has_images"
                                        variant="outline"
                                        class="mt-1 ml-1"
                                    >
                                        No photos
                                    </Badge>
                                </div>
                            </div>
                        </td>

                        <td class="px-4 py-3">
                            <span class="font-medium">{{
                                formatPrice(
                                    product.discount_price ??
                                        product.base_price,
                                )
                            }}</span>
                            <span
                                v-if="product.discount_price !== null"
                                class="ml-1 text-xs text-muted-foreground line-through"
                                >{{ formatPrice(product.base_price) }}</span
                            >
                        </td>

                        <td
                            class="px-4 py-3"
                            :class="
                                product.stock_total === 0
                                    ? 'text-destructive'
                                    : ''
                            "
                        >
                            {{ product.stock_total }}
                        </td>

                        <td class="px-4 py-3 text-center">
                            <ToggleSwitch
                                :model-value="product.is_best_seller"
                                :label="`${product.name} is a best seller`"
                                :disabled="isPending(product, 'is_best_seller')"
                                @update:model-value="
                                    (value) =>
                                        askToggle(
                                            product,
                                            'is_best_seller',
                                            value,
                                        )
                                "
                            />
                        </td>

                        <td class="px-4 py-3 text-center">
                            <ToggleSwitch
                                :model-value="product.is_active"
                                :label="`${product.name} is visible in the store`"
                                :disabled="isPending(product, 'is_active')"
                                @update:model-value="
                                    (value) =>
                                        askToggle(product, 'is_active', value)
                                "
                            />
                        </td>

                        <td class="px-4 py-3 text-right">
                            <Button variant="ghost" size="sm" as-child>
                                <Link :href="productEdit(product.id)"
                                    >Edit</Link
                                >
                            </Button>
                            <!-- Opens the real store page in a new tab, to see what customers see -->
                            <Button variant="ghost" size="sm" as-child>
                                <Link
                                    :href="show(product.slug)"
                                    target="_blank"
                                >
                                    View
                                    <ExternalLink class="size-3.5" />
                                </Link>
                            </Button>
                        </td>
                    </tr>

                    <tr v-if="products.data.length === 0">
                        <td
                            colspan="6"
                            class="px-4 py-16 text-center text-muted-foreground"
                        >
                            No products match these filters.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Pagination :paginator="products" />
    </div>

    <!-- CONFIRMATION: one dialog for both switches. Cancel (or Escape, or a click outside) changes nothing. -->
    <Dialog v-model:open="confirmOpen">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>{{ dialogText.title }}</DialogTitle>
                <DialogDescription>
                    {{ dialogText.description }}
                </DialogDescription>
            </DialogHeader>
            <DialogFooter>
                <Button variant="outline" @click="confirmOpen = false">
                    Cancel
                </Button>
                <Button
                    :variant="
                        dialogText.destructive ? 'destructive' : 'default'
                    "
                    @click="confirmChange"
                >
                    {{ dialogText.button }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
    <!-- ALERT: a product needs a photo before it can be a best seller -->
    <Dialog v-model:open="noPhotosOpen">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Add a photo first</DialogTitle>
                <DialogDescription>
                    "{{ noPhotosProduct?.name }}" has no photos yet. A product
                    needs at least one photo before it can be a best seller,
                    because the homepage shows it with its photo.
                </DialogDescription>
            </DialogHeader>
            <DialogFooter>
                <Button variant="outline" @click="noPhotosOpen = false">
                    Not now
                </Button>
                <Button v-if="noPhotosProduct" as-child>
                    <Link :href="productEdit(noPhotosProduct.id)">
                        Add photos
                    </Link>
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
