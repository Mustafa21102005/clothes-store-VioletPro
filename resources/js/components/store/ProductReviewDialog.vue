<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { watch } from "vue";
import { toast } from "vue-sonner";
import { store } from "@/actions/App/Http/Controllers/ProductReviewController";
import InputError from "@/components/InputError.vue";
import StarInput from "@/components/store/StarInput.vue";
import { Button } from "@/components/ui/button";
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from "@/components/ui/dialog";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import type { MyReview } from "@/types/store";

const props = defineProps<{
    product: { id: number; name: string };
    review: MyReview | null; // the customer's existing review (to edit), or null for a new one
}>();

const open = defineModel<boolean>("open", { required: true });

const form = useForm({ rating: 0, title: "", body: "" });

watch(open, (isOpen) => {
    if (!isOpen) return;

    form.clearErrors();
    form.rating = props.review?.rating ?? 0;
    form.title = props.review?.title ?? "";
    form.body = props.review?.body ?? "";
});

function submit() {
    form.post(store.url(props.product.id), {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
            toast.success("Thank you for your review");
        },
    });
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>
                    {{ review ? "Edit your review" : "Write a review" }}
                </DialogTitle>
                <DialogDescription>{{ product.name }}</DialogDescription>
            </DialogHeader>

            <form class="space-y-5" @submit.prevent="submit">
                <div class="space-y-2">
                    <Label>Your rating</Label>
                    <div>
                        <StarInput v-model="form.rating" label="Your rating" />
                    </div>
                    <InputError :message="form.errors.rating" />
                </div>

                <div class="space-y-2">
                    <Label for="review-title">
                        Title
                        <span class="text-muted-foreground">(optional)</span>
                    </Label>
                    <Input
                        id="review-title"
                        v-model="form.title"
                        maxlength="120"
                        placeholder="Sum it up in a few words"
                    />
                    <InputError :message="form.errors.title" />
                </div>

                <div class="space-y-2">
                    <Label for="review-body">
                        Your review
                        <span class="text-muted-foreground">(optional)</span>
                    </Label>
                    <textarea
                        id="review-body"
                        v-model="form.body"
                        rows="4"
                        maxlength="2000"
                        placeholder="How is the fit, the fabric, the quality?"
                        class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm outline-none placeholder:text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring/50"
                    />
                    <InputError :message="form.errors.body" />
                </div>

                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="open = false"
                    >
                        Cancel
                    </Button>
                    <Button type="submit" :disabled="form.processing">
                        {{ review ? "Save changes" : "Submit review" }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
