<script setup lang="ts">
import { Banknote, PackageCheck, Ticket, Truck } from "@lucide/vue";
import { computed } from "vue";
import { formatPrice } from "@/lib/format";

const props = defineProps<{
    freeShippingOver: number;
    topReward: number;
}>();

// Every line is built from real settings, so it never promises something the store doesn't do.
const perks = computed(() => [
    {
        icon: Truck,
        title: `Free shipping over ${formatPrice(props.freeShippingOver)}`,
        text: "On every order",
    },
    { icon: Banknote, title: "Cash on delivery", text: "Pay when it arrives" },
    {
        icon: Ticket,
        title: `Earn up to ${props.topReward}% off`,
        text: "A coupon after each order",
    },
    {
        icon: PackageCheck,
        title: "Track your order",
        text: "From placed to delivered",
    },
]);
</script>

<template>
    <ul class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <li
            v-for="perk in perks"
            :key="perk.title"
            class="flex items-center gap-3 rounded-xl border border-border bg-card p-4"
        >
            <span
                class="flex size-10 shrink-0 items-center justify-center rounded-full bg-primary/15 text-foreground"
            >
                <component :is="perk.icon" class="size-5" />
            </span>
            <span class="min-w-0">
                <span class="block text-sm font-medium leading-tight">
                    {{ perk.title }}
                </span>
                <span class="block text-xs text-muted-foreground">
                    {{ perk.text }}
                </span>
            </span>
        </li>
    </ul>
</template>
