<script setup lang="ts">
import type { Component } from "vue";

defineProps<{
    label: string;
    value: string | number;
    hint?: string;
    icon: Component;
    alert?: boolean;
}>();
</script>

<template>
    <div
        class="rounded-xl border bg-card p-5"
        :class="alert ? 'border-destructive/50' : 'border-border'"
    >
        <div class="flex items-center justify-between">
            <p class="text-sm text-muted-foreground">{{ label }}</p>
            <span
                class="flex size-9 items-center justify-center rounded-full"
                :class="
                    alert
                        ? 'bg-destructive/10 text-destructive'
                        : 'bg-primary/15'
                "
            >
                <component :is="icon" class="size-4" />
            </span>
        </div>
        <p class="mt-3 text-3xl font-semibold tracking-tight">{{ value }}</p>
        <p v-if="hint" class="mt-1 text-xs text-muted-foreground">{{ hint }}</p>
    </div>
</template>
