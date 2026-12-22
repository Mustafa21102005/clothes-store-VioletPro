<script setup lang="ts">
import { Shirt } from "@lucide/vue";
import { computed, ref, watch } from "vue";
import type { ProductImage } from "@/types/store";

const props = defineProps<{
    images: ProductImage[];
    name: string;
}>();

const active = ref(0); // index of the large image

// When the list of images changes (the visitor picked another color), go back to the first image.
// Without this, picking a color with fewer images could leave "active" pointing at nothing.
watch(
    () => props.images,
    () => (active.value = 0),
);

const current = computed(() => props.images[active.value]); // the large image (or undefined if the list is empty)
</script>

<template>
    <div class="space-y-3">
        <!-- Large image. The aspect ratio matches the product cards. -->
        <div class="aspect-3/4 overflow-hidden rounded-lg bg-muted">
            <img
                v-if="current"
                :key="current.id"
                :src="current.url"
                :alt="current.alt ?? name"
                class="size-full object-cover"
            />
            <div
                v-else
                class="flex size-full items-center justify-center text-muted-foreground"
            >
                <Shirt class="size-16 opacity-40" />
            </div>
        </div>

        <!-- Thumbnails: only when there is more than one image -->
        <div v-if="images.length > 1" class="grid grid-cols-4 gap-3">
            <button
                v-for="(image, index) in images"
                :key="image.id"
                type="button"
                :aria-label="`Show image ${index + 1}`"
                :aria-current="index === active"
                class="aspect-3/4 overflow-hidden rounded-md border-2 transition"
                :class="
                    index === active
                        ? 'border-primary'
                        : 'border-transparent opacity-70 hover:opacity-100'
                "
                @click="active = index"
            >
                <img
                    :src="image.url"
                    :alt="image.alt ?? name"
                    loading="lazy"
                    class="size-full object-cover"
                />
            </button>
        </div>
    </div>
</template>
