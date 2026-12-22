<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { index as couponsIndex } from "@/routes/admin/coupons";
import { index as tiersIndex } from "@/routes/admin/coupons/tiers";

defineProps<{ active: "coupons" | "tiers" }>();

const tabClass = (selected: boolean) =>
    selected
        ? "border-primary text-foreground"
        : "border-transparent text-muted-foreground hover:text-foreground";
</script>

<template>
    <!-- -mb-px pulls each tab's bottom border over the line under the nav, so the active tab looks attached to it -->
    <nav class="flex gap-1 border-b border-border">
        <Link
            :href="couponsIndex()"
            class="-mb-px border-b-2 px-4 py-2 text-sm font-medium transition-colors"
            :class="tabClass(active === 'coupons')"
        >
            Coupons
        </Link>
        <Link
            :href="tiersIndex()"
            class="-mb-px border-b-2 px-4 py-2 text-sm font-medium transition-colors"
            :class="tabClass(active === 'tiers')"
        >
            Reward tiers
        </Link>
    </nav>
</template>
