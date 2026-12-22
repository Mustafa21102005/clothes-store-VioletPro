<script setup lang="ts">
import { Head, router } from "@inertiajs/vue3";
import { Eye, EyeOff } from "@lucide/vue";
import { toggle } from "@/actions/App/Http/Controllers/Admin/TestimonialController";
import ReviewFilters from "@/components/admin/ReviewFilters.vue";
import StarRating from "@/components/admin/StarRating.vue";
import Pagination from "@/components/store/Pagination.vue";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import AdminLayout from "@/layouts/AdminLayout.vue";
import { index as testimonialsIndex } from "@/routes/admin/testimonials";
import type { AdminReviewFilters, AdminTestimonial } from "@/types/admin";
import type { Paginated } from "@/types/store";

defineOptions({ layout: AdminLayout });

defineProps<{
    testimonials: Paginated<AdminTestimonial>;
    filters: AdminReviewFilters;
    counts: Record<string, number>; // { all, visible, hidden }
}>();

const formatDate = (iso: string) =>
    new Date(iso).toLocaleDateString("en-US", { dateStyle: "medium" });

// Hide or show one testimonial. The server flips is_active and answers with a toast message (flash.success).
function toggleTestimonial(testimonial: AdminTestimonial) {
    router.patch(toggle.url(testimonial.id), {}, { preserveScroll: true });
}
</script>

<template>
    <Head title="Testimonials" />

    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Testimonials</h1>
            <p class="mt-1 max-w-2xl text-sm text-muted-foreground">
                What customers wrote about their order. Visible testimonials
                with 4 or 5 stars and some text are shown on the homepage. Hide
                one to take it off.
            </p>
        </div>

        <ReviewFilters
            :url="testimonialsIndex().url"
            :filters="filters"
            :counts="counts"
            placeholder="Text, customer name or email"
        />

        <!-- THE LIST: hidden testimonials are dimmed so they stand out at a glance. -->
        <div
            class="divide-y divide-border rounded-xl border border-border bg-card"
        >
            <article
                v-for="testimonial in testimonials.data"
                :key="testimonial.id"
                class="flex flex-col gap-4 p-5 sm:flex-row sm:items-start sm:justify-between"
            >
                <div
                    class="min-w-0 space-y-3"
                    :class="{ 'opacity-60': !testimonial.is_active }"
                >
                    <div class="flex flex-wrap items-center gap-x-6 gap-y-2">
                        <div class="flex items-center gap-2">
                            <span class="text-sm font-medium">Rating</span>
                            <StarRating :value="testimonial.rating" />
                        </div>
                    </div>

                    <!-- whitespace-pre-line keeps the line breaks the customer typed -->
                    <p
                        v-if="testimonial.quote"
                        class="whitespace-pre-line text-sm leading-relaxed"
                    >
                        {{ testimonial.quote }}
                    </p>
                    <p v-else class="text-sm italic text-muted-foreground">
                        No text.
                    </p>

                    <p class="text-xs text-muted-foreground">
                        <span class="font-medium text-foreground">
                            {{
                                testimonial.customer?.name ??
                                testimonial.name ??
                                "Deleted customer"
                            }}
                        </span>
                        <span v-if="testimonial.customer">
                            ({{ testimonial.customer.email }})
                        </span>
                        <template v-if="testimonial.order_id">
                            &middot; Order #{{ testimonial.order_id }}
                        </template>
                        &middot; {{ formatDate(testimonial.created_at) }}
                    </p>
                </div>

                <div class="flex shrink-0 items-center gap-3">
                    <Badge v-if="testimonial.on_homepage" variant="secondary">
                        On homepage
                    </Badge>
                    <Badge
                        :class="[
                            testimonial.is_active
                                ? 'bg-success/15 text-success'
                                : 'bg-muted text-muted-foreground',
                            'border-transparent',
                        ]"
                    >
                        {{ testimonial.is_active ? "Visible" : "Hidden" }}
                    </Badge>

                    <Button
                        variant="outline"
                        size="sm"
                        @click="toggleTestimonial(testimonial)"
                    >
                        <component
                            :is="testimonial.is_active ? EyeOff : Eye"
                            class="size-4"
                        />
                        {{ testimonial.is_active ? "Hide" : "Show" }}
                    </Button>
                </div>
            </article>

            <p
                v-if="testimonials.data.length === 0"
                class="px-4 py-16 text-center text-sm text-muted-foreground"
            >
                No testimonials match these filters.
            </p>
        </div>

        <Pagination :paginator="testimonials" />
    </div>
</template>
