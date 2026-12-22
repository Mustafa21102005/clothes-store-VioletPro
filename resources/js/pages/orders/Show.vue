<script setup lang="ts">
import { Head, Link, router } from "@inertiajs/vue3";
import { CircleCheck, MapPin, Shirt } from "@lucide/vue";
import { computed, ref } from "vue";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import StoreLayout from "@/layouts/StoreLayout.vue";
import { formatPrice } from "@/lib/format";
import { index as productsIndex } from "@/routes/products";
import type {
    MyTestimonial,
    OrderDetail,
    OrderReviewItem,
} from "@/types/store";
import { cancel } from "@/actions/App/Http/Controllers/OrderController";
import { toast } from "vue-sonner";
import OrderProductReviews from "@/components/store/OrderProductReviews.vue";
import OrderStatusBadge from "@/components/store/OrderStatusBadge.vue";
import OrderTestimonial from "@/components/store/OrderTestimonial.vue";
import OrderTimeline from "@/components/store/OrderTimeline.vue";
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from "@/components/ui/dialog";

defineOptions({ layout: StoreLayout });

const props = defineProps<{
    order: OrderDetail;
    just_placed: boolean;
    review_items: OrderReviewItem[]; // the products of a delivered order, with the customer's review of each (or null)
    testimonial: MyTestimonial | null; // the customer's testimonial about this order, if written
    can_write_testimonial: boolean; // true only for a delivered order without a testimonial yet
}>();

// Format the date in the visitor's own language and timezone.
const placedAt = computed(() =>
    new Date(props.order.placed_at).toLocaleString("en-US", {
        dateStyle: "long",
        timeStyle: "short",
    }),
);

const cancelOpen = ref(false);
const cancelling = ref(false);

function cancelOrder() {
    router.post(
        cancel.url(props.order.id),
        {},
        {
            preserveScroll: true,
            onStart: () => (cancelling.value = true),
            onFinish: () => (cancelling.value = false),
            onSuccess: () => {
                cancelOpen.value = false;
                toast.success("Your order has been cancelled");
            },
            // The server's message ("This order can no longer be cancelled online...") becomes a toast.
            onError: (errors) => {
                cancelOpen.value = false;
                toast.error(
                    errors.status ?? "Something went wrong. Please try again.",
                );
            },
        },
    );
}
</script>

<template>
    <Head :title="order.number" />

    <div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8">
        <!-- The thank-you banner, only right after placing the order -->
        <div
            v-if="just_placed"
            class="mb-8 flex items-start gap-4 rounded-xl border border-primary/40 bg-primary/10 p-6"
        >
            <CircleCheck class="mt-0.5 size-6 shrink-0 text-primary" />
            <div>
                <h2 class="text-lg font-semibold">
                    Thank you! Your order has been placed.
                </h2>
                <p class="mt-1 text-sm text-muted-foreground">
                    We'll start preparing it right away.
                    <span v-if="order.payment.method === 'Cash on delivery'">
                        Please keep the payment ready: you'll pay in cash when
                        it arrives.
                    </span>
                </p>
            </div>
        </div>

        <Button variant="link" class="px-0" as-child>
            <Link :href="productsIndex()">&larr; Continue shopping</Link>
        </Button>

        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">
                    Order {{ order.number }}
                </h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Placed on {{ placedAt }}
                </p>
            </div>
            <OrderStatusBadge
                :status="order.status.value"
                :label="order.status.label"
                class="px-3 py-1 text-sm"
            />
        </div>

        <div class="mt-8 grid items-start gap-6 lg:grid-cols-[1fr_20rem]">
            <!-- LEFT COLUMN: the items, and (for delivered orders) the testimonial card right under them -->
            <div class="space-y-6">
                <!-- ITEMS -->
                <Card>
                    <CardHeader>
                        <CardTitle>Items</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <ul class="divide-y divide-border">
                            <li
                                v-for="item in order.items"
                                :key="item.id"
                                class="flex gap-4 py-4 first:pt-0 last:pb-0"
                            >
                                <div
                                    class="h-20 w-16 shrink-0 overflow-hidden rounded-md bg-muted"
                                >
                                    <img
                                        v-if="item.image"
                                        :src="item.image"
                                        :alt="item.product_name"
                                        class="size-full object-cover"
                                    />
                                    <div
                                        v-else
                                        class="flex size-full items-center justify-center text-muted-foreground"
                                    >
                                        <Shirt class="size-6 opacity-40" />
                                    </div>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="font-medium">
                                        {{ item.product_name }}
                                    </p>
                                    <p
                                        class="mt-1 flex items-center gap-2 text-sm text-muted-foreground"
                                    >
                                        <span
                                            class="size-3.5 rounded-full border border-border"
                                            :style="{
                                                backgroundColor: item.color.hex,
                                            }"
                                        />
                                        {{ item.color.name }} &middot; Size
                                        {{ item.size }}
                                    </p>
                                    <p
                                        class="mt-1 text-sm text-muted-foreground"
                                    >
                                        {{ item.quantity }} &times;
                                        {{ formatPrice(item.unit_price) }}
                                    </p>
                                </div>
                                <p class="font-semibold">
                                    {{ formatPrice(item.line_total) }}
                                </p>
                            </li>
                        </ul>
                    </CardContent>
                </Card>

                <!-- PRODUCT REVIEWS: one row per product of a delivered order (the server sends none otherwise) -->
                <OrderProductReviews
                    v-if="review_items.length > 0"
                    :items="review_items"
                />

                <!-- TESTIMONIAL: the form for a delivered order, or what the customer already wrote -->
                <OrderTestimonial
                    :order-id="order.id"
                    :testimonial="testimonial"
                    :can-write="can_write_testimonial"
                />
            </div>

            <!-- RIGHT COLUMN: progress, totals, address (unchanged) -->
            <div class="space-y-6">
                <!-- PROGRESS -->
                <Card>
                    <CardHeader>
                        <CardTitle>Order progress</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <OrderTimeline :events="order.timeline" />

                        <!-- Only shown while the order is still Pending -->
                        <Button
                            v-if="order.can_cancel"
                            variant="outline"
                            class="mt-6 w-full text-destructive hover:text-destructive"
                            @click="cancelOpen = true"
                        >
                            Cancel order
                        </Button>
                    </CardContent>
                </Card>

                <!-- TOTALS -->
                <Card>
                    <CardHeader>
                        <CardTitle>Summary</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-2 text-sm">
                        <div class="flex justify-between">
                            <span class="text-muted-foreground">Subtotal</span>
                            <span>{{ formatPrice(order.subtotal) }}</span>
                        </div>
                        <div
                            v-if="order.discount_total > 0"
                            class="flex justify-between"
                        >
                            <span class="text-muted-foreground">
                                Discount<span v-if="order.coupon_code">
                                    ({{ order.coupon_code }})
                                </span>
                            </span>
                            <span class="text-success">
                                -{{ formatPrice(order.discount_total) }}
                            </span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-muted-foreground">Shipping</span>
                            <span>{{
                                order.shipping_total === 0
                                    ? "Free"
                                    : formatPrice(order.shipping_total)
                            }}</span>
                        </div>
                        <div
                            class="flex justify-between border-t border-border pt-3 text-base font-semibold"
                        >
                            <span>Total</span>
                            <span>{{ formatPrice(order.total) }}</span>
                        </div>
                        <p class="pt-2 text-xs text-muted-foreground">
                            {{ order.payment.method }} &middot;
                            {{ order.payment.status }}
                        </p>
                    </CardContent>
                </Card>

                <!-- ADDRESS -->
                <Card>
                    <CardHeader>
                        <CardTitle class="flex items-center gap-2">
                            <MapPin class="size-4" />
                            Delivery address
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="text-sm">
                        <Badge variant="secondary">
                            {{ order.address.label }}
                        </Badge>
                        <p class="mt-3 font-medium">{{ order.address.name }}</p>
                        <p class="mt-1 text-muted-foreground">
                            {{ order.address.line }}<br />
                            {{
                                [
                                    order.address.district,
                                    order.address.city,
                                    order.address.postal_code,
                                ]
                                    .filter(Boolean)
                                    .join(", ")
                            }}
                        </p>
                        <p class="mt-1 text-muted-foreground">
                            {{ order.address.phone }}
                        </p>
                        <p
                            v-if="order.notes"
                            class="mt-3 rounded-md bg-muted p-2 text-xs text-muted-foreground"
                        >
                            Note: {{ order.notes }}
                        </p>
                    </CardContent>
                </Card>
            </div>
        </div>
    </div>

    <Dialog v-model:open="cancelOpen">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Cancel this order?</DialogTitle>
                <DialogDescription>
                    {{ order.number }} will be cancelled and the items go back
                    in stock. This can't be undone.
                </DialogDescription>
            </DialogHeader>
            <DialogFooter>
                <Button variant="outline" @click="cancelOpen = false">
                    Keep order
                </Button>
                <Button
                    variant="destructive"
                    :disabled="cancelling"
                    @click="cancelOrder"
                >
                    {{ cancelling ? "Cancelling..." : "Yes, cancel it" }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
