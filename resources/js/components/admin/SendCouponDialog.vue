<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { Loader2, Search, X } from "@lucide/vue";
import { useDebounceFn } from "@vueuse/core";
import { computed, ref, watch } from "vue";
import {
    customers,
    store,
} from "@/actions/App/Http/Controllers/Admin/CouponController";
import InputError from "@/components/InputError.vue";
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
import { Label } from "@/components/ui/label";
import { formatPrice } from "@/lib/format";
import type { CustomerOption } from "@/types/admin";

const open = defineModel<boolean>("open", { required: true });

const form = useForm({
    user_id: null as number | null,
    code: "", // optional custom code. Empty = the server generates one
    percent: "10",
    max_discount: "",
    min_subtotal: "",
    days: "30",
});

// THE CUSTOMER SEARCH
const chosen = ref<CustomerOption | null>(null); // the customer picked from the results
const term = ref(""); // what the admin is typing
const results = ref<CustomerOption[]>([]);
const searching = ref(false);
const cache = new Map<string, CustomerOption[]>();
let abortController: AbortController | null = null;
let latest = 0; // a counter: every search gets a number, so a slow old answer can't replace a newer one

const search = useDebounceFn(async () => {
    const query = term.value.trim().toLowerCase();

    if (query.length < 2) {
        abortController?.abort();
        results.value = [];
        searching.value = false;
        return;
    }

    const cached = cache.get(query);
    if (cached) {
        results.value = cached;
        searching.value = false;
        return;
    }

    abortController?.abort();
    abortController = new AbortController();

    const id = ++latest;
    searching.value = true;

    try {
        const response = await fetch(
            `${customers.url()}?q=${encodeURIComponent(query)}`,
            {
                headers: { Accept: "application/json" }, // ask for JSON, not an HTML page
                signal: abortController.signal,
            },
        );

        if (!response.ok) throw new Error(`Search failed: ${response.status}`);

        const data: CustomerOption[] = await response.json();

        if (id === latest) {
            cache.set(query, data);
            results.value = data; // ignore the answer if a newer search has started
        }
    } catch (err) {
        if ((err as Error).name !== "AbortError" && id === latest) {
            results.value = [];
        }
    } finally {
        if (id === latest) searching.value = false;
    }
}, 200);

watch(term, (val) => {
    if (val.trim().length < 2) {
        abortController?.abort();
        results.value = [];
        searching.value = false;
    }
    search();
});

function choose(customer: CustomerOption) {
    chosen.value = customer;
    form.user_id = customer.id;
    term.value = "";
    results.value = [];
}

function clearChoice() {
    chosen.value = null;
    form.user_id = null;
}

// Every time the dialog opens, start clean.
watch(open, (isOpen) => {
    if (!isOpen) return;

    abortController?.abort();
    searching.value = false;
    form.reset(); // back to the starting values above (this also empties the custom code)
    form.clearErrors();
    chosen.value = null;
    term.value = "";
    results.value = [];
});

// A plain-language summary of what is about to be sent, so the admin can double check.
const summary = computed(() => {
    if (!chosen.value || !form.percent) return null;

    const parts = [`${chosen.value.name} will receive ${form.percent}% off`];

    if (form.max_discount)
        parts.push(`up to ${formatPrice(Number(form.max_discount))}`);

    if (form.min_subtotal && Number(form.min_subtotal) > 0)
        parts.push(
            `on orders of ${formatPrice(Number(form.min_subtotal))} or more`,
        );

    // The code as it will be saved (the server turns it into capitals too).
    const code = form.code.trim().toUpperCase();

    return `${parts.join(", ")}, valid for ${form.days || "?"} days${code ? `, code ${code}` : ""}.`;
});

function submit() {
    form.post(store.url(), {
        preserveScroll: true,
        onSuccess: () => (open.value = false), // the server's "Coupon ... was sent" message appears as a toast
    });
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>Send a coupon</DialogTitle>
                <DialogDescription>
                    The customer gets an email with the code. It works once,
                    only for them.
                </DialogDescription>
            </DialogHeader>

            <form class="space-y-5" @submit.prevent="submit">
                <!-- CUSTOMER -->
                <div class="space-y-2">
                    <Label for="customer-search">Customer</Label>

                    <div
                        v-if="chosen"
                        class="flex items-center justify-between rounded-md border border-border bg-muted/50 px-3 py-2 text-sm"
                    >
                        <span>
                            <span class="font-medium">{{ chosen.name }}</span>
                            <span class="block text-xs text-muted-foreground">
                                {{ chosen.email }}
                            </span>
                        </span>
                        <button
                            type="button"
                            class="text-muted-foreground hover:text-foreground"
                            aria-label="Choose another customer"
                            @click="clearChoice"
                        >
                            <X class="size-4" />
                        </button>
                    </div>

                    <div v-else class="relative">
                        <!-- Dedicated wrapper so the icon only centers relative to the Input -->
                        <div class="relative">
                            <Search
                                class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground"
                            />
                            <Input
                                id="customer-search"
                                v-model="term"
                                class="pl-9 pr-9"
                                placeholder="Search by name or email"
                                autocomplete="off"
                            />
                            <Loader2
                                v-if="searching"
                                class="pointer-events-none absolute right-3 top-1/2 size-4 -translate-y-1/2 animate-spin text-muted-foreground"
                            />
                        </div>

                        <!-- Dropdown results -->
                        <ul
                            v-if="results.length"
                            class="absolute z-10 mt-1 max-h-60 w-full overflow-y-auto rounded-md border border-border bg-popover p-1 text-popover-foreground shadow-md"
                        >
                            <li v-for="customer in results" :key="customer.id">
                                <button
                                    type="button"
                                    class="w-full rounded-sm px-2.5 py-1.5 text-left text-sm transition-colors hover:bg-accent hover:text-accent-foreground focus:bg-accent focus:outline-none"
                                    @click="choose(customer)"
                                >
                                    <div class="font-medium">
                                        {{ customer.name }}
                                    </div>
                                    <div class="text-xs text-muted-foreground">
                                        {{ customer.email }}
                                    </div>
                                </button>
                            </li>
                        </ul>

                        <!-- Floating empty state (matches dropdown styling & prevents layout shift) -->
                        <div
                            v-else-if="term.trim().length >= 2 && !searching"
                            class="absolute z-10 mt-1 w-full rounded-md border border-border bg-popover px-3 py-2.5 text-xs text-muted-foreground shadow-md"
                        >
                            No customers found.
                        </div>
                    </div>

                    <InputError :message="form.errors.user_id" />
                </div>

                <!-- CUSTOM CODE -->
                <div class="space-y-2">
                    <Label for="coupon-code">
                        Custom code
                        <span class="text-muted-foreground">(optional)</span>
                    </Label>
                    <!-- "uppercase" only changes how it LOOKS while typing; the server saves it in capitals anyway -->
                    <Input
                        id="coupon-code"
                        v-model="form.code"
                        class="font-mono uppercase"
                        maxlength="40"
                        autocomplete="off"
                        placeholder="Leave empty for an automatic code"
                    />
                    <p class="text-xs text-muted-foreground">
                        Letters, numbers, dashes and underscores. Only this
                        customer can use it, and they can type it in any case.
                    </p>
                    <InputError :message="form.errors.code" />
                </div>

                <!-- THE DISCOUNT -->
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-2">
                        <Label for="coupon-percent">Discount (%)</Label>
                        <Input
                            id="coupon-percent"
                            v-model="form.percent"
                            type="number"
                            min="1"
                            max="100"
                            step="1"
                            inputmode="numeric"
                        />
                        <InputError :message="form.errors.percent" />
                    </div>

                    <div class="space-y-2">
                        <Label for="coupon-days">Valid for (days)</Label>
                        <Input
                            id="coupon-days"
                            v-model="form.days"
                            type="number"
                            min="1"
                            max="365"
                            step="1"
                            inputmode="numeric"
                        />
                        <InputError :message="form.errors.days" />
                    </div>

                    <div class="space-y-2">
                        <Label for="coupon-max">
                            Maximum discount
                            <span class="text-muted-foreground">
                                (optional)
                            </span>
                        </Label>
                        <Input
                            id="coupon-max"
                            v-model="form.max_discount"
                            type="number"
                            min="1"
                            step="0.01"
                            inputmode="decimal"
                            placeholder="No limit"
                        />
                        <InputError :message="form.errors.max_discount" />
                    </div>

                    <div class="space-y-2">
                        <Label for="coupon-min">
                            Minimum order
                            <span class="text-muted-foreground">
                                (optional)
                            </span>
                        </Label>
                        <Input
                            id="coupon-min"
                            v-model="form.min_subtotal"
                            type="number"
                            min="0"
                            step="0.01"
                            inputmode="decimal"
                            placeholder="No minimum"
                        />
                        <InputError :message="form.errors.min_subtotal" />
                    </div>
                </div>

                <p v-if="summary" class="rounded-md bg-muted p-3 text-sm">
                    {{ summary }}
                </p>
                <p
                    v-if="Number(form.percent) > 50"
                    class="text-xs text-destructive"
                >
                    That is a big discount. Double check the percentage before
                    sending.
                </p>

                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="open = false"
                    >
                        Cancel
                    </Button>
                    <Button type="submit" :disabled="form.processing">
                        {{ form.processing ? "Sending..." : "Send coupon" }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
