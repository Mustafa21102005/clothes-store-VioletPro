<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { watch } from "vue";
import {
    store,
    update,
} from "@/actions/App/Http/Controllers/Admin/CouponTierController";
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
import type { AdminTier } from "@/types/admin";

const props = defineProps<{
    tier: AdminTier | null; // the tier being edited, or null to add a new one
}>();

const open = defineModel<boolean>("open", { required: true });

const form = useForm({ min_subtotal: "", percent: "", max_discount: "" });

// Every time the dialog opens, fill it with the tier being edited, or clear it.
watch(open, (isOpen) => {
    if (!isOpen) return;

    form.clearErrors();
    form.min_subtotal = props.tier ? String(props.tier.min_subtotal) : "";
    form.percent = props.tier ? String(props.tier.percent) : "";
    form.max_discount =
        props.tier?.max_discount != null ? String(props.tier.max_discount) : "";
});

function submit() {
    const options = {
        preserveScroll: true,
        onSuccess: () => (open.value = false),
    };

    if (props.tier) {
        form.put(update.url(props.tier.id), options);
    } else {
        form.post(store.url(), options);
    }
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>
                    {{ tier ? "Edit tier" : "Add a tier" }}
                </DialogTitle>
                <DialogDescription>
                    Customers who spend at least this amount on an order earn
                    this reward.
                </DialogDescription>
            </DialogHeader>

            <form class="space-y-5" @submit.prevent="submit">
                <div class="space-y-2">
                    <Label for="tier-min">Spend at least</Label>
                    <Input
                        id="tier-min"
                        v-model="form.min_subtotal"
                        type="number"
                        min="1"
                        step="0.01"
                        inputmode="decimal"
                        placeholder="100"
                    />
                    <InputError :message="form.errors.min_subtotal" />
                </div>

                <div class="space-y-2">
                    <Label for="tier-percent">
                        Reward (% off the next order)
                    </Label>
                    <Input
                        id="tier-percent"
                        v-model="form.percent"
                        type="number"
                        min="1"
                        max="100"
                        step="1"
                        inputmode="numeric"
                        placeholder="10"
                    />
                    <InputError :message="form.errors.percent" />
                </div>

                <div class="space-y-2">
                    <Label for="tier-max">
                        Maximum discount
                        <span class="text-muted-foreground">(optional)</span>
                    </Label>
                    <Input
                        id="tier-max"
                        v-model="form.max_discount"
                        type="number"
                        min="1"
                        step="0.01"
                        inputmode="decimal"
                        placeholder="No limit"
                    />
                    <InputError :message="form.errors.max_discount" />
                </div>

                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="open = false"
                    >
                        Cancel
                    </Button>
                    <Button type="submit" :disabled="form.processing">
                        {{ tier ? "Save tier" : "Add tier" }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
