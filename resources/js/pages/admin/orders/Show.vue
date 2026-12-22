<script setup lang="ts">
import { Head, Link, useForm } from "@inertiajs/vue3";
import { ArrowLeft } from "@lucide/vue";
import { computed, ref } from "vue";
import {
    index,
    updateStatus,
} from "@/actions/App/Http/Controllers/Admin/OrderController";
import InputError from "@/components/InputError.vue";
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
import { Label } from "@/components/ui/label";
import AdminLayout from "@/layouts/AdminLayout.vue";
import { money, statusClasses } from "@/lib/adminOrders";
import type { AdminOrderAction, AdminOrderDetail } from "@/types/admin";

defineOptions({ layout: AdminLayout });

// "order" is everything about the order; "actions" are the status buttons this order may use RIGHT NOW.
const props = defineProps<{
    order: AdminOrderDetail;
    actions: AdminOrderAction[];
}>();

// One form holds the chosen status and the optional note. The note box is shared by all the buttons.
const form = useForm({ status: "", note: "" });

// CHANGE STATUS
const confirming = ref<AdminOrderAction | null>(null); // the destructive action waiting for a "yes"

const confirmOpen = computed({
    get: () => confirming.value !== null,
    set: (open: boolean) => {
        if (!open) confirming.value = null;
    },
});

// Sends the chosen status. ChangeOrderStatus (on the server) checks it is allowed, restocks on cancel,
// grants the reward coupon on delivery, and queues the email to the customer.
function send(action: AdminOrderAction) {
    form.status = action.value;

    form.patch(updateStatus.url(props.order.id), {
        preserveScroll: true, // stay where we are instead of jumping to the top
        onSuccess: () => form.reset("note"), // the note was saved, clear the box
        onFinish: () => (confirming.value = null), // close the dialog, whatever happened
    });
}

// A normal button sends at once. A destructive one (Cancel order) asks first, because it can't be undone.
function choose(action: AdminOrderAction) {
    if (action.destructive) {
        confirming.value = action;
    } else {
        send(action);
    }
}

// The date strings come ready from OrderPresenter. If one is an ISO date we show it in the store's time zone,
// and if it is already text we show it as it is.
const formatDate = (value: string): string => {
    const date = new Date(value);

    return Number.isNaN(date.getTime())
        ? value
        : date.toLocaleString("en-US", {
              dateStyle: "medium",
              timeStyle: "short",
              timeZone: "Asia/Riyadh",
          });
};

// The dot color of a timeline step, from its "state".
const dotClass = (state: string): string =>
    ({
        done: "bg-primary",
        current: "bg-primary ring-4 ring-primary/25",
        cancelled: "bg-destructive",
        upcoming: "border border-border bg-muted",
    })[state] ?? "bg-muted";
</script>

<template>
    <Head :title="`Order ${order.number}`" />

    <div class="space-y-6">
        <Link
            :href="index()"
            class="inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground"
        >
            <ArrowLeft class="size-4" />
            Back to orders
        </Link>

        <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-2xl font-semibold tracking-tight">
                Order {{ order.number }}
            </h1>
            <Badge
                variant="secondary"
                :class="statusClasses(order.status.value)"
            >
                {{ order.status.label }}
            </Badge>
            <span class="text-sm text-muted-foreground">
                {{ formatDate(order.placed_at) }}
            </span>
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            <!-- LEFT (2 columns wide): items and timeline -->
            <div class="space-y-6 lg:col-span-2">
                <div class="rounded-xl border border-border bg-card">
                    <h2 class="border-b border-border px-5 py-3 font-medium">
                        Items
                    </h2>
                    <ul class="divide-y divide-border">
                        <li
                            v-for="item in order.items"
                            :key="item.id"
                            class="flex items-center gap-4 px-5 py-4"
                        >
                            <img
                                v-if="item.image"
                                :src="item.image"
                                :alt="item.product_name"
                                class="size-16 rounded-md border border-border object-cover"
                            />
                            <div
                                v-else
                                class="size-16 rounded-md border border-border bg-muted"
                            />
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-medium">
                                    {{ item.product_name }}
                                </p>
                                <p
                                    class="flex items-center gap-2 text-sm text-muted-foreground"
                                >
                                    <!-- the color swatch: item.color is { name, hex } -->
                                    <span
                                        class="inline-block size-3 rounded-full border border-border"
                                        :style="{
                                            backgroundColor: item.color.hex,
                                        }"
                                    />
                                    {{ item.color.name }} &middot; Size
                                    {{ item.size }} &middot;
                                    {{ item.quantity }} &times;
                                    {{ money(item.unit_price) }}
                                </p>
                            </div>
                            <p class="font-medium">
                                {{ money(item.line_total) }}
                            </p>
                        </li>
                    </ul>
                    <dl
                        class="space-y-1 border-t border-border px-5 py-4 text-sm"
                    >
                        <div class="flex justify-between">
                            <dt class="text-muted-foreground">Subtotal</dt>
                            <dd>{{ money(order.subtotal) }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-muted-foreground">Shipping</dt>
                            <dd>
                                {{
                                    order.shipping_total > 0
                                        ? money(order.shipping_total)
                                        : "Free"
                                }}
                            </dd>
                        </div>
                        <div
                            v-if="order.discount_total > 0"
                            class="flex justify-between"
                        >
                            <dt class="text-muted-foreground">
                                Discount<span v-if="order.coupon_code">
                                    ({{ order.coupon_code }})</span
                                >
                            </dt>
                            <dd>-{{ money(order.discount_total) }}</dd>
                        </div>
                        <div
                            class="flex justify-between border-t border-border pt-2 text-base font-semibold"
                        >
                            <dt>Total</dt>
                            <dd>{{ money(order.total) }}</dd>
                        </div>
                    </dl>
                </div>

                <div class="rounded-xl border border-border bg-card">
                    <h2 class="border-b border-border px-5 py-3 font-medium">
                        Timeline
                    </h2>
                    <ol class="space-y-4 px-5 py-4">
                        <!-- Steps still ahead (state "upcoming") are shown faded, like on the customer's page -->
                        <li
                            v-for="step in order.timeline"
                            :key="step.status"
                            class="flex gap-3"
                            :class="{ 'opacity-50': step.state === 'upcoming' }"
                        >
                            <span
                                class="mt-1.5 size-2.5 shrink-0 rounded-full"
                                :class="dotClass(step.state)"
                            />
                            <div>
                                <p class="text-sm font-medium">
                                    {{ step.label }}
                                </p>
                                <p
                                    v-if="step.at"
                                    class="text-xs text-muted-foreground"
                                >
                                    {{ formatDate(step.at) }}
                                </p>
                                <p v-if="step.note" class="mt-1 text-sm">
                                    {{ step.note }}
                                </p>
                            </div>
                        </li>
                    </ol>
                </div>
            </div>

            <!-- RIGHT: status actions, customer, address, payment -->
            <div class="space-y-6">
                <div class="rounded-xl border border-border bg-card p-5">
                    <h2 class="mb-3 font-medium">Update status</h2>

                    <!-- A delivered or cancelled order has no actions, so we say so. -->
                    <p
                        v-if="actions.length === 0"
                        class="text-sm text-muted-foreground"
                    >
                        This order is {{ order.status.label.toLowerCase() }}. No
                        further changes are possible.
                    </p>

                    <div v-else class="space-y-3">
                        <div class="space-y-2">
                            <Label for="note">
                                Note for the customer (optional)
                            </Label>
                            <!-- Plain textarea: the project has no shadcn Textarea installed. -->
                            <textarea
                                id="note"
                                v-model="form.note"
                                rows="3"
                                class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                            />
                            <InputError :message="form.errors.note" />
                            <!-- Errors like "can't be changed to ..." come from ChangeOrderStatus under the key "status" -->
                            <InputError :message="form.errors.status" />
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <Button
                                v-for="action in actions"
                                :key="action.value"
                                :variant="
                                    action.destructive
                                        ? 'destructive'
                                        : 'default'
                                "
                                :disabled="form.processing"
                                @click="choose(action)"
                            >
                                {{ action.label }}
                            </Button>
                        </div>
                        <p class="text-xs text-muted-foreground">
                            The customer gets an email with every change.
                        </p>
                    </div>
                </div>

                <div
                    class="rounded-xl border border-border bg-card p-5 text-sm"
                >
                    <h2 class="mb-2 font-medium">Customer</h2>
                    <p>{{ order.customer.name }}</p>
                    <p class="text-muted-foreground">
                        {{ order.customer.email }}
                    </p>
                </div>

                <div
                    class="rounded-xl border border-border bg-card p-5 text-sm"
                >
                    <h2 class="mb-2 font-medium">
                        Shipping address
                        <span class="font-normal text-muted-foreground">
                            ({{ order.address.label }})
                        </span>
                    </h2>
                    <p>{{ order.address.name }}</p>
                    <!-- district can be null, so only show it when it exists -->
                    <p>
                        {{ order.address.line
                        }}<template v-if="order.address.district">
                            , {{ order.address.district }}</template
                        >
                    </p>
                    <p>
                        {{ order.address.city }} {{ order.address.postal_code }}
                    </p>
                    <p class="text-muted-foreground">
                        {{ order.address.phone }}
                    </p>
                    <p
                        v-if="order.notes"
                        class="mt-3 border-t border-border pt-3"
                    >
                        <span class="text-muted-foreground">
                            Customer note:
                        </span>
                        {{ order.notes }}
                    </p>
                </div>

                <div
                    class="rounded-xl border border-border bg-card p-5 text-sm"
                >
                    <h2 class="mb-2 font-medium">Payment</h2>
                    <p>{{ order.payment.method }}</p>
                    <p class="text-muted-foreground">
                        {{ order.payment.status }}
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- CANCEL CONFIRMATION -->
    <Dialog v-model:open="confirmOpen">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>{{ confirming?.label }}?</DialogTitle>
                <DialogDescription>
                    The items go back in stock, any coupon used on this order is
                    given back, and the customer is emailed. This can't be
                    undone.
                </DialogDescription>
            </DialogHeader>
            <DialogFooter>
                <Button variant="outline" @click="confirming = null">
                    Keep the order
                </Button>
                <Button
                    variant="destructive"
                    :disabled="form.processing"
                    @click="confirming && send(confirming)"
                >
                    Yes, continue
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
