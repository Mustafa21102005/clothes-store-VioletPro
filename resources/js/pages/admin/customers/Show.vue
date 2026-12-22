<script setup lang="ts">
import { Head, Link } from "@inertiajs/vue3";
import { ArrowLeft, Mail } from "@lucide/vue";
import { index } from "@/actions/App/Http/Controllers/Admin/CustomerController";
import { show as showOrder } from "@/actions/App/Http/Controllers/Admin/OrderController";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import AdminLayout from "@/layouts/AdminLayout.vue";
import { money, statusClasses } from "@/lib/adminOrders";
import type {
    AdminCustomerAddress,
    AdminCustomerCoupon,
    AdminCustomerDetail,
    AdminCustomerOrder,
    AdminCustomerSummary,
} from "@/types/admin";

defineOptions({ layout: AdminLayout });

defineProps<{
    customer: AdminCustomerDetail;
    summary: AdminCustomerSummary;
    orders: AdminCustomerOrder[]; // the 25 latest
    addresses: AdminCustomerAddress[];
    coupons: AdminCustomerCoupon[];
}>();

// ISO dates arrive from the server. Show them in the store's time zone.
const formatDate = (iso: string, withTime = false): string =>
    new Date(iso).toLocaleString("en-US", {
        dateStyle: "medium",
        ...(withTime ? { timeStyle: "short" } : {}),
        timeZone: "Asia/Riyadh",
    });

// The color of a coupon's status badge.
const couponClass = (status: string): string =>
    status === "available"
        ? "bg-emerald-500/15 text-emerald-600 dark:text-emerald-400"
        : "bg-muted text-muted-foreground";
</script>

<template>
    <Head :title="customer.name" />

    <div class="space-y-6">
        <Link
            :href="index()"
            class="inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground"
        >
            <ArrowLeft class="size-4" />
            Back to customers
        </Link>

        <!-- HEADER -->
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="text-2xl font-semibold tracking-tight">
                        {{ customer.name }}
                    </h1>
                    <Badge v-if="customer.is_admin">Admin</Badge>
                    <Badge v-if="!customer.verified" variant="secondary">
                        Email not verified
                    </Badge>
                </div>
                <p class="mt-1 text-sm text-muted-foreground">
                    Customer since {{ formatDate(customer.joined_at) }}
                </p>
            </div>

            <!-- as-child makes the Button use our <a> as its element: a styled button that is a real mailto link -->
            <Button as-child variant="outline" size="sm">
                <a :href="`mailto:${customer.email}`">
                    <Mail class="size-4" />
                    Email customer
                </a>
            </Button>
        </div>

        <!-- THE NUMBERS -->
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            <div class="rounded-xl border border-border bg-card px-4 py-3">
                <p class="text-2xl font-semibold">{{ summary.orders_count }}</p>
                <p class="text-xs text-muted-foreground">Orders</p>
            </div>
            <div class="rounded-xl border border-border bg-card px-4 py-3">
                <p class="text-2xl font-semibold">
                    {{ money(summary.total_spent) }}
                </p>
                <p class="text-xs text-muted-foreground">
                    Total ordered (cancelled not counted)
                </p>
            </div>
            <div class="rounded-xl border border-border bg-card px-4 py-3">
                <p class="text-2xl font-semibold">
                    {{ money(summary.average_order) }}
                </p>
                <p class="text-xs text-muted-foreground">Average order</p>
            </div>
            <div class="rounded-xl border border-border bg-card px-4 py-3">
                <p class="text-2xl font-semibold">
                    {{
                        summary.last_order_at
                            ? formatDate(summary.last_order_at)
                            : "Never"
                    }}
                </p>
                <p class="text-xs text-muted-foreground">Last order</p>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            <!-- LEFT (2 columns wide): the orders -->
            <div class="lg:col-span-2">
                <div
                    class="overflow-hidden rounded-xl border border-border bg-card"
                >
                    <h2 class="border-b border-border px-5 py-3 font-medium">
                        Orders
                        <span
                            v-if="summary.orders_count > orders.length"
                            class="text-sm font-normal text-muted-foreground"
                        >
                            (latest {{ orders.length }} of
                            {{ summary.orders_count }})
                        </span>
                    </h2>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead
                                class="border-b border-border text-muted-foreground"
                            >
                                <tr>
                                    <th class="px-4 py-3 font-medium">Order</th>
                                    <th class="px-4 py-3 font-medium">Date</th>
                                    <th class="px-4 py-3 font-medium">
                                        Status
                                    </th>
                                    <th class="px-4 py-3 font-medium">
                                        Payment
                                    </th>
                                    <th
                                        class="px-4 py-3 text-right font-medium"
                                    >
                                        Total
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr
                                    v-for="order in orders"
                                    :key="order.id"
                                    class="border-b border-border last:border-0 hover:bg-muted/40"
                                >
                                    <td class="px-4 py-3">
                                        <!-- opens the admin order page, where the status can be changed -->
                                        <Link
                                            :href="showOrder(order.id)"
                                            class="font-medium text-primary hover:underline"
                                        >
                                            {{ order.number }}
                                        </Link>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3">
                                        {{ formatDate(order.placed_at, true) }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <Badge
                                            variant="secondary"
                                            :class="
                                                statusClasses(
                                                    order.status.value,
                                                )
                                            "
                                        >
                                            {{ order.status.label }}
                                        </Badge>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div>{{ order.payment.method }}</div>
                                        <div
                                            class="text-xs text-muted-foreground"
                                        >
                                            {{ order.payment.status }}
                                        </div>
                                    </td>
                                    <td
                                        class="px-4 py-3 text-right font-medium"
                                    >
                                        {{ money(order.total) }}
                                    </td>
                                </tr>
                                <tr v-if="orders.length === 0">
                                    <td
                                        colspan="5"
                                        class="px-4 py-12 text-center text-muted-foreground"
                                    >
                                        This customer has not ordered yet.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- RIGHT: contact, addresses, coupons -->
            <div class="space-y-6">
                <div
                    class="rounded-xl border border-border bg-card p-5 text-sm"
                >
                    <h2 class="mb-3 font-medium">Contact</h2>
                    <dl class="space-y-2">
                        <div>
                            <dt class="text-xs text-muted-foreground">Email</dt>
                            <dd>{{ customer.email }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-muted-foreground">Phone</dt>
                            <dd dir="ltr" class="text-left">
                                {{ customer.phone ?? "Not saved yet" }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs text-muted-foreground">
                                Activity
                            </dt>
                            <dd>
                                {{ summary.reviews_count }} reviews &middot;
                                {{ summary.wishlist_count }} wishlist items
                            </dd>
                        </div>
                        <div v-if="customer.cart_reminders_off">
                            <dt class="text-xs text-muted-foreground">
                                Emails
                            </dt>
                            <dd>Unsubscribed from cart reminders</dd>
                        </div>
                    </dl>
                </div>

                <div
                    class="rounded-xl border border-border bg-card p-5 text-sm"
                >
                    <h2 class="mb-3 font-medium">Addresses</h2>
                    <p
                        v-if="addresses.length === 0"
                        class="text-muted-foreground"
                    >
                        No saved addresses.
                    </p>
                    <ul v-else class="space-y-4">
                        <li v-for="address in addresses" :key="address.id">
                            <p class="flex items-center gap-2 font-medium">
                                {{ address.label }}
                                <Badge
                                    v-if="address.is_default"
                                    variant="secondary"
                                >
                                    Default
                                </Badge>
                            </p>
                            <p class="text-muted-foreground">
                                {{ address.line
                                }}<template v-if="address.district">
                                    , {{ address.district }}</template
                                >
                            </p>
                            <p class="text-muted-foreground">
                                {{ address.city }} {{ address.postal_code }}
                            </p>
                            <p class="text-muted-foreground" dir="ltr">
                                {{ address.phone }}
                            </p>
                        </li>
                    </ul>
                </div>

                <div
                    class="rounded-xl border border-border bg-card p-5 text-sm"
                >
                    <h2 class="mb-3 font-medium">Coupons</h2>
                    <p
                        v-if="coupons.length === 0"
                        class="text-muted-foreground"
                    >
                        No coupons yet.
                    </p>
                    <ul v-else class="space-y-3">
                        <li
                            v-for="coupon in coupons"
                            :key="coupon.id"
                            class="flex items-center justify-between gap-3"
                        >
                            <div>
                                <p class="font-medium">{{ coupon.code }}</p>
                                <p class="text-xs text-muted-foreground">
                                    {{ coupon.percent }}% off &middot;
                                    {{
                                        coupon.source === "auto"
                                            ? "reward"
                                            : "gift"
                                    }}
                                    <template v-if="coupon.expires_at">
                                        &middot; until
                                        {{ formatDate(coupon.expires_at) }}
                                    </template>
                                </p>
                            </div>
                            <Badge
                                variant="secondary"
                                class="capitalize"
                                :class="couponClass(coupon.status)"
                            >
                                {{ coupon.status }}
                            </Badge>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</template>
