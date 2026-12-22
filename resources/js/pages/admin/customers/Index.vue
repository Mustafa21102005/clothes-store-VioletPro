<script setup lang="ts">
import { Head, Link, router } from "@inertiajs/vue3";
import { Search } from "@lucide/vue";
import { useDebounceFn } from "@vueuse/core";
import { ref, watch } from "vue";
import {
    index,
    show,
} from "@/actions/App/Http/Controllers/Admin/CustomerController";
import Pagination from "@/components/store/Pagination.vue";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from "@/components/ui/select";
import AdminLayout from "@/layouts/AdminLayout.vue";
import { money } from "@/lib/adminOrders";
import type {
    AdminCustomerFilters,
    AdminCustomerPage,
    AdminCustomerStats,
} from "@/types/admin";

defineOptions({ layout: AdminLayout });

const props = defineProps<{
    customers: AdminCustomerPage;
    filters: AdminCustomerFilters;
    stats: AdminCustomerStats; // over every customer, not just this page
}>();

// The "who" tabs. "" means no filter (everyone). The values match what CustomerFilterRequest accepts.
const tabs = [
    { value: "", label: "All" },
    { value: "with", label: "Has ordered" },
    { value: "none", label: "No orders yet" },
];

const sorts = [
    { value: "newest", label: "Newest first" },
    { value: "oldest", label: "Oldest first" },
    { value: "name", label: "Name A to Z" },
    { value: "orders", label: "Most orders" },
    { value: "spent", label: "Highest spend" },
];

// A local copy of the search text so typing feels instant.
const search = ref(props.filters.search ?? "");

type Query = NonNullable<Parameters<typeof router.get>[1]>;

// Reloads the list. A tab or the sort menu passes its own value; everything else keeps the current one.
// "??" only falls back when the value is undefined, so an empty "" (the All tab) is kept as "no filter".
function applyNow(extra: { orders?: string; sort?: string } = {}) {
    const query: Record<string, string> = {};

    const orders = extra.orders ?? props.filters.orders ?? "";
    const sort = extra.sort ?? props.filters.sort ?? "";

    if (search.value.trim()) query.search = search.value.trim();
    if (orders) query.orders = orders;
    if (sort && sort !== "newest") query.sort = sort; // "newest" is the default, so it stays out of the address

    // No "page" in the address: a new filter always starts again from page 1.
    router.get(index.url(), query as Query, {
        preserveState: true, // keep the typed text in the box
        preserveScroll: true,
        replace: true,
    });
}

// Wait 400ms after the last keystroke before asking the server.
const applySearch = useDebounceFn(() => applyNow(), 400);
watch(search, applySearch);

// ISO dates arrive from the server. Show them in the store's time zone.
const formatDate = (iso: string): string =>
    new Date(iso).toLocaleDateString("en-US", {
        dateStyle: "medium",
        timeZone: "Asia/Riyadh",
    });
</script>

<template>
    <Head title="Customers" />

    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Customers</h1>
            <p class="mt-1 max-w-xl text-sm text-muted-foreground">
                Everyone who registered on the store. Open a customer to see
                their orders, addresses and coupons.
            </p>
        </div>

        <!-- THE NUMBERS -->
        <div class="grid grid-cols-3 gap-3 sm:max-w-lg">
            <div class="rounded-xl border border-border bg-card px-4 py-3">
                <p class="text-2xl font-semibold">{{ stats.total }}</p>
                <p class="text-xs text-muted-foreground">Customers</p>
            </div>
            <div class="rounded-xl border border-border bg-card px-4 py-3">
                <p class="text-2xl font-semibold">{{ stats.new_30 }}</p>
                <p class="text-xs text-muted-foreground">New in 30 days</p>
            </div>
            <div class="rounded-xl border border-border bg-card px-4 py-3">
                <p class="text-2xl font-semibold">{{ stats.buyers }}</p>
                <p class="text-xs text-muted-foreground">Have ordered</p>
            </div>
        </div>

        <!-- TABS: the active one is a solid button, the others are outlined -->
        <div class="flex flex-wrap gap-2">
            <Button
                v-for="tab in tabs"
                :key="tab.value"
                size="sm"
                :variant="
                    (filters.orders ?? '') === tab.value ? 'default' : 'outline'
                "
                @click="applyNow({ orders: tab.value })"
            >
                {{ tab.label }}
            </Button>
        </div>

        <!-- SEARCH + SORT -->
        <div class="flex flex-wrap items-center gap-3">
            <div class="relative w-full sm:w-80">
                <Search
                    class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground"
                />
                <Input
                    v-model="search"
                    placeholder="Search by name, email or phone"
                    class="pl-9"
                />
            </div>

            <Select
                :model-value="filters.sort ?? 'newest'"
                @update:model-value="
                    (value) => applyNow({ sort: String(value) })
                "
            >
                <SelectTrigger class="w-full sm:w-48">
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem
                        v-for="option in sorts"
                        :key="option.value"
                        :value="option.value"
                    >
                        {{ option.label }}
                    </SelectItem>
                </SelectContent>
            </Select>
        </div>

        <!-- THE TABLE. overflow-x-auto lets it scroll sideways on small screens. -->
        <div class="overflow-x-auto rounded-xl border border-border bg-card">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-border text-muted-foreground">
                    <tr>
                        <th class="px-4 py-3 font-medium">Customer</th>
                        <th class="px-4 py-3 font-medium">Phone</th>
                        <th class="px-4 py-3 text-center font-medium">
                            Orders
                        </th>
                        <th class="px-4 py-3 text-right font-medium">
                            Total ordered
                        </th>
                        <th class="px-4 py-3 font-medium">Last order</th>
                        <th class="px-4 py-3 font-medium">Joined</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="customer in customers.data"
                        :key="customer.id"
                        class="border-b border-border last:border-0 hover:bg-muted/40"
                    >
                        <td class="px-4 py-3">
                            <Link
                                :href="show(customer.id)"
                                class="font-medium text-primary hover:underline"
                            >
                                {{ customer.name }}
                            </Link>
                            <div class="text-xs text-muted-foreground">
                                {{ customer.email }}
                            </div>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3" dir="ltr">
                            {{ customer.phone ?? "-" }}
                        </td>
                        <td class="px-4 py-3 text-center">
                            {{ customer.orders_count }}
                        </td>
                        <td class="px-4 py-3 text-right font-medium">
                            {{ money(customer.total_spent) }}
                        </td>
                        <td class="whitespace-nowrap px-4 py-3">
                            {{
                                customer.last_order_at
                                    ? formatDate(customer.last_order_at)
                                    : "Never"
                            }}
                        </td>
                        <td class="whitespace-nowrap px-4 py-3">
                            {{ formatDate(customer.joined_at) }}
                        </td>
                    </tr>
                    <tr v-if="customers.data.length === 0">
                        <td
                            colspan="6"
                            class="px-4 py-16 text-center text-muted-foreground"
                        >
                            No customers found.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Pagination v-if="customers.last_page > 1" :paginator="customers" />
    </div>
</template>
