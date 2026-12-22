<script setup lang="ts">
import { Head } from "@inertiajs/vue3";
import {
    Clock,
    PackageX,
    ShoppingBag,
    TriangleAlert,
    Users,
    Wallet,
} from "@lucide/vue";
import { computed } from "vue";
import StatCard from "@/components/admin/StatCard.vue";
import OrderStatusBadge from "@/components/store/OrderStatusBadge.vue";
import { Badge } from "@/components/ui/badge";
import AdminLayout from "@/layouts/AdminLayout.vue";
import { formatPrice } from "@/lib/format";
import type { AdminDashboardStats, AdminRecentOrder } from "@/types/admin";

defineOptions({ layout: AdminLayout });

const props = defineProps<{
    stats: AdminDashboardStats;
    recent_orders: AdminRecentOrder[];
    top_products: { name: string; sold: number }[];
    low_stock: {
        id: number;
        product: string;
        color: string;
        size: string;
        stock: number;
    }[];
}>();

const formatDate = (iso: string) =>
    new Date(iso).toLocaleString("en-US", {
        dateStyle: "medium",
        timeStyle: "short",
    });

// The six cards as data, so the template needs just one loop.
const cards = computed(() => [
    {
        label: "Orders today",
        value: props.stats.orders_today,
        icon: ShoppingBag,
    },
    {
        label: "Pending orders",
        value: props.stats.pending,
        icon: Clock,
        hint: "Waiting for you to start them",
        alert: props.stats.pending > 0,
    },
    {
        label: "Sales this month",
        value: formatPrice(props.stats.sales_month),
        icon: Wallet,
        hint: "Cancelled orders not counted",
    },
    { label: "Customers", value: props.stats.customers, icon: Users },
    {
        label: "Low stock",
        value: props.stats.low_stock,
        icon: TriangleAlert,
        hint: "Sizes with 1 to 3 left",
        alert: props.stats.low_stock > 0,
    },
    {
        label: "Sold out",
        value: props.stats.out_of_stock,
        icon: PackageX,
        hint: "Sizes with 0 left",
        alert: props.stats.out_of_stock > 0,
    },
]);
</script>

<template>
    <Head title="Dashboard" />

    <div class="space-y-8">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Dashboard</h1>
            <p class="mt-1 text-sm text-muted-foreground">
                How the store is doing right now.
            </p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <StatCard v-for="card in cards" :key="card.label" v-bind="card" />
        </div>

        <div class="grid gap-6 xl:grid-cols-[1fr_22rem]">
            <!-- RECENT ORDERS -->
            <section class="rounded-xl border border-border bg-card">
                <h2 class="border-b border-border px-5 py-4 font-semibold">
                    Recent orders
                </h2>

                <p
                    v-if="recent_orders.length === 0"
                    class="px-5 py-10 text-center text-sm text-muted-foreground"
                >
                    No orders yet.
                </p>

                <div v-else class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr
                                class="border-b border-border text-left text-xs uppercase tracking-wider text-muted-foreground"
                            >
                                <th class="px-5 py-3 font-medium">Order</th>
                                <th class="px-5 py-3 font-medium">Customer</th>
                                <th class="px-5 py-3 font-medium">Status</th>
                                <th class="px-5 py-3 text-right font-medium">
                                    Total
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="order in recent_orders"
                                :key="order.id"
                                class="border-b border-border/60 last:border-0"
                            >
                                <td class="px-5 py-3">
                                    <p class="font-medium">
                                        {{ order.number }}
                                    </p>
                                    <p class="text-xs text-muted-foreground">
                                        {{ formatDate(order.placed_at) }}
                                    </p>
                                </td>
                                <td class="px-5 py-3">{{ order.customer }}</td>
                                <td class="px-5 py-3">
                                    <OrderStatusBadge
                                        :status="order.status.value"
                                        :label="order.status.label"
                                    />
                                </td>
                                <td class="px-5 py-3 text-right font-medium">
                                    {{ formatPrice(order.total) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <div class="space-y-6">
                <!-- TOP PRODUCTS -->
                <section class="rounded-xl border border-border bg-card">
                    <h2 class="border-b border-border px-5 py-4 font-semibold">
                        Top sellers
                        <span class="text-xs font-normal text-muted-foreground">
                            last 30 days
                        </span>
                    </h2>
                    <p
                        v-if="top_products.length === 0"
                        class="px-5 py-8 text-center text-sm text-muted-foreground"
                    >
                        No sales yet.
                    </p>
                    <ol v-else class="divide-y divide-border/60">
                        <li
                            v-for="(product, index) in top_products"
                            :key="product.name"
                            class="flex items-center gap-3 px-5 py-3 text-sm"
                        >
                            <span class="w-4 text-muted-foreground">
                                {{ index + 1 }}
                            </span>
                            <span class="min-w-0 flex-1 truncate">
                                {{ product.name }}
                            </span>
                            <span class="text-muted-foreground">
                                {{ product.sold }} sold
                            </span>
                        </li>
                    </ol>
                </section>

                <!-- LOW STOCK -->
                <section class="rounded-xl border border-border bg-card">
                    <h2 class="border-b border-border px-5 py-4 font-semibold">
                        Running low
                    </h2>
                    <p
                        v-if="low_stock.length === 0"
                        class="px-5 py-8 text-center text-sm text-muted-foreground"
                    >
                        All stocked up.
                    </p>
                    <ul v-else class="divide-y divide-border/60">
                        <li
                            v-for="variant in low_stock"
                            :key="variant.id"
                            class="flex items-center gap-3 px-5 py-3 text-sm"
                        >
                            <span class="min-w-0 flex-1">
                                <span class="block truncate">
                                    {{ variant.product }}
                                </span>
                                <span
                                    class="block text-xs text-muted-foreground"
                                    >{{ variant.color }} &middot; Size
                                    {{ variant.size }}</span
                                >
                            </span>
                            <Badge
                                :variant="
                                    variant.stock === 0
                                        ? 'destructive'
                                        : 'secondary'
                                "
                            >
                                {{
                                    variant.stock === 0
                                        ? "Sold out"
                                        : `${variant.stock} left`
                                }}
                            </Badge>
                        </li>
                    </ul>
                </section>
            </div>
        </div>
    </div>
</template>
