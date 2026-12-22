<script setup lang="ts">
import { Head, Link, router } from "@inertiajs/vue3";
import { ArrowLeft, ExternalLink, Trash2 } from "@lucide/vue";
import { computed, ref } from "vue";
import { destroy } from "@/actions/App/Http/Controllers/Admin/ProductController";
import ColorsManager from "@/components/admin/ColorsManager.vue";
import ProductForm from "@/components/admin/ProductForm.vue";
import { Button } from "@/components/ui/button";
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from "@/components/ui/dialog";
import AdminLayout from "@/layouts/AdminLayout.vue";
import { index as productsIndex } from "@/routes/admin/products";
import { show } from "@/routes/products";
import type {
    AdminAttributeGroup,
    AdminCategoryOption,
    AdminColorSummary,
    AdminProductFormData,
    SizeOptions,
} from "@/types/admin";

defineOptions({ layout: AdminLayout });

const props = defineProps<{
    product: AdminProductFormData;
    categories: AdminCategoryOption[];
    attributes: AdminAttributeGroup[];
    has_variants: boolean;
    colors: AdminColorSummary[];
    size_options: SizeOptions;
}>();

// Does ANY color have a photo? The form needs it for the best-seller switch.
// It is a computed value, so it updates by itself right after you upload the first photo.
const hasImages = computed(() =>
    props.colors.some((color) => color.images.length > 0),
);

const deleteOpen = ref(false);
const deleting = ref(false);

function deleteProduct() {
    router.delete(destroy.url(props.product.id), {
        onStart: () => (deleting.value = true),
        onFinish: () => (deleting.value = false),
    });
}
</script>

<template>
    <Head :title="`Edit ${product.name}`" />

    <div class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <Button variant="link" class="px-0" as-child>
                    <Link :href="productsIndex()">
                        <ArrowLeft class="size-4" />
                        All products
                    </Link>
                </Button>
                <h1 class="mt-2 text-2xl font-semibold tracking-tight">
                    {{ product.name }}
                </h1>
            </div>

            <div class="flex gap-2">
                <Button variant="outline" as-child>
                    <Link :href="show(product.slug)" target="_blank">
                        View in store
                        <ExternalLink class="size-4" />
                    </Link>
                </Button>
                <Button
                    variant="outline"
                    class="text-destructive hover:text-destructive"
                    @click="deleteOpen = true"
                >
                    <Trash2 class="size-4" />
                    Delete
                </Button>
            </div>
        </div>

        <!-- :key="product.id" makes Vue build a fresh form when you open another product -->
        <ProductForm
            :key="product.id"
            :product="product"
            :categories="categories"
            :attributes="attributes"
            :has-variants="has_variants"
            :has-images="hasImages"
        />

        <ColorsManager
            :product-id="product.id"
            :colors="colors"
            :size-options="size_options"
        />
    </div>

    <Dialog v-model:open="deleteOpen">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Delete {{ product.name }}?</DialogTitle>
                <DialogDescription>
                    It disappears from the store, carts and wishlists. Past
                    orders keep their details.
                </DialogDescription>
            </DialogHeader>
            <DialogFooter>
                <Button variant="outline" @click="deleteOpen = false">
                    Keep it
                </Button>
                <Button
                    variant="destructive"
                    :disabled="deleting"
                    @click="deleteProduct"
                >
                    {{ deleting ? "Deleting..." : "Yes, delete" }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
