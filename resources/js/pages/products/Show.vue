<script setup lang="ts">
import { Head, Link, router, useForm } from "@inertiajs/vue3";
import { CircleAlert, Minus, Plus } from "@lucide/vue";
import { computed, ref } from "vue";
import ProductCard from "@/components/store/ProductCard.vue";
import ProductGallery from "@/components/store/ProductGallery.vue";
import SizeGuideDrawer from "@/components/store/SizeGuideDrawer.vue";
import { Badge } from "@/components/ui/badge";
import {
    Breadcrumb,
    BreadcrumbItem,
    BreadcrumbLink,
    BreadcrumbList,
    BreadcrumbPage,
    BreadcrumbSeparator,
} from "@/components/ui/breadcrumb";
import { Button } from "@/components/ui/button";
import StoreLayout from "@/layouts/StoreLayout.vue";
import { formatPrice } from "@/lib/format";
import { home } from "@/routes";
import { index as productsIndex } from "@/routes/products";
import type {
    MyReview,
    ProductDetail,
    ProductReviews,
    ProductSummary,
    ProductVariant,
} from "@/types/store";
import { store as addItem } from "@/actions/App/Http/Controllers/CartItemController";
import { index as cartIndex } from "@/routes/cart";
import { toast } from "vue-sonner";
import { Alert, AlertDescription, AlertTitle } from "@/components/ui/alert";
import ReviewsSection from "@/components/store/ReviewsSection.vue";
import StarRating from "@/components/store/StarRating.vue";

defineOptions({ layout: StoreLayout });

const props = defineProps<{
    product: ProductDetail;
    related: ProductSummary[];
    max_per_order: number;
    reviews: ProductReviews;
    my_review: MyReview | null;
    can_review: boolean;
}>();

// STATE: what the visitor has chosen so far.
const selectedColorId = ref(props.product.colors[0]?.id); // first color by default
const selectedSize = ref<string | null>(null); // no size until they pick one
const quantity = ref(1);

// useForm manages a request's data, its loading state (processing), and its validation errors for us.
const form = useForm({ variant_id: 0, quantity: 1 });

const selectedColor = computed(
    () =>
        props.product.colors.find((c) => c.id === selectedColorId.value) ??
        props.product.colors[0],
);

const selectedVariant = computed<ProductVariant | null>(
    () =>
        selectedColor.value.variants.find(
            (v) => v.size === selectedSize.value,
        ) ?? null,
);

// The price shown: the chosen size's price, or the product's price while no size is chosen.
const currentPrice = computed(
    () => selectedVariant.value?.price ?? props.product.final_price,
);

// The struck-through old price only makes sense while the sale price is the one being shown.
const showOldPrice = computed(
    () =>
        props.product.on_sale &&
        currentPrice.value === props.product.final_price,
);

// The "+" button stops here. Math.max(1, ...) keeps it from ever showing 0 in the stepper.
const maxQuantity = computed(() => Math.max(1, addable.value));

// How many MORE of the selected size the customer can still add.
// The smaller of the stock and the per-order limit, minus what is already in the cart, and never below 0.
const addable = computed(() => {
    const variant = selectedVariant.value;
    if (!variant) return 0;

    return Math.max(
        0,
        Math.min(variant.stock, props.max_per_order) - variant.in_cart,
    );
});

const canAdd = computed(() => addable.value > 0);

const buttonLabel = computed(() => {
    const variant = selectedVariant.value;
    if (!variant) return "Select a size";
    if (variant.stock === 0) return "Sold out";
    if (addable.value === 0) return "Maximum in your cart";
    return "Add to cart";
});

const stockMessage = computed(() => {
    const variant = selectedVariant.value;
    if (!variant) return null;
    if (variant.stock === 0)
        return { text: "Sold out", class: "text-destructive" };

    if (addable.value === 0) {
        const text =
            variant.in_cart >= variant.stock
                ? `All ${variant.stock} available are in your cart`
                : `You have ${variant.in_cart} in your cart, the most you can order`;

        return { text, class: "text-muted-foreground" };
    }

    // A short note appended to the normal messages when part of the stock is already in the cart.
    const note =
        variant.in_cart > 0 ? ` (${variant.in_cart} in your cart)` : "";

    if (variant.stock <= 5)
        return {
            text: `Only ${variant.stock} left${note}`,
            class: "text-destructive",
        };
    return { text: `In stock${note}`, class: "text-success" };
});

const fit = computed(
    () => props.product.attributes.find((a) => a.name === "Fit")?.value ?? null,
);

// ACTIONS
function chooseColor(id: number) {
    form.clearErrors();

    selectedColorId.value = id;

    // Keep the chosen size only if the new color also has it in stock; otherwise clear it.
    const sameSize = selectedColor.value.variants.find(
        (v) => v.size === selectedSize.value,
    );
    if (!sameSize || sameSize.stock === 0) selectedSize.value = null;

    quantity.value = 1;
}

function chooseSize(variant: ProductVariant) {
    form.clearErrors();

    if (variant.stock === 0) return; // sold-out buttons are disabled, this is just a safety net
    selectedSize.value = variant.size;
    quantity.value = 1; // a new size may have less stock, so start again from 1
}

function addToCart() {
    if (!selectedVariant.value) return;

    form.variant_id = selectedVariant.value.id;
    form.quantity = quantity.value;

    form.post(addItem.url(), {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            quantity.value = 1;

            toast.success("Added to cart", {
                description: `${props.product.name} · ${selectedColor.value.name} · Size ${selectedSize.value}`,
                action: {
                    label: "View cart",
                    onClick: () => router.visit(cartIndex().url),
                },
            });
        },
    });
}
</script>

<template>
    <Head :title="product.name" />

    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <!-- Breadcrumbs: Home > Shop > Tops > T-shirts > Product -->
        <Breadcrumb>
            <BreadcrumbList>
                <BreadcrumbItem>
                    <BreadcrumbLink as-child>
                        <Link :href="home()">Home</Link>
                    </BreadcrumbLink>
                </BreadcrumbItem>
                <BreadcrumbSeparator />
                <BreadcrumbItem>
                    <BreadcrumbLink as-child>
                        <Link :href="productsIndex()">Shop</Link>
                    </BreadcrumbLink>
                </BreadcrumbItem>
                <template v-if="product.parent_category">
                    <BreadcrumbSeparator />
                    <BreadcrumbItem>
                        <BreadcrumbLink as-child>
                            <Link
                                :href="
                                    productsIndex({
                                        query: {
                                            category:
                                                product.parent_category.slug,
                                        },
                                    })
                                "
                            >
                                {{ product.parent_category.name }}
                            </Link>
                        </BreadcrumbLink>
                    </BreadcrumbItem>
                </template>
                <BreadcrumbSeparator />
                <BreadcrumbItem>
                    <BreadcrumbLink as-child>
                        <Link
                            :href="
                                productsIndex({
                                    query: { category: product.category.slug },
                                })
                            "
                        >
                            {{ product.category.name }}
                        </Link>
                    </BreadcrumbLink>
                </BreadcrumbItem>
                <BreadcrumbSeparator />
                <BreadcrumbItem>
                    <BreadcrumbPage>{{ product.name }}</BreadcrumbPage>
                </BreadcrumbItem>
            </BreadcrumbList>
        </Breadcrumb>

        <div class="mt-6 grid gap-10 lg:grid-cols-2">
            <!-- LEFT: gallery. On large screens it stays in view while the right side scrolls. -->
            <div class="lg:sticky lg:top-24 lg:self-start">
                <!-- The images come from the SELECTED color, so clicking a swatch changes the whole gallery -->
                <ProductGallery
                    :images="selectedColor.images"
                    :name="product.name"
                />
            </div>

            <!-- RIGHT: information and choices -->
            <div>
                <p
                    class="text-xs uppercase tracking-wider text-muted-foreground"
                >
                    {{ product.category.name }}
                </p>
                <h1 class="mt-1 text-3xl font-semibold tracking-tight">
                    {{ product.name }}
                </h1>

                <!-- The rating summary: stars, the average, and a link that jumps down to the reviews -->
                <a
                    v-if="reviews.summary.count"
                    href="#reviews"
                    class="mt-2 inline-flex items-center gap-2 text-sm text-muted-foreground hover:text-foreground"
                >
                    <StarRating :value="reviews.summary.average" />
                    <span>
                        {{ reviews.summary.average.toFixed(1) }} ({{
                            reviews.summary.count
                        }})
                    </span>
                </a>

                <div class="mt-4 flex items-baseline gap-3">
                    <span class="text-2xl font-semibold">
                        {{ formatPrice(currentPrice) }}
                    </span>
                    <span
                        v-if="showOldPrice"
                        class="text-lg text-muted-foreground line-through"
                    >
                        {{ formatPrice(product.base_price) }}
                    </span>
                    <Badge v-if="product.on_sale">
                        -{{ product.discount_percent }}%
                    </Badge>
                </div>

                <!-- COLOR -->
                <div class="mt-8">
                    <p class="text-sm">
                        <span class="font-semibold">Color: </span>
                        <span class="text-muted-foreground">
                            {{ selectedColor.name }}
                        </span>
                    </p>
                    <div class="mt-3 flex flex-wrap gap-3">
                        <button
                            v-for="color in product.colors"
                            :key="color.id"
                            type="button"
                            :title="color.name"
                            :aria-label="color.name"
                            :aria-pressed="color.id === selectedColor.id"
                            class="size-9 rounded-full border border-border transition-shadow"
                            :class="
                                color.id === selectedColor.id
                                    ? 'ring-2 ring-primary ring-offset-2 ring-offset-background'
                                    : 'hover:ring-2 hover:ring-border'
                            "
                            :style="{ backgroundColor: color.hex }"
                            @click="chooseColor(color.id)"
                        />
                    </div>
                </div>

                <!-- SIZE -->
                <div class="mt-8">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-semibold">Size</p>
                        <SizeGuideDrawer
                            :guide="product.size_guide"
                            :fit="fit"
                            :selected-size="selectedSize"
                        />
                    </div>

                    <div class="mt-3 flex flex-wrap gap-2">
                        <button
                            v-for="variant in selectedColor.variants"
                            :key="variant.id"
                            type="button"
                            :disabled="variant.stock === 0"
                            :aria-pressed="variant.size === selectedSize"
                            :title="
                                variant.stock === 0 ? 'Sold out' : undefined
                            "
                            class="min-w-12 rounded-md border px-3 py-2 text-sm transition-colors"
                            :class="[
                                variant.size === selectedSize
                                    ? 'border-primary bg-primary text-primary-foreground'
                                    : 'border-border hover:bg-accent',
                                variant.stock === 0
                                    ? 'border-dashed text-muted-foreground line-through opacity-50 hover:bg-transparent'
                                    : '',
                            ]"
                            @click="chooseSize(variant)"
                        >
                            {{ variant.size }}
                        </button>
                    </div>

                    <p
                        v-if="stockMessage"
                        class="mt-3 text-sm font-medium"
                        :class="stockMessage.class"
                    >
                        {{ stockMessage.text }}
                    </p>
                </div>

                <!-- QUANTITY + ADD TO CART -->
                <div class="mt-8 flex items-center gap-3">
                    <div
                        class="flex items-center rounded-md border border-border"
                    >
                        <Button
                            variant="ghost"
                            size="icon"
                            aria-label="Decrease quantity"
                            :disabled="!canAdd || quantity <= 1"
                            @click="quantity--"
                        >
                            <Minus class="size-4" />
                        </Button>
                        <span
                            class="w-8 text-center text-sm font-medium"
                            aria-live="polite"
                            >{{ quantity }}</span
                        >
                        <Button
                            variant="ghost"
                            size="icon"
                            aria-label="Increase quantity"
                            :disabled="!canAdd || quantity >= maxQuantity"
                            @click="quantity++"
                        >
                            <Plus class="size-4" />
                        </Button>
                    </div>

                    <Button
                        size="lg"
                        class="flex-1"
                        :disabled="!canAdd || form.processing"
                        @click="addToCart"
                    >
                        {{ buttonLabel }}
                    </Button>
                </div>

                <Alert
                    v-if="form.errors.quantity || form.errors.variant_id"
                    variant="destructive"
                    class="mt-4"
                >
                    <CircleAlert />
                    <AlertTitle>We couldn't add this to your cart</AlertTitle>
                    <AlertDescription>{{
                        form.errors.quantity ?? form.errors.variant_id
                    }}</AlertDescription>
                </Alert>

                <!-- DETAILS -->
                <div class="mt-10 border-t border-border pt-8">
                    <h2 class="text-sm font-semibold uppercase tracking-wider">
                        Details
                    </h2>
                    <p
                        v-if="product.description"
                        class="mt-3 text-sm leading-relaxed text-muted-foreground"
                    >
                        {{ product.description }}
                    </p>
                    <dl class="mt-5 grid grid-cols-2 gap-x-6 gap-y-3 text-sm">
                        <div
                            v-for="attribute in product.attributes"
                            :key="attribute.name"
                        >
                            <dt class="text-muted-foreground">
                                {{ attribute.name }}
                            </dt>
                            <dd class="font-medium">{{ attribute.value }}</dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>

        <ReviewsSection
            class="mt-20 border-t border-border pt-12"
            :product="{ id: product.id, name: product.name }"
            :reviews="reviews"
            :my-review="my_review"
            :can-review="can_review"
        />

        <!-- RELATED PRODUCTS -->
        <section v-if="related.length" class="mt-20">
            <h2 class="text-xl font-semibold tracking-tight">
                You may also like
            </h2>
            <div
                class="mt-6 grid grid-cols-2 gap-x-4 gap-y-8 sm:gap-x-6 md:grid-cols-4"
            >
                <ProductCard
                    v-for="item in related"
                    :key="item.id"
                    :product="item"
                />
            </div>
        </section>
    </div>
</template>
