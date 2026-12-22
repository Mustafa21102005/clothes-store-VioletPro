<script setup lang="ts">
import StoreFooter from "@/components/store/StoreFooter.vue";
import StoreHeader from "@/components/store/StoreHeader.vue";
import { Toaster } from "@/components/ui/sonner";
</script>

<template>
    <div class="flex min-h-screen flex-col bg-background text-foreground">
        <StoreHeader />

        <main class="flex-1">
            <slot />
        </main>

        <StoreFooter />

        <Toaster />
    </div>
</template>
