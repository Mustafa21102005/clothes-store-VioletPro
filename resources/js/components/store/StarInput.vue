<script setup lang="ts">
import { Star } from "@lucide/vue";
import { ref } from "vue";

// defineModel makes v-model work on this component: the chosen rating (0 = nothing chosen yet).
const model = defineModel<number>({ default: 0 });

defineProps<{ label: string }>(); // the name of the group, for screen readers

const hover = ref(0); // the star under the mouse, so hovering previews the rating (0 = none)

const words = ["", "Poor", "Fair", "Good", "Very good", "Excellent"];
</script>

<template>
    <div
        role="radiogroup"
        :aria-label="label"
        class="inline-flex items-center gap-1"
        @mouseleave="hover = 0"
    >
        <button
            v-for="n in 5"
            :key="n"
            type="button"
            role="radio"
            :aria-checked="model === n"
            :aria-label="`${n} ${n === 1 ? 'star' : 'stars'}`"
            class="rounded p-0.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
            @mouseenter="hover = n"
            @click="model = n"
        >
            <!-- A star is filled when it is at or below the hovered one, or (if nothing is hovered) the chosen one. -->
            <Star
                class="size-7 transition-colors"
                :class="
                    n <= (hover || model)
                        ? 'fill-primary text-primary'
                        : 'text-muted-foreground/40'
                "
            />
        </button>
        <span class="ml-2 w-20 text-sm text-muted-foreground">
            {{ words[hover || model] }}
        </span>
    </div>
</template>
