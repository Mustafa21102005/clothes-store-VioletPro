<script setup lang="ts">
import { Star } from "@lucide/vue";

withDefaults(
    defineProps<{
        value: number; // can have decimals: 4.3 fills the fifth star by 30%
        size?: "sm" | "md" | "lg";
    }>(),
    { size: "md" },
);

const sizes = { sm: "size-3.5", md: "size-4", lg: "size-5" };
</script>

<template>
    <!--
        Two layers of five stars on top of each other: faint ones at the back, and accent-colored ones in front
        that are cut off at (value / 5) of the width. That is how 4.3 becomes four full stars and a bit of the fifth.
    -->
    <span
        class="relative inline-flex"
        role="img"
        :aria-label="`${value} out of 5 stars`"
    >
        <span class="flex gap-0.5 text-muted-foreground/30">
            <Star
                v-for="n in 5"
                :key="n"
                class="shrink-0 fill-current"
                :class="sizes[size]"
            />
        </span>
        <span
            class="absolute inset-y-0 left-0 flex gap-0.5 overflow-hidden text-primary"
            :style="{ width: `${(value / 5) * 100}%` }"
        >
            <Star
                v-for="n in 5"
                :key="n"
                class="shrink-0 fill-current"
                :class="sizes[size]"
            />
        </span>
    </span>
</template>
