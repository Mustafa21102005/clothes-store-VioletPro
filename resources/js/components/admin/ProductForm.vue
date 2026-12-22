<script setup lang="ts">
import { Link, useForm } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import { toast } from "vue-sonner";
import {
    store,
    update,
} from "@/actions/App/Http/Controllers/Admin/ProductController";
import SearchableSelect from "@/components/admin/SearchableSelect.vue";
import ToggleSwitch from "@/components/admin/ToggleSwitch.vue";
import InputError from "@/components/InputError.vue";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from "@/components/ui/card";
import { Checkbox } from "@/components/ui/checkbox";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { slugify } from "@/lib/slug";
import { index as productsIndex } from "@/routes/admin/products";
import type {
    AdminAttributeGroup,
    AdminCategoryOption,
    AdminProductFormData,
} from "@/types/admin";

const props = defineProps<{
    product: AdminProductFormData | null; // the product being edited, or null when creating a new one
    categories: AdminCategoryOption[];
    attributes: AdminAttributeGroup[];
    hasVariants: boolean; // does the product have at least one size? (it can't go live without one)
    hasImages: boolean; // does the product have at least one photo? (it can't be a best seller without one)
}>();

const editing = computed(() => props.product !== null);

// The component wants { value, label } pairs, so we rename the category's "id" to "value".
const categoryOptions = computed(() =>
    props.categories.map((category) => ({
        value: category.id,
        label: category.label,
    })),
);

// The whole form in one object. useForm also gives us errors (from the server) and "processing".
// Prices are text while typing (that's what an <input> holds); the server reads them as numbers.
const form = useForm({
    name: props.product?.name ?? "",
    slug: props.product?.slug ?? "",
    category_id: (props.product?.category_id ?? null) as number | null,
    description: props.product?.description ?? "",
    base_price: props.product ? String(props.product.base_price) : "",
    discount_price:
        props.product?.discount_price != null
            ? String(props.product.discount_price)
            : "",
    is_best_seller: props.product?.is_best_seller ?? false,
    is_active: props.product?.is_active ?? false,
    attribute_values: [...(props.product?.attribute_values ?? [])], // a copy, so the form never changes the prop
});

// THE SLUG follows the name while creating, until the admin edits it by hand.
// When editing, it never follows: changing an existing address would break links people have shared.
const slugTouched = ref(editing.value);

watch(
    () => form.name,
    (name) => {
        if (!slugTouched.value) form.slug = slugify(name);
    },
);

const slugChanged = computed(
    () => editing.value && form.slug !== props.product?.slug,
);

// A live preview of the discount, for example "20% off". Only when both prices make sense.
const discountPercent = computed(() => {
    const base = Number(form.base_price);
    const sale = Number(form.discount_price);

    return base > 0 && sale > 0 && sale < base
        ? Math.round((1 - sale / base) * 100)
        : null;
});

// Checking or unchecking one fabric/fit/season/occasion value.
function toggleValue(id: number) {
    form.attribute_values = form.attribute_values.includes(id)
        ? form.attribute_values.filter((value) => value !== id)
        : [...form.attribute_values, id];
}

// THE BEST-SELLER SWITCH. A product needs at least one photo to be a best seller (the homepage shows it).
// Turning it ON without photos is refused here with an alert, and the switch stays off.
// The server checks the same rule when saving, so this is only the friendly version of it.
const photoAlert = ref(false); // true after the admin tried, so the hint under the switch turns red

function setBestSeller(value: boolean) {
    if (value && !props.hasImages) {
        photoAlert.value = true;
        toast.error(
            editing.value
                ? "Add at least one photo to this product before making it a best seller."
                : "Save the product and add its photos first. Then you can make it a best seller.",
        );

        return; // the switch stays where it was
    }

    photoAlert.value = false;
    form.is_best_seller = value;
}

function submit() {
    const options = {
        preserveScroll: true,
        onError: () => toast.error("Please fix the highlighted fields."),
    };

    if (props.product) {
        form.put(update.url(props.product.id), options);
    } else {
        form.post(store.url(), options);
    }
}
</script>

<template>
    <form
        class="grid items-start gap-6 lg:grid-cols-[1fr_20rem]"
        @submit.prevent="submit"
    >
        <div class="space-y-6">
            <!-- BASICS -->
            <Card>
                <CardHeader>
                    <CardTitle>Basic information</CardTitle>
                </CardHeader>
                <CardContent class="space-y-5">
                    <div class="space-y-2">
                        <Label for="name">Name</Label>
                        <Input
                            id="name"
                            v-model="form.name"
                            placeholder="Slim Fit Jeans"
                        />
                        <InputError :message="form.errors.name" />
                    </div>

                    <div class="space-y-2">
                        <Label for="slug">Web address</Label>
                        <Input
                            id="slug"
                            v-model="form.slug"
                            placeholder="slim-fit-jeans"
                            @input="slugTouched = true"
                        />
                        <p class="text-xs text-muted-foreground">
                            /products/{{ form.slug || "..." }}
                        </p>
                        <p v-if="slugChanged" class="text-xs text-destructive">
                            Changing the address breaks links people may have
                            saved or shared.
                        </p>
                        <InputError :message="form.errors.slug" />
                    </div>

                    <div class="space-y-2">
                        <Label for="category">Category</Label>
                        <SearchableSelect
                            id="category"
                            v-model="form.category_id"
                            :options="categoryOptions"
                            placeholder="Choose a category"
                            search-placeholder="Search categories..."
                            empty-text="No category found."
                            :invalid="Boolean(form.errors.category_id)"
                            class="w-full sm:w-72"
                        />
                        <InputError :message="form.errors.category_id" />
                    </div>

                    <div class="space-y-2">
                        <Label for="description">
                            Description
                            <span class="text-muted-foreground">
                                (optional)
                            </span>
                        </Label>
                        <textarea
                            id="description"
                            v-model="form.description"
                            rows="5"
                            maxlength="5000"
                            placeholder="Fabric, fit, and what makes it special."
                            class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm outline-none placeholder:text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring/50"
                        />
                        <InputError :message="form.errors.description" />
                    </div>
                </CardContent>
            </Card>

            <!-- PRICING -->
            <Card>
                <CardHeader>
                    <CardTitle>Pricing</CardTitle>
                    <CardDescription>
                        The normal price, and an optional sale price. A product
                        with a sale price shows as discounted in the store.
                    </CardDescription>
                </CardHeader>
                <CardContent class="grid gap-5 sm:grid-cols-2">
                    <div class="space-y-2">
                        <Label for="base_price" class="h-6">Normal price</Label>
                        <Input
                            id="base_price"
                            v-model="form.base_price"
                            type="number"
                            step="0.01"
                            min="0"
                            inputmode="decimal"
                            placeholder="49.00"
                        />
                        <InputError :message="form.errors.base_price" />
                    </div>

                    <div class="space-y-2">
                        <Label for="discount_price" class="h-6 gap-2">
                            Sale price
                            <span class="font-normal text-muted-foreground">
                                (optional)
                            </span>
                            <Badge v-if="discountPercent" class="ml-auto">
                                -{{ discountPercent }}%
                            </Badge>
                        </Label>
                        <Input
                            id="discount_price"
                            v-model="form.discount_price"
                            type="number"
                            step="0.01"
                            min="0"
                            inputmode="decimal"
                            placeholder="39.00"
                        />
                        <InputError :message="form.errors.discount_price" />
                    </div>
                </CardContent>
            </Card>

            <!-- ATTRIBUTES: one block per group, drawn from the database, so new groups appear by themselves -->
            <Card>
                <CardHeader>
                    <CardTitle>Details</CardTitle>
                    <CardDescription>
                        These power the store's filters. A product can have more
                        than one value in a group.
                    </CardDescription>
                </CardHeader>
                <CardContent class="space-y-6">
                    <section v-for="group in attributes" :key="group.id">
                        <h3 class="text-sm font-medium">{{ group.name }}</h3>
                        <p
                            v-if="group.slug === 'season'"
                            class="mt-1 text-xs text-muted-foreground"
                        >
                            Tick every season this product is sold in. A product
                            with no season is always shown.
                        </p>

                        <div
                            class="mt-3 grid grid-cols-2 gap-x-4 gap-y-2 sm:grid-cols-3"
                        >
                            <label
                                v-for="item in group.values"
                                :key="item.id"
                                class="flex items-center gap-2 text-sm"
                            >
                                <Checkbox
                                    :model-value="
                                        form.attribute_values.includes(item.id)
                                    "
                                    @update:model-value="toggleValue(item.id)"
                                />
                                {{ item.value }}
                                <span
                                    v-if="!item.is_active"
                                    class="text-xs text-muted-foreground"
                                >
                                    (hidden)
                                </span>
                            </label>
                        </div>
                    </section>

                    <InputError :message="form.errors.attribute_values" />
                </CardContent>
            </Card>
        </div>

        <!-- RIGHT COLUMN: visibility and the save button. Sticky on large screens so Save is always reachable. -->
        <div class="space-y-6 lg:sticky lg:top-20">
            <Card>
                <CardHeader>
                    <CardTitle>Visibility</CardTitle>
                </CardHeader>
                <CardContent class="space-y-5">
                    <div class="flex items-center justify-between gap-4">
                        <div>
                            <p class="text-sm font-medium">Best seller</p>
                            <!-- Three messages: needs a photo (turns red after a try), or the normal one -->
                            <p
                                v-if="!hasImages"
                                class="text-xs"
                                :class="
                                    photoAlert
                                        ? 'text-destructive'
                                        : 'text-muted-foreground'
                                "
                            >
                                {{
                                    editing
                                        ? "Needs at least one photo first."
                                        : "Save the product and add photos first."
                                }}
                            </p>
                            <p v-else class="text-xs text-muted-foreground">
                                Shown in the homepage's best sellers.
                            </p>
                        </div>
                        <!-- Not v-model: every click goes through setBestSeller, which can refuse it -->
                        <ToggleSwitch
                            :model-value="form.is_best_seller"
                            label="Best seller"
                            @update:model-value="setBestSeller"
                        />
                    </div>
                    <InputError :message="form.errors.is_best_seller" />

                    <div class="flex items-center justify-between gap-4">
                        <div>
                            <p class="text-sm font-medium">
                                Visible in the store
                            </p>
                            <p
                                v-if="!editing"
                                class="text-xs text-muted-foreground"
                            >
                                New products start hidden until they have colors
                                and sizes.
                            </p>
                            <p
                                v-else-if="!hasVariants"
                                class="text-xs text-muted-foreground"
                            >
                                Add a color with a size first.
                            </p>
                            <p v-else class="text-xs text-muted-foreground">
                                Customers can find and buy it.
                            </p>
                        </div>
                        <!-- Without sizes the switch is off and locked. The server enforces it too. -->
                        <ToggleSwitch
                            v-model="form.is_active"
                            label="Visible in the store"
                            :disabled="!editing || !hasVariants"
                        />
                    </div>
                    <InputError :message="form.errors.is_active" />
                </CardContent>
            </Card>

            <div class="flex gap-2">
                <Button
                    type="submit"
                    class="flex-1"
                    :disabled="form.processing"
                >
                    {{
                        form.processing
                            ? "Saving..."
                            : editing
                              ? "Save changes"
                              : "Create product"
                    }}
                </Button>
                <Button type="button" variant="outline" as-child>
                    <Link :href="productsIndex()">Cancel</Link>
                </Button>
            </div>
        </div>
    </form>
</template>
