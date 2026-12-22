<script setup lang="ts">
import { Head, Link, router } from "@inertiajs/vue3";
import { Search } from "@lucide/vue";
import { useDebounceFn } from "@vueuse/core";
import { ref, watch } from "vue";
import {
    index,
    show,
} from "@/actions/App/Http/Controllers/Admin/OrderController";
import Pagination from "@/components/store/Pagination.vue";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import AdminLayout from "@/layouts/AdminLayout.vue";
import { money, statusClasses } from "@/lib/adminOrders";
import type {
    AdminOrderCounts,
    AdminOrderFilters,
    AdminOrderPage,
} from "@/types/admin";

defineOptions({ layout: AdminLayout });

// The three props sent by OrderController@index: the page of rows, the active filters, the tab numbers.
const props = defineProps<{
    orders: AdminOrderPage;
    filters: AdminOrderFilters;
    counts: AdminOrderCounts; // over every order, not just this page
}>();

// The tabs. The controller only sends the NUMBERS, so the labels live here.
// The values must match the OrderStatus enum values exactly. "" means "no status filter" (the All tab).
const tabs = [
    { value: "", label: "All" },
    { value: "pending", label: "Pending" },
    { value: "processing", label: "Processing" },
    { value: "shipped", label: "Shipped" },
    { value: "delivered", label: "Delivered" },
    { value: "cancelled", label: "Cancelled" },
];

const countFor = (value: string): number =>
    value === "" ? props.counts.all : (props.counts[value] ?? 0);

// Local copies of the filters so typing feels instant. "?? ''" because the controller only sends the filters
// that are set, and an input must never receive undefined.
const search = ref(props.filters.search ?? "");
const from = ref(props.filters.from ?? "");
const to = ref(props.filters.to ?? "");

type Query = NonNullable<Parameters<typeof router.get>[1]>;

// Reloads the list with the current filters. A tab click passes its own status; everything else keeps the current one.
function applyNow(status: string = props.filters.status ?? "") {
    const query: Record<string, string> = {};

    // Only filters that are set go into the address bar, so it never shows ?search=&from=
    if (status) query.status = status;
    if (search.value.trim()) query.search = search.value.trim(); // "search" is the key OrderFilterRequest validates
    if (from.value) query.from = from.value;
    if (to.value) query.to = to.value;

    // No "page" in the address: a new filter always starts again from page 1.
    router.get(index.url(), query as Query, {
        preserveState: true, // keep the typed text in the box
        preserveScroll: true,
        replace: true, // no browser history entry for every keystroke
    });
}

// Wait 400ms after the last keystroke before asking the server.
const applySearch = useDebounceFn(() => applyNow(), 400);
watch(search, applySearch);

// placed_at arrives as an ISO date ("2026-12-06T14:30:00+03:00"). Show it in the store's time zone.
const formatDate = (iso: string): string =>
    new Date(iso).toLocaleString("en-US", {
        dateStyle: "medium",
        timeStyle: "short",
        timeZone: "Asia/Riyadh",
    });
</script>

<template>
    <Head title="Orders" />

    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Orders</h1>
            <p class="mt-1 max-w-xl text-sm text-muted-foreground">
                Open an order to change its status. The customer gets an email
                with every change.
            </p>
        </div>

        <!-- STATUS TABS: the active one is a solid button, the others are outlined -->
        <div class="flex flex-wrap gap-2">
            <Button
                v-for="tab in tabs"
                :key="tab.value"
                size="sm"
                :variant="
                    (filters.status ?? '') === tab.value ? 'default' : 'outline'
                "
                @click="applyNow(tab.value)"
            >
                {{ tab.label }} ({{ countFor(tab.value) }})
            </Button>
        </div>

        <!-- SEARCH + DATES -->
        <div class="flex flex-wrap items-end gap-3">
            <div class="relative w-full sm:w-80">
                <Search
                    class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground"
                />
                <Input
                    v-model="search"
                    placeholder="Order #, name, phone or email"
                    class="pl-9"
                />
            </div>
            <label class="text-sm text-muted-foreground">
                From
                <Input
                    v-model="from"
                    type="date"
                    class="mt-1"
                    @change="applyNow()"
                />
            </label>
            <label class="text-sm text-muted-foreground">
                To
                <Input
                    v-model="to"
                    type="date"
                    class="mt-1"
                    @change="applyNow()"
                />
            </label>
        </div>

        <!-- THE TABLE. overflow-x-auto lets it scroll sideways on small screens. -->
        <div class="overflow-x-auto rounded-xl border border-border bg-card">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-border text-muted-foreground">
                    <tr>
                        <th class="px-4 py-3 font-medium">Order</th>
                        <th class="px-4 py-3 font-medium">Customer</th>
                        <th class="px-4 py-3 font-medium">Date</th>
                        <th class="px-4 py-3 text-center font-medium">
                            Pieces
                        </th>
                        <th class="px-4 py-3 font-medium">Status</th>
                        <th class="px-4 py-3 font-medium">Payment</th>
                        <th class="px-4 py-3 text-right font-medium">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="order in orders.data"
                        :key="order.id"
                        class="border-b border-border last:border-0 hover:bg-muted/40"
                    >
                        <td class="px-4 py-3">
                            <!-- show(order.id) builds /admin/orders/12 from the generated Wayfinder file -->
                            <Link
                                :href="show(order.id)"
                                class="font-medium text-primary hover:underline"
                            >
                                {{ order.number }}
                            </Link>
                        </td>
                        <td class="px-4 py-3">
                            <div>{{ order.customer.name }}</div>
                            <div class="text-xs text-muted-foreground">
                                {{ order.customer.email }}
                            </div>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3">
                            {{ formatDate(order.placed_at) }}
                        </td>
                        <td class="px-4 py-3 text-center">
                            {{ order.pieces }}
                        </td>
                        <td class="px-4 py-3">
                            <!-- statusClasses adds the color; Badge's own secondary colors are overridden by it -->
                            <Badge
                                variant="secondary"
                                :class="statusClasses(order.status.value)"
                            >
                                {{ order.status.label }}
                            </Badge>
                        </td>
                        <td class="px-4 py-3">
                            <div>{{ order.payment.method }}</div>
                            <!-- "paid" is a boolean from the controller: green when paid, muted otherwise -->
                            <div
                                class="text-xs"
                                :class="
                                    order.payment.paid
                                        ? 'text-emerald-600 dark:text-emerald-400'
                                        : 'text-muted-foreground'
                                "
                            >
                                {{ order.payment.status }}
                            </div>
                        </td>
                        <td class="px-4 py-3 text-right font-medium">
                            {{ money(order.total) }}
                        </td>
                    </tr>
                    <tr v-if="orders.data.length === 0">
                        <td
                            colspan="7"
                            class="px-4 py-16 text-center text-muted-foreground"
                        >
                            No orders found.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Pagination v-if="orders.last_page > 1" :paginator="orders" />
    </div>
</template>
