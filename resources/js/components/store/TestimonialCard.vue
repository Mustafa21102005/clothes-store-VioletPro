<script setup lang="ts">
import { Star } from "@lucide/vue";
import { useInitials } from "@/composables/useInitials";
import type { Testimonial } from "@/types/store";

defineProps<{ item: Testimonial }>();

const { getInitials } = useInitials();
</script>

<template>
    <figure
        class="flex h-full flex-col rounded-2xl border border-border bg-card p-6"
    >
        <div
            class="flex gap-0.5"
            role="img"
            :aria-label="`${item.rating} out of 5 stars`"
        >
            <Star
                v-for="n in 5"
                :key="n"
                class="size-4"
                :class="
                    n <= item.rating
                        ? 'fill-primary text-primary'
                        : 'text-muted-foreground/40'
                "
            />
        </div>

        <blockquote class="mt-4 line-clamp-6 flex-1 text-sm leading-relaxed">
            &ldquo;{{ item.quote }}&rdquo;
        </blockquote>

        <figcaption class="mt-6 flex items-center gap-3">
            <span
                class="flex size-10 shrink-0 items-center justify-center rounded-full bg-primary/15 text-sm font-medium"
            >
                {{ getInitials(item.name) }}
            </span>
            <span class="min-w-0">
                <span class="block truncate text-sm font-medium">
                    {{ item.name }}
                </span>
                <span
                    v-if="item.location"
                    class="block truncate text-xs text-muted-foreground"
                >
                    {{ item.location }}
                </span>
            </span>
        </figcaption>
    </figure>
</template>
