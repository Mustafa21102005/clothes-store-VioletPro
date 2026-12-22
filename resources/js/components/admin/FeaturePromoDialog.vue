<script setup lang="ts">
import { router, useForm } from "@inertiajs/vue3";
import { watch } from "vue";
import { feature } from "@/actions/App/Http/Controllers/Admin/CouponController";
import InputError from "@/components/InputError.vue";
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
import type { AdminCoupon } from "@/types/admin";

const props = defineProps<{ coupon: AdminCoupon | null }>();

// The parent controls whether the dialog is open (v-model:open), and we can close it too.
const open = defineModel<boolean>("open", { required: true });

const form = useForm({ is_featured: true, banner_title: "", banner_text: "" });

// Every time the dialog opens, fill the fields with what this promo already has.
watch(open, (isOpen) => {
    if (!isOpen || !props.coupon) return;

    form.clearErrors();
    form.is_featured = true;
    form.banner_title = props.coupon.banner_title ?? "";
    form.banner_text = props.coupon.banner_text ?? "";
});

// "coupon" is not one of the form's fields, so we read it with a cast (same trick as the checkout page).
const couponError = () =>
    (form.errors as Record<string, string | undefined>).coupon;

// SHOW (or update the wording of) the banner
function save() {
    if (!props.coupon) return;

    form.is_featured = true;
    form.patch(feature.url(props.coupon.id), {
        preserveScroll: true,
        onSuccess: () => (open.value = false),
    });
}

// TAKE IT OFF the home page. A plain request is enough here: no wording needed.
function remove() {
    if (!props.coupon) return;

    router.patch(
        feature.url(props.coupon.id),
        { is_featured: false },
        { preserveScroll: true, onSuccess: () => (open.value = false) },
    );
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>
                    {{
                        coupon?.is_featured
                            ? "Home page banner"
                            : `Show ${coupon?.code} on the home page`
                    }}
                </DialogTitle>
                <DialogDescription>
                    The banner sits at the very top of the home page with a copy
                    button for the code. Only one promo can be shown at a time,
                    so this replaces the current one. It hides itself when the
                    code ends or is used up.
                </DialogDescription>
            </DialogHeader>

            <form class="space-y-4" @submit.prevent="save">
                <div class="space-y-2">
                    <Label for="banner-title">
                        Headline
                        <span class="text-muted-foreground">(optional)</span>
                    </Label>
                    <Input
                        id="banner-title"
                        v-model="form.banner_title"
                        maxlength="60"
                        :placeholder="`${coupon?.percent}% off your order`"
                    />
                    <InputError :message="form.errors.banner_title" />
                </div>

                <div class="space-y-2">
                    <Label for="banner-text">
                        Short text
                        <span class="text-muted-foreground">(optional)</span>
                    </Label>
                    <!-- Plain textarea: the project has no shadcn Textarea installed. -->
                    <textarea
                        id="banner-text"
                        v-model="form.banner_text"
                        rows="3"
                        maxlength="140"
                        :placeholder="`Use code ${coupon?.code} at checkout.`"
                        class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    />
                    <InputError :message="form.errors.banner_text" />
                    <InputError :message="couponError()" />
                </div>

                <DialogFooter class="gap-2 sm:justify-between">
                    <!-- Only offered when this promo is already on the home page -->
                    <Button
                        v-if="coupon?.is_featured"
                        type="button"
                        variant="outline"
                        @click="remove"
                    >
                        Remove from home page
                    </Button>
                    <span v-else />

                    <div class="flex gap-2">
                        <Button
                            type="button"
                            variant="ghost"
                            @click="open = false"
                        >
                            Cancel
                        </Button>
                        <Button type="submit" :disabled="form.processing">
                            {{
                                coupon?.is_featured
                                    ? "Save banner"
                                    : "Show on home page"
                            }}
                        </Button>
                    </div>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
