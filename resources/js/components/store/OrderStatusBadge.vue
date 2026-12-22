<script setup lang="ts">
import { computed } from "vue";
import { Badge } from "@/components/ui/badge";

const props = defineProps<{ status: string; label: string }>();

const colors = computed(
    () =>
        ({
            pending: "bg-muted text-muted-foreground",
            processing: "bg-primary/20 text-foreground",
            shipped: "bg-primary text-primary-foreground",
            delivered: "bg-success/15 text-success",
            cancelled: "bg-destructive/10 text-destructive",
        })[props.status] ?? "bg-muted text-muted-foreground", // unknown status: the quiet default
);
</script>

<template>
    <Badge :class="[colors, 'border-transparent']">{{ label }}</Badge>
</template>
