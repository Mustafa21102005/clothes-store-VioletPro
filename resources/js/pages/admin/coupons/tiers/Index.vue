<script setup lang="ts">
import { Head, router } from "@inertiajs/vue3";
import { Pencil, Plus, Trash2 } from "@lucide/vue";
import { computed, ref } from "vue";
import { destroy } from "@/actions/App/Http/Controllers/Admin/CouponTierController";
import CouponTabs from "@/components/admin/CouponTabs.vue";
import TierDialog from "@/components/admin/TierDialog.vue";
import { Button } from "@/components/ui/button";
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from "@/components/ui/dialog";
import AdminLayout from "@/layouts/AdminLayout.vue";
import { formatPrice } from "@/lib/format";
import type { AdminTier } from "@/types/admin";

defineOptions({ layout: AdminLayout });

defineProps<{
    tiers: AdminTier[];
    valid_days: number;
}>();

// ADD / EDIT
const formOpen = ref(false);
const editing = ref<AdminTier | null>(null);

function openNew() {
    editing.value = null;
    formOpen.value = true;
}

function openEdit(tier: AdminTier) {
    editing.value = tier;
    formOpen.value = true;
}

// DELETE
const deleting = ref<AdminTier | null>(null);

const deleteOpen = computed({
    get: () => deleting.value !== null,
    set: (open: boolean) => {
        if (!open) deleting.value = null;
    },
});

function confirmDelete() {
    if (!deleting.value) return;

    router.delete(destroy.url(deleting.value.id), {
        preserveScroll: true,
        onFinish: () => (deleting.value = null),
    });
}
</script>

<template>
    <Head title="Reward tiers" />

    <div class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">
                    Reward tiers
                </h1>
                <p class="mt-1 max-w-xl text-sm text-muted-foreground">
                    When an order is delivered, the customer earns a coupon for
                    the best tier their order reached. It's valid for
                    {{ valid_days }} days.
                </p>
            </div>
            <Button @click="openNew">
                <Plus class="size-4" />
                Add tier
            </Button>
        </div>

        <CouponTabs active="tiers" />

        <p
            v-if="tiers.length === 0"
            class="rounded-xl border border-dashed border-border py-12 text-center text-sm text-muted-foreground"
        >
            No tiers yet, so customers don't earn rewards. The rewards band on
            the homepage is hidden too.
        </p>

        <ul
            v-else
            class="divide-y divide-border rounded-xl border border-border bg-card"
        >
            <li
                v-for="tier in tiers"
                :key="tier.id"
                class="flex flex-wrap items-center gap-4 px-5 py-4"
            >
                <div class="min-w-0 flex-1">
                    <!-- The rule in plain words, so you can check it reads right -->
                    <p class="font-medium">
                        Spend {{ formatPrice(tier.min_subtotal) }} or more
                        <span class="text-muted-foreground">&rarr;</span>
                        {{ tier.percent }}% off the next order
                    </p>
                    <p class="text-sm text-muted-foreground">
                        {{
                            tier.max_discount !== null
                                ? `Up to ${formatPrice(tier.max_discount)} off`
                                : "No maximum discount"
                        }}
                    </p>
                </div>

                <div class="flex gap-1">
                    <Button variant="ghost" size="sm" @click="openEdit(tier)">
                        <Pencil class="size-4" />
                        Edit
                    </Button>
                    <Button
                        variant="ghost"
                        size="sm"
                        class="text-muted-foreground hover:text-destructive"
                        @click="deleting = tier"
                    >
                        <Trash2 class="size-4" />
                        Delete
                    </Button>
                </div>
            </li>
        </ul>

        <p class="text-xs text-muted-foreground">
            The amount counts the items only (after any discount, without
            shipping). Changing a tier affects future rewards. Coupons already
            sent keep the numbers they were created with.
        </p>
    </div>

    <TierDialog v-model:open="formOpen" :tier="editing" />

    <Dialog v-model:open="deleteOpen">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Delete this tier?</DialogTitle>
                <DialogDescription>
                    Orders of
                    {{ deleting ? formatPrice(deleting.min_subtotal) : "" }}
                    will stop earning this reward. Coupons already sent are not
                    affected.
                </DialogDescription>
            </DialogHeader>
            <DialogFooter>
                <Button variant="outline" @click="deleting = null">
                    Keep it
                </Button>
                <Button variant="destructive" @click="confirmDelete">
                    Yes, delete
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
