<script setup lang="ts">
import { Head, Link } from "@inertiajs/vue3";
import { ArrowLeft } from "@lucide/vue";
import ProductForm from "@/components/admin/ProductForm.vue";
import { Button } from "@/components/ui/button";
import AdminLayout from "@/layouts/AdminLayout.vue";
import { index as productsIndex } from "@/routes/admin/products";
import type { AdminAttributeGroup, AdminCategoryOption } from "@/types/admin";

defineOptions({ layout: AdminLayout });

defineProps<{
    categories: AdminCategoryOption[];
    attributes: AdminAttributeGroup[];
}>();
</script>

<template>
    <Head title="New product" />

    <div class="space-y-6">
        <div>
            <Button variant="link" class="px-0" as-child>
                <Link :href="productsIndex()">
                    <ArrowLeft class="size-4" />
                    All products
                </Link>
            </Button>
            <h1 class="mt-2 text-2xl font-semibold tracking-tight">
                New product
            </h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Start with the basics. You'll add colors, photos and sizes right
                after.
            </p>
        </div>

        <!-- product = null tells the form "this is a new product". A new product has no photos yet. -->
        <ProductForm
            :product="null"
            :categories="categories"
            :attributes="attributes"
            :has-variants="false"
            :has-images="false"
        />
    </div>
</template>
