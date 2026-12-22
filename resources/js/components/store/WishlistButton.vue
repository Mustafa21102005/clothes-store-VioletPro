<script setup lang="ts">
import { Heart } from "@lucide/vue";
import { computed } from "vue";
import { Button } from "@/components/ui/button";
import { useWishlist } from "@/composables/useWishlist";

const props = withDefaults(
    defineProps<{
        product: { id: number; name: string };
        variant?: "overlay" | "outline";
    }>(),
    { variant: "overlay" },
);

const { has, toggle } = useWishlist();
const active = computed(() => has(props.product.id));
const label = computed(() =>
    active.value ? "Remove from wishlist" : "Add to wishlist",
);
</script>

<template>
    <Button
        type="button"
        :variant="variant === 'outline' ? 'outline' : 'secondary'"
        :size="variant === 'outline' ? 'lg' : 'icon'"
        :class="
            variant === 'overlay'
                ? 'size-9 rounded-full bg-background/80 backdrop-blur hover:bg-background'
                : ''
        "
        :aria-label="label"
        :aria-pressed="active"
        :title="label"
        @click="toggle(product)"
    >
        <!-- Filled when saved: fill-primary colors the inside, text-primary colors the outline -->
        <Heart
            class="size-4"
            :class="active ? 'fill-primary text-primary' : ''"
        />
    </Button>
</template>
