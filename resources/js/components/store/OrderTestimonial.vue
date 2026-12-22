<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { Star } from "@lucide/vue";
import { toast } from "vue-sonner";
import { store } from "@/actions/App/Http/Controllers/TestimonialController";
import InputError from "@/components/InputError.vue";
import StarInput from "@/components/store/StarInput.vue";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Label } from "@/components/ui/label";
import type { MyTestimonial } from "@/types/store";

// Three states, decided by the server:
//  - testimonial is filled  -> show what the customer wrote (thank you)
//  - canWrite is true       -> show the form
//  - neither                -> show nothing (the order is not delivered yet)
const props = defineProps<{
    orderId: number;
    testimonial: MyTestimonial | null;
    canWrite: boolean;
}>();

// rating 0 means "no star clicked yet" (the server answers with "Please choose a star rating.").
const form = useForm({ rating: 0, quote: "" });

function submit() {
    form.post(store.url(props.orderId), {
        preserveScroll: true,
        // After success the server sends the order page again with `testimonial` filled,
        // so this card swaps from the form to the thank-you view on its own.
        onSuccess: () => toast.success("Thank you for sharing your experience"),
    });
}
</script>

<template>
    <!-- THANK-YOU VIEW -->
    <Card v-if="testimonial">
        <CardHeader>
            <CardTitle>Your testimonial</CardTitle>
        </CardHeader>
        <CardContent class="space-y-3">
            <!-- 5 stars, the first `rating` of them filled -->
            <div
                class="flex gap-0.5"
                :aria-label="`${testimonial.rating} out of 5`"
            >
                <Star
                    v-for="n in 5"
                    :key="n"
                    class="size-5"
                    :class="
                        n <= testimonial.rating
                            ? 'fill-primary text-primary'
                            : 'text-muted-foreground/40'
                    "
                />
            </div>
            <!-- whitespace-pre-line keeps the line breaks the customer typed -->
            <p class="whitespace-pre-line text-sm leading-relaxed">
                {{ testimonial.quote }}
            </p>
            <p class="text-xs text-muted-foreground">
                Thank you for sharing your experience with us.
            </p>
        </CardContent>
    </Card>

    <!-- FORM -->
    <Card v-else-if="canWrite">
        <CardHeader>
            <CardTitle>How was your experience?</CardTitle>
        </CardHeader>
        <CardContent>
            <p class="mb-5 text-sm text-muted-foreground">
                Your order has arrived. Tell us about the whole experience, from
                ordering to delivery. Your first name and the first letter of
                your last name may be shown on our homepage.
            </p>

            <form class="space-y-5" @submit.prevent="submit">
                <div class="space-y-2">
                    <Label>Your rating</Label>
                    <div>
                        <StarInput v-model="form.rating" label="Your rating" />
                    </div>
                    <InputError :message="form.errors.rating" />
                </div>

                <div class="space-y-2">
                    <Label for="testimonial-quote">Your experience</Label>
                    <textarea
                        id="testimonial-quote"
                        v-model="form.quote"
                        rows="4"
                        maxlength="1000"
                        placeholder="How was ordering, the delivery and the clothes?"
                        class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm outline-none placeholder:text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring/50"
                    />
                    <div class="flex justify-between text-xs">
                        <InputError :message="form.errors.quote" />
                        <span class="ml-auto text-muted-foreground">
                            {{ form.quote.length }} / 1000
                        </span>
                    </div>
                </div>

                <Button type="submit" :disabled="form.processing">
                    {{ form.processing ? "Sending..." : "Share my experience" }}
                </Button>
            </form>
        </CardContent>
    </Card>
</template>
