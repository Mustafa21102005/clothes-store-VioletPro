<script setup lang="ts">
import { computed } from "vue";
import TestimonialCard from "@/components/store/TestimonialCard.vue";
import TestimonialRow from "@/components/store/TestimonialRow.vue";
import type { Testimonial } from "@/types/store";

const props = defineProps<{ testimonials: Testimonial[] }>();

// How the section lays itself out depends on how many testimonials there are:
//   fewer than 4  -> the cards just sit still, centered (a moving row would repeat itself)
//   4 to 7        -> ONE moving row
//   8 or more     -> TWO moving rows, going in opposite directions
// Every row needs at least 4 cards to fill a wide screen, which is why two rows start at 8.
const MIN_FOR_MOTION = 4;
const MIN_FOR_TWO_ROWS = 8;

const moves = computed(() => props.testimonials.length >= MIN_FOR_MOTION);

// Deal the cards out like playing cards: 1st to row 1, 2nd to row 2, 3rd to row 1...
// So both rows get a mix of newest and older testimonials (not "all new on top, all old below").
const rows = computed(() => {
    const count = props.testimonials.length >= MIN_FOR_TWO_ROWS ? 2 : 1;

    const buckets: Testimonial[][] = Array.from({ length: count }, () => []);
    props.testimonials.forEach((item, index) =>
        buckets[index % count].push(item),
    );

    return buckets;
});
</script>

<template>
    <section>
        <div class="text-center">
            <h2 class="text-2xl font-semibold tracking-tight">
                What our customers say
            </h2>
            <p class="mt-1 text-sm text-muted-foreground">
                Real fit, real fabric, real feedback.
            </p>
        </div>

        <div v-if="!moves" class="mt-8 flex flex-wrap justify-center gap-6">
            <TestimonialCard
                v-for="item in testimonials"
                :key="item.id"
                :item="item"
                class="w-full max-w-sm"
            />
        </div>

        <div
            v-else
            class="mt-8 space-y-6"
            role="region"
            aria-label="Customer testimonials"
        >
            <!-- The second row (index 1) moves the other way -->
            <TestimonialRow
                v-for="(items, index) in rows"
                :key="index"
                :items="items"
                :reverse="index % 2 === 1"
            />
        </div>
    </section>
</template>
