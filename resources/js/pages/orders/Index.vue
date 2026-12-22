<script setup lang="ts">
import { Head, Link } from "@inertiajs/vue3";
import { PackageOpen, Shirt } from "@lucide/vue";
import OrderStatusBadge from "@/components/store/OrderStatusBadge.vue";
import Pagination from "@/components/store/Pagination.vue";
import { Button } from "@/components/ui/button";
import StoreLayout from "@/layouts/StoreLayout.vue";
import { formatPrice } from "@/lib/format";
import { index as productsIndex } from "@/routes/products";
import { show } from "@/routes/orders";
import type { OrderSummary, Paginated } from "@/types/store";

defineOptions({ layout: StoreLayout });

defineProps<{ orders: Paginated<OrderSummary> }>();

const formatDate = (iso: string) =>
    new Date(iso).toLocaleDateString("en-US", { dateStyle: "medium" });
</script>

<template>
    <Head title="My orders" />

    <div class="mx-auto max-w-4xl px-4 py-8 sm:px-6 lg:px-8">
        <h1 class="text-2xl font-semibold tracking-tight">My orders</h1>

        <div
            v-if="orders.data.length === 0"
            class="mt-10 rounded-xl border border-dashed border-border py-16 text-center"
        >
            <PackageOpen class="mx-auto size-10 text-muted-foreground" />
            <p class="mt-4 text-lg font-medium">
                You haven't placed any orders yet
            </p>
            <p class="mt-1 text-sm text-muted-foreground">
                When you do, you'll be able to follow them here.
            </p>
            <Button class="mt-6" as-child>
                <Link :href="productsIndex()">Start shopping</Link>
            </Button>
        </div>

        <ul v-else class="mt-8 space-y-4">
            <li v-for="order in orders.data" :key="order.id">
                <!-- The whole card is one link to the order -->
                <Link
                    :href="show(order.id)"
                    class="block rounded-xl border border-border bg-card p-5 transition-colors hover:bg-accent/40"
                >
                    <div
                        class="flex flex-wrap items-start justify-between gap-3"
                    >
                        <div>
                            <p class="font-semibold">{{ order.number }}</p>
                            <p class="mt-0.5 text-sm text-muted-foreground">
                                {{ formatDate(order.placed_at) }}
                            </p>
                        </div>
                        <OrderStatusBadge
                            :status="order.status.value"
                            :label="order.status.label"
                        />
                    </div>

                    <div class="mt-4 flex items-center justify-between gap-4">
                        <div class="flex items-center gap-2">
                            <div
                                v-for="(image, index) in order.images"
                                :key="index"
                                class="h-14 w-11 overflow-hidden rounded-md bg-muted"
                            >
                                <img
                                    v-if="image"
                                    :src="image"
                                    alt=""
                                    class="size-full object-cover"
                                />
                                <div
                                    v-else
                                    class="flex size-full items-center justify-center text-muted-foreground"
                                >
                                    <Shirt class="size-4 opacity-40" />
                                </div>
                            </div>
                            <span
                                v-if="order.more > 0"
                                class="text-sm text-muted-foreground"
                            >
                                +{{ order.more }} more
                            </span>
                        </div>

                        <div class="text-right">
                            <p class="text-sm text-muted-foreground">
                                {{ order.items_count }}
                                {{ order.items_count === 1 ? "item" : "items" }}
                            </p>
                            <p class="font-semibold">
                                {{ formatPrice(order.total) }}
                            </p>
                        </div>
                    </div>
                </Link>
            </li>
        </ul>

        <Pagination :paginator="orders" />
    </div>
</template>
