<script setup lang="ts">
import { router, usePage } from "@inertiajs/vue3";
import { BadgeCheck } from "@lucide/vue";
import { computed, ref } from "vue";
import ProductReviewDialog from "@/components/store/ProductReviewDialog.vue";
import StarRating from "@/components/store/StarRating.vue";
import { Button } from "@/components/ui/button";
import type { MyReview, ProductReviews } from "@/types/store";

const props = defineProps<{
    product: { id: number; name: string };
    reviews: ProductReviews;
    myReview: MyReview | null;
    canReview: boolean;
}>();

const page = usePage();
const isLoggedIn = computed(() =>
    Boolean((page.props.auth as { user: unknown }).user),
);

const dialogOpen = ref(false);
const loadingMore = ref(false);

const formatDate = (iso: string) =>
    new Date(iso).toLocaleDateString("en-US", { dateStyle: "medium" });

// The width of a distribution bar: this star's share of all reviews, as a percentage.
const percent = (count: number) =>
    props.reviews.summary.count
        ? (count / props.reviews.summary.count) * 100
        : 0;

function showMore() {
    // reload() asks the server for the current page again, keeping the scroll position and the page's state
    // (an open dialog, for example) by itself. "data" adds ?reviews=10 to the address, and only: [...]
    // asks for just the "reviews" prop back, so the rest of the page is left alone.
    router.reload({
        data: { reviews: props.reviews.shown + 5 },
        only: ["reviews"],
        onStart: () => (loadingMore.value = true),
        onFinish: () => (loadingMore.value = false),
    });
}
</script>

<template>
    <section id="reviews" class="scroll-mt-24">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h2 class="text-xl font-semibold tracking-tight">
                Customer reviews
            </h2>
            <Button
                v-if="canReview"
                variant="outline"
                @click="dialogOpen = true"
            >
                {{ myReview ? "Edit your review" : "Write a review" }}
            </Button>
        </div>

        <p v-if="!canReview" class="mt-2 text-sm text-muted-foreground">
            {{
                isLoggedIn
                    ? "You can review this product once an order that includes it has been delivered."
                    : "Log in and receive your order to review this product."
            }}
        </p>

        <!-- EMPTY -->
        <p
            v-if="reviews.summary.count === 0"
            class="mt-8 rounded-xl border border-dashed border-border py-12 text-center text-sm text-muted-foreground"
        >
            No reviews yet. Be the first to share your thoughts.
        </p>

        <div v-else class="mt-8 grid gap-10 lg:grid-cols-[18rem_1fr]">
            <!-- SUMMARY: the average, and one bar per star count -->
            <div>
                <p class="text-5xl font-semibold">
                    {{ reviews.summary.average.toFixed(1) }}
                </p>
                <div class="mt-2">
                    <StarRating :value="reviews.summary.average" size="lg" />
                </div>
                <p class="mt-2 text-sm text-muted-foreground">
                    Based on {{ reviews.summary.count }}
                    {{ reviews.summary.count === 1 ? "review" : "reviews" }}
                </p>

                <ul class="mt-6 space-y-2">
                    <li
                        v-for="star in [5, 4, 3, 2, 1]"
                        :key="star"
                        class="flex items-center gap-3 text-sm"
                    >
                        <span class="w-3 text-muted-foreground">
                            {{ star }}
                        </span>
                        <span
                            class="h-2 flex-1 overflow-hidden rounded-full bg-muted"
                        >
                            <span
                                class="block h-full rounded-full bg-primary"
                                :style="{
                                    width: `${percent(reviews.summary.distribution[star])}%`,
                                }"
                            />
                        </span>
                        <span class="w-6 text-right text-muted-foreground">
                            {{ reviews.summary.distribution[star] }}
                        </span>
                    </li>
                </ul>
            </div>

            <!-- THE LIST -->
            <div>
                <ul class="divide-y divide-border">
                    <li
                        v-for="review in reviews.items"
                        :key="review.id"
                        class="py-6 first:pt-0"
                    >
                        <StarRating :value="review.rating" />
                        <p v-if="review.title" class="mt-2 font-medium">
                            {{ review.title }}
                        </p>
                        <p
                            v-if="review.body"
                            class="mt-1 whitespace-pre-line text-sm leading-relaxed text-muted-foreground"
                        >
                            {{ review.body }}
                        </p>
                        <p
                            class="mt-3 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted-foreground"
                        >
                            <span class="font-medium text-foreground">
                                {{ review.author }}
                            </span>
                            <span class="inline-flex items-center gap-1">
                                <BadgeCheck class="size-3.5 text-success" />
                                Verified buyer
                            </span>
                            <span>{{ formatDate(review.date) }}</span>
                        </p>
                    </li>
                </ul>

                <Button
                    v-if="reviews.has_more"
                    variant="outline"
                    class="mt-4"
                    :disabled="loadingMore"
                    @click="showMore"
                >
                    {{ loadingMore ? "Loading..." : "Show more reviews" }}
                </Button>
            </div>
        </div>

        <ProductReviewDialog
            v-model:open="dialogOpen"
            :product="product"
            :review="myReview"
        />
    </section>
</template>
