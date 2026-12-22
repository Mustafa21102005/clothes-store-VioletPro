<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import { toast } from "vue-sonner";
import {
    destroy,
    store,
} from "@/actions/App/Http/Controllers/Admin/ProductVariantController";
import VariantRow from "@/components/admin/VariantRow.vue";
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
import type {
    AdminColorSummary,
    AdminVariant,
    SizeOptions,
} from "@/types/admin";

const props = defineProps<{
    productId: number;
    color: AdminColorSummary;
    sizeOptions: SizeOptions;
}>();

// How much stock the sizes you add will start with. Text, because it lives in an <input>.
const startStock = ref("10");

// The sizes this color already has, to hide them from the "add" chips.
const present = computed(
    () => new Set(props.color.variants.map((variant) => variant.size)),
);

// The allowed sizes this color does NOT have yet, in two groups.
const missingTops = computed(() =>
    props.sizeOptions.tops.filter((size) => !present.value.has(size)),
);
const missingBottoms = computed(() =>
    props.sizeOptions.bottoms.filter((size) => !present.value.has(size)),
);

const totalStock = computed(() =>
    props.color.variants.reduce((total, variant) => total + variant.stock, 0),
);

// ADDING sizes: one function for the chips (one size) and the quick buttons (several).
function add(sizes: string[]) {
    router.post(
        store.url({ product: props.productId, color: props.color.id }),
        { sizes, stock: startStock.value },
        {
            preserveScroll: true,
            // The server's success message appears as a toast by itself. We only show failures.
            onError: (errors) =>
                toast.error(
                    Object.values(errors)[0] ?? "Could not add the sizes.",
                ),
        },
    );
}

// REMOVING a size asks first, because its stock number would be lost.
const removing = ref<AdminVariant | null>(null);

const removeOpen = computed({
    get: () => removing.value !== null,
    set: (open: boolean) => {
        if (!open) removing.value = null;
    },
});

function confirmRemove() {
    if (!removing.value) return;

    router.delete(
        destroy.url({
            product: props.productId,
            color: props.color.id,
            variant: removing.value.id,
        }),
        {
            preserveScroll: true,
            onFinish: () => (removing.value = null),
        },
    );
}

const chipClass =
    "rounded-md border border-dashed border-border px-2.5 py-1 text-xs text-muted-foreground transition-colors hover:border-primary hover:text-foreground";
</script>

<template>
    <div class="mt-4 border-t border-border pt-4">
        <div class="flex items-center justify-between">
            <h4 class="text-sm font-semibold">Sizes and stock</h4>
            <span class="text-xs text-muted-foreground">
                {{ totalStock }} in stock in total
            </span>
        </div>

        <p
            v-if="color.variants.length === 0"
            class="mt-3 rounded-lg border border-dashed border-border px-3 py-4 text-center text-sm text-muted-foreground"
        >
            No sizes yet. Add some below. A product needs at least one size
            before it can be shown in the store.
        </p>

        <div v-else class="mt-3 space-y-2">
            <div
                class="grid grid-cols-[3.5rem_1fr_1fr_auto] gap-3 text-xs text-muted-foreground sm:grid-cols-[4rem_7rem_9rem_auto]"
            >
                <span>Size</span>
                <span>Stock</span>
                <span>
                    Own price
                    <span class="hidden sm:inline">(optional)</span>
                </span>
                <span class="w-18" />
            </div>

            <VariantRow
                v-for="variant in color.variants"
                :key="variant.id"
                :product-id="productId"
                :color-id="color.id"
                :variant="variant"
                @remove="removing = $event"
            />
        </div>

        <!-- ADD SIZES -->
        <div class="mt-4 space-y-3 rounded-lg bg-muted/50 p-3">
            <div class="flex flex-wrap items-center gap-3">
                <Label :for="`start-stock-${color.id}`" class="text-xs">
                    New sizes start with
                </Label>
                <Input
                    :id="`start-stock-${color.id}`"
                    v-model="startStock"
                    type="number"
                    min="0"
                    step="1"
                    inputmode="numeric"
                    class="h-8 w-20"
                />
                <span class="text-xs text-muted-foreground">in stock</span>
            </div>

            <div class="flex flex-wrap gap-2">
                <Button
                    type="button"
                    size="sm"
                    variant="outline"
                    @click="add(sizeOptions.standard_tops)"
                >
                    Add {{ sizeOptions.standard_tops[0] }} to
                    {{
                        sizeOptions.standard_tops[
                            sizeOptions.standard_tops.length - 1
                        ]
                    }}
                </Button>
                <Button
                    type="button"
                    size="sm"
                    variant="outline"
                    @click="add(sizeOptions.standard_bottoms)"
                >
                    Add waist {{ sizeOptions.standard_bottoms[0] }} to
                    {{
                        sizeOptions.standard_bottoms[
                            sizeOptions.standard_bottoms.length - 1
                        ]
                    }}
                </Button>
            </div>

            <!-- One chip for every size this color does not have yet -->
            <div
                v-if="missingTops.length || missingBottoms.length"
                class="space-y-2"
            >
                <div
                    v-if="missingTops.length"
                    class="flex flex-wrap items-center gap-2"
                >
                    <span class="w-20 text-xs text-muted-foreground"
                        >Letter sizes</span
                    >
                    <button
                        v-for="size in missingTops"
                        :key="size"
                        type="button"
                        :class="chipClass"
                        @click="add([size])"
                    >
                        + {{ size }}
                    </button>
                </div>
                <div
                    v-if="missingBottoms.length"
                    class="flex flex-wrap items-center gap-2"
                >
                    <span class="w-20 text-xs text-muted-foreground"
                        >Waist sizes</span
                    >
                    <button
                        v-for="size in missingBottoms"
                        :key="size"
                        type="button"
                        :class="chipClass"
                        @click="add([size])"
                    >
                        + {{ size }}
                    </button>
                </div>
            </div>
        </div>

        <Dialog v-model:open="removeOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Remove size {{ removing?.size }}?</DialogTitle>
                    <DialogDescription>
                        Its stock ({{ removing?.stock }}) is lost, and it
                        disappears from customers' carts. Past orders keep their
                        details.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <Button variant="outline" @click="removing = null">
                        Keep it
                    </Button>
                    <Button variant="destructive" @click="confirmRemove">
                        Yes, remove
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
