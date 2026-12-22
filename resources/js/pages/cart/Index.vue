<script setup lang="ts">
import { Head, Link, router } from "@inertiajs/vue3";
import {
    ArrowRight,
    Minus,
    Plus,
    Shirt,
    ShoppingBag,
    Trash2,
    TriangleAlert,
} from "@lucide/vue";
import { computed, ref } from "vue";
import { toast } from "vue-sonner";
import {
    destroy,
    update,
} from "@/actions/App/Http/Controllers/CartItemController";
import { create as checkoutCreate } from "@/routes/checkout";
import { Button } from "@/components/ui/button";
import {
    Card,
    CardContent,
    CardFooter,
    CardHeader,
    CardTitle,
} from "@/components/ui/card";
import { Separator } from "@/components/ui/separator";
import StoreLayout from "@/layouts/StoreLayout.vue";
import { formatPrice } from "@/lib/format";
import { index as productsIndex, show } from "@/routes/products";
import type { CartLine } from "@/types/store";

defineOptions({ layout: StoreLayout });

const props = defineProps<{
    lines: CartLine[];
    subtotal: number;
    has_issues: boolean;
}>();

const busy = ref<number | null>(null); // the id of the row being updated, to dim it and lock its buttons

// Total number of pieces (3 shirts + 2 pants = 5), not the number of rows.
// reduce() walks the list and keeps a running total.
const itemCount = computed(() =>
    props.lines.reduce((total, line) => total + line.quantity, 0),
);

function setQuantity(line: CartLine, quantity: number) {
    busy.value = line.id;

    router.patch(
        update.url(line.id),
        { quantity },
        {
            preserveScroll: true,
            onFinish: () => (busy.value = null),
            // The server's message ("Only 2 left in stock.") becomes a toast.
            onError: (errors) =>
                toast.error(
                    errors.quantity ??
                        "Something went wrong. Please try again.",
                ),
        },
    );
}

function remove(line: CartLine) {
    busy.value = line.id;

    router.delete(destroy.url(line.id), {
        preserveScroll: true,
        onFinish: () => (busy.value = null),
        onSuccess: () => toast("Item removed from your cart"),
    });
}
</script>

<template>
    <Head title="Cart" />

    <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
        <div class="flex items-baseline gap-3">
            <h1 class="text-2xl font-semibold tracking-tight">Shopping cart</h1>
            <span v-if="lines.length" class="text-sm text-muted-foreground">
                {{ itemCount }} {{ itemCount === 1 ? "item" : "items" }}
            </span>
        </div>

        <!-- EMPTY STATE -->
        <div
            v-if="lines.length === 0"
            class="mt-10 rounded-xl border border-dashed border-border py-20 text-center"
        >
            <ShoppingBag class="mx-auto size-10 text-muted-foreground" />
            <p class="mt-4 text-lg font-medium">Your cart is empty</p>
            <p class="mt-1 text-sm text-muted-foreground">
                Find something you like and it will show up here.
            </p>
            <Button class="mt-6" as-child>
                <Link :href="productsIndex()">Start shopping</Link>
            </Button>
        </div>

        <!-- items on the left (flexible width), summary on the right (fixed 22rem). items-start stops the summary from stretching. -->
        <div
            v-else
            class="mt-8 grid items-start gap-8 lg:grid-cols-[1fr_22rem]"
        >
            <div>
                <ul class="space-y-4">
                    <li
                        v-for="line in lines"
                        :key="line.id"
                        class="flex gap-4 rounded-xl border bg-card p-4 transition-opacity"
                        :class="[
                            busy === line.id ? 'opacity-50' : '',
                            line.issue
                                ? 'border-destructive/50'
                                : 'border-border',
                        ]"
                    >
                        <!-- A small fixed-width thumbnail -->
                        <Link
                            :href="show(line.product.slug)"
                            class="w-20 shrink-0 sm:w-24"
                        >
                            <div
                                class="aspect-4/5 overflow-hidden rounded-lg bg-muted"
                            >
                                <img
                                    v-if="line.image"
                                    :src="line.image"
                                    :alt="line.product.name"
                                    class="size-full object-cover"
                                />
                                <div
                                    v-else
                                    class="flex size-full items-center justify-center text-muted-foreground"
                                >
                                    <Shirt class="size-6 opacity-40" />
                                </div>
                            </div>
                        </Link>

                        <div class="flex min-w-0 flex-1 flex-col">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <Link
                                        :href="show(line.product.slug)"
                                        class="block truncate font-medium hover:underline"
                                    >
                                        {{ line.product.name }}
                                    </Link>
                                    <p
                                        class="mt-1 flex items-center gap-2 text-sm text-muted-foreground"
                                    >
                                        <span
                                            class="size-3.5 rounded-full border border-border"
                                            :style="{
                                                backgroundColor: line.color.hex,
                                            }"
                                        />
                                        {{ line.color.name }} &middot; Size
                                        {{ line.size }}
                                    </p>
                                </div>
                                <p class="shrink-0 font-semibold">
                                    {{ formatPrice(line.line_total) }}
                                </p>
                            </div>

                            <!-- "each" is only useful when there is more than one -->
                            <p
                                v-if="line.quantity > 1"
                                class="mt-0.5 text-xs text-muted-foreground"
                            >
                                {{ formatPrice(line.unit_price) }} each
                            </p>

                            <!-- A problem with this line: red pill with an icon -->
                            <div
                                v-if="line.issue"
                                class="mt-3 flex items-start gap-2 rounded-md bg-destructive/10 px-3 py-2 text-sm text-destructive"
                            >
                                <TriangleAlert class="mt-0.5 size-4 shrink-0" />
                                <span>{{ line.issue }}</span>
                            </div>

                            <!-- mt-auto pushes this row to the bottom of the card -->
                            <div
                                class="mt-auto flex items-center justify-between pt-4"
                            >
                                <div
                                    class="inline-flex items-center rounded-lg border border-border"
                                >
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        class="size-8"
                                        aria-label="Decrease quantity"
                                        :disabled="
                                            line.quantity <= 1 ||
                                            busy === line.id
                                        "
                                        @click="
                                            setQuantity(line, line.quantity - 1)
                                        "
                                    >
                                        <Minus class="size-3.5" />
                                    </Button>
                                    <span
                                        class="w-8 text-center text-sm font-medium"
                                        aria-live="polite"
                                        >{{ line.quantity }}</span
                                    >
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        class="size-8"
                                        aria-label="Increase quantity"
                                        :disabled="
                                            line.quantity >= line.max ||
                                            busy === line.id
                                        "
                                        @click="
                                            setQuantity(line, line.quantity + 1)
                                        "
                                    >
                                        <Plus class="size-3.5" />
                                    </Button>
                                </div>

                                <Button
                                    variant="ghost"
                                    size="sm"
                                    class="text-muted-foreground hover:text-destructive"
                                    :disabled="busy === line.id"
                                    @click="remove(line)"
                                >
                                    <Trash2 class="size-4" />
                                    Remove
                                </Button>
                            </div>
                        </div>
                    </li>
                </ul>

                <Button variant="link" class="mt-4 px-0" as-child>
                    <Link :href="productsIndex()">
                        &larr; Continue shopping
                    </Link>
                </Button>
            </div>

            <!-- ORDER SUMMARY: a shadcn Card, sticky on large screens -->
            <Card class="lg:sticky lg:top-24">
                <CardHeader>
                    <CardTitle>Order summary</CardTitle>
                </CardHeader>

                <CardContent class="space-y-3 text-sm">
                    <div class="flex justify-between">
                        <span class="text-muted-foreground"
                            >Subtotal ({{ itemCount }}
                            {{ itemCount === 1 ? "item" : "items" }})</span
                        >
                        <span class="font-medium">{{
                            formatPrice(subtotal)
                        }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-muted-foreground">Shipping</span>
                        <span class="text-muted-foreground">At checkout</span>
                    </div>

                    <Separator />

                    <div class="flex items-baseline justify-between">
                        <span class="text-base font-semibold">
                            Estimated total
                        </span>
                        <span class="text-2xl font-semibold">
                            {{ formatPrice(subtotal) }}
                        </span>
                    </div>
                </CardContent>

                <CardFooter class="flex-col gap-3">
                    <Button
                        size="lg"
                        class="w-full"
                        :disabled="has_issues"
                        @click="router.visit(checkoutCreate().url)"
                    >
                        Checkout
                        <ArrowRight class="size-4" />
                    </Button>

                    <p
                        v-if="has_issues"
                        class="flex items-center gap-1.5 text-xs text-destructive"
                    >
                        <TriangleAlert class="size-3.5" />
                        Fix the highlighted items to continue.
                    </p>
                    <p v-else class="text-center text-xs text-muted-foreground">
                        Taxes and shipping are calculated at checkout.
                    </p>
                </CardFooter>
            </Card>
        </div>
    </div>
</template>
