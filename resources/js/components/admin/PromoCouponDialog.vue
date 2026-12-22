<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { computed, watch } from "vue";
import { storePromo } from "@/actions/App/Http/Controllers/Admin/CouponController";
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

const open = defineModel<boolean>("open", { required: true });

const form = useForm({
    code: "",
    percent: "10",
    max_discount: "",
    min_subtotal: "",
    expires_at: "",
    max_uses: "",
    once_per_customer: true, // ticked by default: without it, one customer could use the code on EVERY order
});

// The code is typed in capitals, with only the characters the server accepts.
watch(
    () => form.code,
    (value) => {
        const clean = value.toUpperCase().replace(/[^A-Z0-9_-]/g, "");

        if (clean !== value) form.code = clean;
    },
);

// Every time the dialog opens, start clean.
watch(open, (isOpen) => {
    if (!isOpen) return;

    form.reset();
    form.clearErrors();
});

// Today's date as "YYYY-MM-DD", so the date picker can't choose a day in the past.
const today = new Date().toISOString().slice(0, 10);

// A plain-language summary of what is about to go live, so the admin can double check.
const summary = computed(() => {
    if (!form.code || !form.percent) return null;

    const parts = [`${form.code} gives ${form.percent}% off`];

    if (form.max_discount)
        parts.push(`up to ${formatPrice(Number(form.max_discount))}`);

    if (form.min_subtotal && Number(form.min_subtotal) > 0)
        parts.push(
            `on orders of ${formatPrice(Number(form.min_subtotal))} or more`,
        );

    const rules = [
        form.once_per_customer
            ? "once per customer"
            : "as often as a customer likes",
        form.max_uses
            ? `${form.max_uses} uses in total`
            : "no limit on total uses",
        form.expires_at ? `until ${form.expires_at}` : "no end date",
    ];

    return `${parts.join(", ")}. Anyone can use it: ${rules.join(", ")}.`;
});

function submit() {
    form.post(storePromo.url(), {
        preserveScroll: true,
        onSuccess: () => (open.value = false), // the server's "Promo code ... is live" message appears as a toast
    });
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>Create a promo code</DialogTitle>
                <DialogDescription>
                    A public code anyone can type at checkout, for example for a
                    partner or a campaign. Nothing is emailed.
                </DialogDescription>
            </DialogHeader>

            <form class="space-y-5" @submit.prevent="submit">
                <div class="space-y-2">
                    <Label for="promo-code">Code</Label>
                    <Input
                        id="promo-code"
                        v-model="form.code"
                        class="font-mono uppercase"
                        placeholder="JOHN10"
                        maxlength="40"
                        autocomplete="off"
                    />
                    <p class="text-xs text-muted-foreground">
                        Capital letters, numbers, dashes and underscores.
                        Customers can type it in any case.
                    </p>
                    <InputError :message="form.errors.code" />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-2">
                        <Label for="promo-percent">Discount (%)</Label>
                        <Input
                            id="promo-percent"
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
                        <Label for="promo-expires">
                            Ends on
                            <span class="text-muted-foreground">
                                (optional)
                            </span>
                        </Label>
                        <Input
                            id="promo-expires"
                            v-model="form.expires_at"
                            type="date"
                            :min="today"
                        />
                        <InputError :message="form.errors.expires_at" />
                    </div>

                    <div class="space-y-2">
                        <Label for="promo-max">
                            Maximum discount
                            <span class="text-muted-foreground">
                                (optional)
                            </span>
                        </Label>
                        <Input
                            id="promo-max"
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
                        <Label for="promo-min">
                            Minimum order
                            <span class="text-muted-foreground">
                                (optional)
                            </span>
                        </Label>
                        <Input
                            id="promo-min"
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

                <div class="space-y-2">
                    <Label for="promo-uses">
                        Total uses
                        <span class="text-muted-foreground">(optional)</span>
                    </Label>
                    <Input
                        id="promo-uses"
                        v-model="form.max_uses"
                        type="number"
                        min="1"
                        step="1"
                        inputmode="numeric"
                        placeholder="Unlimited"
                        class="sm:w-48"
                    />
                    <p class="text-xs text-muted-foreground">
                        How many orders can use the code in total, across all
                        customers. Leave empty for unlimited.
                    </p>
                    <InputError :message="form.errors.max_uses" />
                </div>

                <label class="flex items-start gap-2 text-sm">
                    <input
                        v-model="form.once_per_customer"
                        type="checkbox"
                        class="mt-0.5 size-4 accent-primary"
                    />
                    <span>
                        Each customer can use it only once
                        <span class="block text-xs text-muted-foreground">
                            Untick it to let the same customer use the code on
                            every order.
                        </span>
                    </span>
                </label>

                <p v-if="summary" class="rounded-md bg-muted p-3 text-sm">
                    {{ summary }}
                </p>
                <p
                    v-if="Number(form.percent) > 50"
                    class="text-xs text-destructive"
                >
                    That is a big discount, and everyone can use it. Double
                    check the percentage.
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
                        {{ form.processing ? "Creating..." : "Create code" }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
