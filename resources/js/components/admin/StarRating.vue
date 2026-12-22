<script setup lang="ts">
import { Star } from "@lucide/vue";

// Shows 5 stars with `value` of them filled.
// With `editable`, each star becomes a button and clicking one emits "update" with its number (1 to 5).
withDefaults(
    defineProps<{
        value: number;
        editable?: boolean;
        size?: string; // a Tailwind size class, e.g. "size-4"
    }>(),
    { editable: false, size: "size-4" },
);

const emit = defineEmits<{ (e: "update", value: number): void }>();
</script>

<template>
    <div class="flex items-center gap-0.5" :aria-label="`${value} out of 5`">
        <!-- <component :is> renders a <button> when editable and a plain <span> when not -->
        <component
            :is="editable ? 'button' : 'span'"
            v-for="n in 5"
            :key="n"
            :type="editable ? 'button' : undefined"
            @click="editable && emit('update', n)"
        >
            <Star
                :class="[
                    size,
                    n <= value
                        ? 'fill-primary text-primary'
                        : 'text-muted-foreground/40',
                ]"
            />
        </component>
    </div>
</template>
