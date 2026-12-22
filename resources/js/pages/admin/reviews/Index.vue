<script setup lang="ts">
import { Head, router } from "@inertiajs/vue3";
import { Eye, EyeOff } from "@lucide/vue";
import { toggle } from "@/actions/App/Http/Controllers/Admin/ReviewController";
import ReviewFilters from "@/components/admin/ReviewFilters.vue";
import StarRating from "@/components/admin/StarRating.vue";
import Pagination from "@/components/store/Pagination.vue";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import AdminLayout from "@/layouts/AdminLayout.vue";
import { index as reviewsIndex } from "@/routes/admin/reviews";
import type { AdminReview, AdminReviewFilters } from "@/types/admin";
import type { Paginated } from "@/types/store";

defineOptions({ layout: AdminLayout });

defineProps<{
    reviews: Paginated<AdminReview>;
    filters: AdminReviewFilters;
    counts: Record<string, number>; // { all, visible, hidden }
}>();

const formatDate = (iso: string) =>
    new Date(iso).toLocaleDateString("en-US", { dateStyle: "medium" });

// Hide or show one review. The server flips is_visible and answers with a toast message (flash.success).
function toggleReview(review: AdminReview) {
    router.patch(toggle.url(review.id), {}, { preserveScroll: true });
}
</script>

<template>
    <Head title="Product reviews" />

    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Reviews</h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Hide a review to remove it from the product page and the
                product's rating. You can show it again at any time.
            </p>
        </div>

        <ReviewFilters
            :url="reviewsIndex().url"
            :filters="filters"
            :counts="counts"
            placeholder="Review text, customer or product"
        />

        <!-- THE LIST: one row per review. Hidden reviews are dimmed so they stand out at a glance. -->
        <div
            class="divide-y divide-border rounded-xl border border-border bg-card"
        >
            <article
                v-for="review in reviews.data"
                :key="review.id"
                class="flex flex-col gap-4 p-5 sm:flex-row sm:items-start sm:justify-between"
            >
                <div
                    class="min-w-0 space-y-2"
                    :class="{ 'opacity-60': !review.is_visible }"
                >
                    <div class="flex flex-wrap items-center gap-3">
                        <StarRating :value="review.rating" />
                        <span v-if="review.title" class="font-medium">
                            {{ review.title }}
                        </span>
                    </div>

                    <!-- whitespace-pre-line keeps the line breaks the customer typed -->
                    <p
                        v-if="review.body"
                        class="whitespace-pre-line text-sm leading-relaxed"
                    >
                        {{ review.body }}
                    </p>

                    <p class="text-xs text-muted-foreground">
                        <span class="font-medium text-foreground">
                            {{ review.customer?.name ?? "Deleted customer" }}
                        </span>
                        <span v-if="review.customer">
                            ({{ review.customer.email }})
                        </span>
                        on
                        <span class="font-medium text-foreground">
                            {{ review.product?.name ?? "a removed product" }}
                        </span>
                        &middot; {{ formatDate(review.created_at) }}
                    </p>
                </div>

                <div class="flex shrink-0 items-center gap-3">
                    <Badge
                        :class="[
                            review.is_visible
                                ? 'bg-success/15 text-success'
                                : 'bg-muted text-muted-foreground',
                            'border-transparent',
                        ]"
                    >
                        {{ review.is_visible ? "Visible" : "Hidden" }}
                    </Badge>

                    <Button
                        variant="outline"
                        size="sm"
                        @click="toggleReview(review)"
                    >
                        <component
                            :is="review.is_visible ? EyeOff : Eye"
                            class="size-4"
                        />
                        {{ review.is_visible ? "Hide" : "Show" }}
                    </Button>
                </div>
            </article>

            <p
                v-if="reviews.data.length === 0"
                class="px-4 py-16 text-center text-sm text-muted-foreground"
            >
                No reviews match these filters.
            </p>
        </div>

        <Pagination :paginator="reviews" />
    </div>
</template>
