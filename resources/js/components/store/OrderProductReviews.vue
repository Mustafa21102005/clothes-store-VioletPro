<script setup lang="ts">
import { Shirt } from "@lucide/vue";
import { computed, ref } from "vue";
import ProductReviewDialog from "@/components/store/ProductReviewDialog.vue";
import StarRating from "@/components/store/StarRating.vue";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import type { OrderReviewItem } from "@/types/store";

// The products of ONE delivered order, each with a "Write a review" / "Edit review" button.
// It uses the same dialog as the product page, so reviewing works exactly the same in both places.
// (The server only sends `items` for a delivered order, and the page only shows this card when there are some.)
const props = defineProps<{ items: OrderReviewItem[] }>();

// Which product's dialog is open (its product_id), or null when none is.
// One dialog per row, so each one starts with that product's own review and nothing can get mixed up.
const openFor = ref<number | null>(null);

// How many of the products still have no review: it drives the friendly message under the title.
const waiting = computed(
    () => props.items.filter((item) => item.review === null).length,
);
</script>

<template>
    <Card>
        <CardHeader>
            <CardTitle>Review your items</CardTitle>
        </CardHeader>
        <CardContent>
            <p class="mb-4 text-sm text-muted-foreground">
                <template v-if="waiting > 0">
                    {{ waiting }} of {{ items.length }}
                    {{ items.length === 1 ? "item is" : "items are" }} waiting
                    for your review. It takes a minute and helps other customers
                    choose.
                </template>
                <template v-else>
                    Thank you for reviewing all your items.
                </template>
            </p>

            <ul class="divide-y divide-border">
                <li
                    v-for="item in items"
                    :key="item.product_id"
                    class="flex items-center gap-4 py-4 first:pt-0 last:pb-0"
                >
                    <div
                        class="h-16 w-14 shrink-0 overflow-hidden rounded-md bg-muted"
                    >
                        <img
                            v-if="item.image"
                            :src="item.image"
                            :alt="item.name"
                            class="size-full object-cover"
                        />
                        <div
                            v-else
                            class="flex size-full items-center justify-center text-muted-foreground"
                        >
                            <Shirt class="size-5 opacity-40" />
                        </div>
                    </div>

                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium">
                            {{ item.name }}
                        </p>
                        <!-- Already reviewed: show the stars and the title. Not yet: a gentle nudge. -->
                        <template v-if="item.review">
                            <div class="mt-1">
                                <StarRating :value="item.review.rating" />
                            </div>
                            <p
                                v-if="item.review.title"
                                class="mt-1 truncate text-xs text-muted-foreground"
                            >
                                {{ item.review.title }}
                            </p>
                        </template>
                        <p v-else class="mt-1 text-xs text-muted-foreground">
                            Not reviewed yet
                        </p>
                    </div>

                    <Button
                        :variant="item.review ? 'outline' : 'default'"
                        size="sm"
                        @click="openFor = item.product_id"
                    >
                        {{ item.review ? "Edit review" : "Write a review" }}
                    </Button>

                    <!-- The dialog is controlled from here: it is open when openFor is THIS product's id.
                         When the dialog asks to close (update:open = false) we put openFor back to null. -->
                    <ProductReviewDialog
                        :open="openFor === item.product_id"
                        :product="{ id: item.product_id, name: item.name }"
                        :review="item.review"
                        @update:open="
                            (value: boolean) =>
                                (openFor = value ? item.product_id : null)
                        "
                    />
                </li>
            </ul>
        </CardContent>
    </Card>
</template>
