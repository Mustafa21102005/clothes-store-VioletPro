<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { Check, Trash2 } from "@lucide/vue";
import { computed, ref, watch } from "vue";
import { toast } from "vue-sonner";
import { update } from "@/actions/App/Http/Controllers/Admin/ProductVariantController";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import type { AdminVariant } from "@/types/admin";

const props = defineProps<{
    productId: number;
    colorId: number;
    variant: AdminVariant;
}>();

const emit = defineEmits<{ remove: [variant: AdminVariant] }>();

// The two boxes hold TEXT while the admin types. They start from the saved values.
const stock = ref(String(props.variant.stock));
const price = ref(
    props.variant.price !== null ? String(props.variant.price) : "",
);

const saved = ref(false); // true for a moment after a successful save, to show the check mark

// What the server currently has, as text, to compare with what is typed.
const savedPrice = computed(() =>
    props.variant.price !== null ? String(props.variant.price) : "",
);

const dirty = computed(
    () =>
        stock.value !== String(props.variant.stock) ||
        price.value !== savedPrice.value,
);

// If the saved numbers change (after the page's data refreshes), put them in the boxes.
watch(
    () => [props.variant.stock, props.variant.price],
    () => {
        stock.value = String(props.variant.stock);
        price.value = savedPrice.value;
    },
);

// Runs when a box loses focus after a change, or when Enter is pressed.
function save() {
    if (!dirty.value) return;

    router.patch(
        // Routes with three ids take an object whose keys are the placeholder names in the URL.
        update.url({
            product: props.productId,
            color: props.colorId,
            variant: props.variant.id,
        }),
        { stock: stock.value, price: price.value },
        {
            preserveScroll: true,
            preserveState: true,
            only: ["colors", "has_variants"], // ask the server only for what changes, not the whole page
            onSuccess: () => {
                saved.value = true;
                setTimeout(() => (saved.value = false), 1500);
            },
            // Show the problem and put the last good numbers back, so the screen never lies about what is saved.
            onError: (errors) => {
                toast.error(
                    errors.stock ?? errors.price ?? "Could not save this size.",
                );
                stock.value = String(props.variant.stock);
                price.value = savedPrice.value;
            },
        },
    );
}

// Pressing Enter leaves the box, which triggers the "change" event and therefore save().
const leave = (event: KeyboardEvent) =>
    (event.target as HTMLInputElement).blur();
</script>

<template>
    <div
        class="grid grid-cols-[3.5rem_1fr_1fr_auto] items-center gap-3 sm:grid-cols-[4rem_7rem_9rem_auto]"
    >
        <span class="text-sm font-medium">{{ variant.size }}</span>

        <Input
            v-model="stock"
            type="number"
            min="0"
            step="1"
            inputmode="numeric"
            aria-label="Stock"
            :class="Number(stock) === 0 ? 'border-destructive/50' : ''"
            @change="save"
            @keydown.enter.prevent="leave"
        />

        <Input
            v-model="price"
            type="number"
            min="0"
            step="0.01"
            inputmode="decimal"
            placeholder="Product price"
            aria-label="Own price for this size"
            @change="save"
            @keydown.enter.prevent="leave"
        />

        <div class="flex items-center justify-end gap-1">
            <Check
                v-if="saved"
                class="size-4 text-success"
                aria-label="Saved"
            />
            <Button
                variant="ghost"
                size="icon"
                class="size-8 text-muted-foreground hover:text-destructive"
                :aria-label="`Remove size ${variant.size}`"
                @click="emit('remove', variant)"
            >
                <Trash2 class="size-4" />
            </Button>
        </div>
    </div>
</template>
