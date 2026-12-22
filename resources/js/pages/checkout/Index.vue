<script setup lang="ts">
import { Head, Link, router, useForm } from "@inertiajs/vue3";
import { CircleAlert, Pencil, Plus, Shirt, Ticket, X } from "@lucide/vue";
import { computed, ref, watch } from "vue";
import { toast } from "vue-sonner";
import {
    destroy as removeCoupon,
    store as applyCoupon,
} from "@/actions/App/Http/Controllers/CheckoutCouponController";
import { store } from "@/actions/App/Http/Controllers/CheckoutController";
import InputError from "@/components/InputError.vue";
import AddressFormDialog from "@/components/store/AddressFormDialog.vue";
import { Alert, AlertDescription, AlertTitle } from "@/components/ui/alert";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import {
    Card,
    CardContent,
    CardFooter,
    CardHeader,
    CardTitle,
} from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Separator } from "@/components/ui/separator";
import StoreLayout from "@/layouts/StoreLayout.vue";
import { formatPrice } from "@/lib/format";
import { index as cartIndex } from "@/routes/cart";
import type {
    Address,
    AddressCategory,
    AppliedCoupon,
    AvailableCoupon,
    CartLine,
    PaymentOption,
} from "@/types/store";

defineOptions({ layout: StoreLayout });

const props = defineProps<{
    lines: CartLine[];
    subtotal: number;
    shipping: number;
    total: number;
    free_shipping_over: number;
    addresses: Address[];
    categories: AddressCategory[];
    payment_methods: PaymentOption[];
    discount: number;
    coupon: AppliedCoupon | null;
    available_coupons: AvailableCoupon[];
}>();

// The form that will be sent: which address, which payment, an optional note.
const form = useForm({
    address_id: ((
        props.addresses.find((a) => a.is_default) ?? props.addresses[0]
    )?.id ?? null) as number | null,
    payment_method: "cod",
    notes: "",
});

// The server reports cart problems under the key "cart", which isn't one of the form's fields,
// so TypeScript doesn't know it exists. "Record<string, string | undefined>" means "any key, holding a text
// or nothing", and "as" tells TypeScript to treat the errors object that way for this single lookup.
const cartError = computed(
    () => (form.errors as Record<string, string | undefined>).cart,
);

// A coupon problem found while PLACING the order (it expired a minute ago, say) arrives under the key "coupon".
const couponError = computed(
    () => (form.errors as Record<string, string | undefined>).coupon,
);

// The discount code box has its own small form, separate from the order form.
const couponForm = useForm({ code: "" });

// Called with no argument by the Apply button (uses what was typed), or with a code by the suggestion buttons.
function applyCode(code?: string) {
    if (code) couponForm.code = code;

    couponForm.post(applyCoupon.url(), {
        preserveScroll: true,
        onSuccess: () => {
            couponForm.reset();
            toast.success("Discount applied");
        },
    });
}

function removeCode() {
    router.delete(removeCoupon.url(), {
        preserveScroll: true,
        onSuccess: () => toast("Discount removed"),
    });
}

// The address dialog (we reuse the same one as the address book).
const formOpen = ref(false);
const editing = ref<Address | null>(null);

function openNew() {
    editing.value = null;
    formOpen.value = true;
}

function openEdit(address: Address) {
    editing.value = address;
    formOpen.value = true;
}

// When the list of addresses changes (one was added, edited or deleted), keep the selection sensible.
watch(
    () => props.addresses,
    (now, before) => {
        const added = now.find((a) => !before.some((b) => b.id === a.id));

        if (added) {
            form.address_id = added.id; // a brand new address is selected automatically
        } else if (!now.some((a) => a.id === form.address_id)) {
            form.address_id = now[0]?.id ?? null; // the selected one disappeared: fall back to the first
        }
    },
);

const itemCount = computed(() =>
    props.lines.reduce((total, line) => total + line.quantity, 0),
);

const remainingForFree = computed(() =>
    Math.max(0, props.free_shipping_over - props.subtotal),
);

const canPlace = computed(() => form.address_id !== null && !form.processing);

function placeOrder() {
    form.post(store.url(), { preserveScroll: true });
}
</script>

<template>
    <Head title="Checkout" />

    <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
        <h1 class="text-2xl font-semibold tracking-tight">Checkout</h1>

        <!-- Problems found by the server when placing the order (sold out meanwhile, empty cart...). -->
        <Alert v-if="cartError" variant="destructive" class="mt-6">
            <CircleAlert />
            <AlertTitle>We couldn't place your order</AlertTitle>
            <AlertDescription>
                {{ cartError }}
                <Link :href="cartIndex()" class="ml-1 font-medium underline">
                    Review your cart
                </Link>
            </AlertDescription>
        </Alert>

        <div class="mt-8 grid items-start gap-8 lg:grid-cols-[1fr_24rem]">
            <div class="space-y-8">
                <!-- 1. ADDRESS -->
                <section>
                    <div class="flex items-center justify-between">
                        <h2 class="text-lg font-semibold">
                            1. Delivery address
                        </h2>
                        <Button variant="outline" size="sm" @click="openNew">
                            <Plus class="size-4" />
                            Add address
                        </Button>
                    </div>

                    <div
                        v-if="addresses.length === 0"
                        class="mt-4 rounded-xl border border-dashed border-border p-8 text-center"
                    >
                        <p class="font-medium">You have no saved address yet</p>
                        <p class="mt-1 text-sm text-muted-foreground">
                            Add one to continue.
                        </p>
                        <Button class="mt-4" @click="openNew">
                            Add your address
                        </Button>
                    </div>

                    <div v-else class="mt-4 grid gap-3 sm:grid-cols-2">
                        <label
                            v-for="address in addresses"
                            :key="address.id"
                            class="relative flex cursor-pointer flex-col rounded-xl border border-border bg-card p-4 transition-colors hover:bg-accent/40 has-checked:border-primary has-checked:bg-accent has-focus-visible:ring-2 has-focus-visible:ring-ring"
                        >
                            <input
                                v-model="form.address_id"
                                type="radio"
                                name="address"
                                :value="address.id"
                                class="sr-only"
                            />

                            <span class="flex items-center gap-2">
                                <Badge variant="secondary">
                                    {{ address.category.name }}
                                </Badge>
                                <Badge v-if="address.is_default">Default</Badge>
                            </span>
                            <span class="mt-3 font-medium">
                                {{ address.recipient_name }}
                            </span>
                            <span class="mt-1 text-sm text-muted-foreground">
                                {{ address.line }}<br />
                                {{
                                    [
                                        address.district,
                                        address.city,
                                        address.postal_code,
                                    ]
                                        .filter(Boolean)
                                        .join(", ")
                                }}
                            </span>
                            <span class="mt-1 text-sm text-muted-foreground">
                                {{ address.phone }}
                            </span>

                            <!-- Edit lives inside the label, so it must not also select the card: @click.prevent stops that -->
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                class="mt-3 self-start px-2"
                                @click.prevent="openEdit(address)"
                            >
                                <Pencil class="size-3.5" />
                                Edit
                            </Button>
                        </label>
                    </div>
                    <InputError
                        class="mt-2"
                        :message="form.errors.address_id"
                    />
                </section>

                <!-- 2. PAYMENT -->
                <section>
                    <h2 class="text-lg font-semibold">2. Payment method</h2>
                    <div class="mt-4 space-y-3">
                        <label
                            v-for="option in payment_methods"
                            :key="option.value"
                            class="flex items-start gap-3 rounded-xl border border-border bg-card p-4 transition-colors has-checked:border-primary has-checked:bg-accent has-focus-visible:ring-2 has-focus-visible:ring-ring"
                            :class="
                                option.available
                                    ? 'cursor-pointer hover:bg-accent/40'
                                    : 'cursor-not-allowed opacity-50'
                            "
                        >
                            <input
                                v-model="form.payment_method"
                                type="radio"
                                name="payment"
                                :value="option.value"
                                :disabled="!option.available"
                                class="mt-1 accent-primary"
                            />
                            <span>
                                <span class="block font-medium">
                                    {{ option.label }}
                                </span>
                                <span
                                    class="block text-sm text-muted-foreground"
                                >
                                    {{ option.description }}
                                </span>
                            </span>
                        </label>
                    </div>
                    <InputError
                        class="mt-2"
                        :message="form.errors.payment_method"
                    />
                </section>

                <!-- 3. NOTES -->
                <section>
                    <h2 class="text-lg font-semibold">
                        3. Order notes
                        <span class="text-sm font-normal text-muted-foreground">
                            (optional)
                        </span>
                    </h2>
                    <Label for="notes" class="sr-only">Order notes</Label>
                    <textarea
                        id="notes"
                        v-model="form.notes"
                        rows="3"
                        maxlength="500"
                        placeholder="Anything the courier should know? For example: call when you arrive."
                        class="mt-4 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm outline-none placeholder:text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring/50"
                    />
                    <InputError :message="form.errors.notes" />
                </section>
            </div>

            <!-- ORDER SUMMARY -->
            <Card class="lg:sticky lg:top-24">
                <CardHeader>
                    <CardTitle>Order summary</CardTitle>
                </CardHeader>

                <CardContent class="space-y-4">
                    <ul class="space-y-3">
                        <li
                            v-for="line in lines"
                            :key="line.id"
                            class="flex gap-3"
                        >
                            <div
                                class="relative h-16 w-12 shrink-0 overflow-hidden rounded-md bg-muted"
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
                                    <Shirt class="size-5 opacity-40" />
                                </div>
                                <!-- the quantity badge on the corner of the thumbnail -->
                                <span
                                    class="absolute right-0 top-0 rounded-bl-md bg-primary px-1.5 text-[10px] font-semibold text-primary-foreground"
                                >
                                    {{ line.quantity }}
                                </span>
                            </div>
                            <div class="min-w-0 flex-1 text-sm">
                                <p class="truncate font-medium">
                                    {{ line.product.name }}
                                </p>
                                <p class="text-muted-foreground">
                                    {{ line.color.name }} &middot; Size
                                    {{ line.size }}
                                </p>
                            </div>
                            <p class="text-sm font-medium">
                                {{ formatPrice(line.line_total) }}
                            </p>
                        </li>
                    </ul>

                    <Separator />

                    <!-- DISCOUNT CODE -->
                    <div class="space-y-3">
                        <!-- A coupon is applied: show it with a button to remove it -->
                        <div
                            v-if="coupon"
                            class="flex items-center justify-between gap-3 rounded-md border border-success/40 bg-success/10 px-3 py-2 text-sm"
                        >
                            <span class="flex items-center gap-2">
                                <Ticket class="size-4 text-success" />
                                <span>
                                    <span class="font-medium">
                                        {{ coupon.code }}
                                    </span>
                                    <span class="text-muted-foreground">
                                        &middot; {{ coupon.percent }}% off
                                    </span>
                                </span>
                            </span>
                            <button
                                type="button"
                                class="text-muted-foreground hover:text-foreground"
                                aria-label="Remove discount code"
                                @click="removeCode"
                            >
                                <X class="size-4" />
                            </button>
                        </div>

                        <!-- No coupon yet: a code box. @submit.prevent runs our function instead of reloading the page. -->
                        <form
                            v-else
                            class="flex gap-2"
                            @submit.prevent="applyCode()"
                        >
                            <Input
                                v-model="couponForm.code"
                                placeholder="Discount code"
                                class="uppercase"
                                autocomplete="off"
                            />
                            <Button
                                type="submit"
                                variant="outline"
                                :disabled="
                                    couponForm.processing || !couponForm.code
                                "
                            >
                                Apply
                            </Button>
                        </form>

                        <!-- The message from the apply form, or from placing the order -->
                        <InputError
                            :message="couponForm.errors.code ?? couponError"
                        />

                        <!-- The customer's own coupons, one click to apply -->
                        <div
                            v-if="!coupon && available_coupons.length"
                            class="flex flex-wrap gap-2"
                        >
                            <button
                                v-for="item in available_coupons"
                                :key="item.code"
                                type="button"
                                class="inline-flex items-center gap-1.5 rounded-full border border-dashed border-primary px-3 py-1 text-xs hover:bg-accent"
                                @click="applyCode(item.code)"
                            >
                                <Ticket class="size-3" />
                                {{ item.code }} &middot; {{ item.percent }}% off
                            </button>
                        </div>
                    </div>

                    <Separator />

                    <dl class="space-y-2 text-sm">
                        <div class="flex justify-between">
                            <dt class="text-muted-foreground">
                                Subtotal ({{ itemCount }}
                                {{ itemCount === 1 ? "item" : "items" }})
                            </dt>
                            <dd class="font-medium">
                                {{ formatPrice(subtotal) }}
                            </dd>
                        </div>

                        <!-- Only shown while a coupon is applied -->
                        <div v-if="discount > 0" class="flex justify-between">
                            <dt class="text-muted-foreground">
                                Discount ({{ coupon?.code }})
                            </dt>
                            <dd class="font-medium text-success">
                                -{{ formatPrice(discount) }}
                            </dd>
                        </div>

                        <div class="flex justify-between">
                            <dt class="text-muted-foreground">Shipping</dt>
                            <dd class="font-medium">
                                {{
                                    shipping === 0
                                        ? "Free"
                                        : formatPrice(shipping)
                                }}
                            </dd>
                        </div>
                    </dl>

                    <p
                        v-if="remainingForFree > 0"
                        class="rounded-md bg-muted px-3 py-2 text-xs text-muted-foreground"
                    >
                        Add {{ formatPrice(remainingForFree) }} more to get free
                        shipping.
                    </p>

                    <Separator />

                    <div class="flex items-baseline justify-between">
                        <span class="text-base font-semibold">Total</span>
                        <span class="text-2xl font-semibold">
                            {{ formatPrice(total) }}
                        </span>
                    </div>
                </CardContent>

                <CardFooter class="flex-col gap-3">
                    <Button
                        size="lg"
                        class="w-full"
                        :disabled="!canPlace"
                        @click="placeOrder"
                    >
                        {{
                            form.processing
                                ? "Placing your order..."
                                : form.payment_method === "stripe"
                                  ? "Continue to payment"
                                  : "Place order"
                        }}
                    </Button>
                    <p
                        v-if="form.address_id === null"
                        class="text-center text-xs text-muted-foreground"
                    >
                        Add a delivery address to place your order.
                    </p>
                    <Link
                        :href="cartIndex()"
                        class="text-center text-xs text-muted-foreground underline hover:text-foreground"
                    >
                        Back to cart
                    </Link>
                </CardFooter>
            </Card>
        </div>
    </div>

    <AddressFormDialog
        v-model:open="formOpen"
        :categories="categories"
        :address="editing"
    />
</template>
