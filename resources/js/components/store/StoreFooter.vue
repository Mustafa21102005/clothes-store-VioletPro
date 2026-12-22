<script setup lang="ts">
import { Link, usePage } from "@inertiajs/vue3";
import { ArrowUp, Clock, Mail, MapPin, Phone } from "@lucide/vue";
import { computed } from "vue";
import { Button } from "@/components/ui/button";
import { home, login, register } from "@/routes";
import { index as productsIndex } from "@/routes/products";
import { index as addressesIndex } from "@/routes/addresses";
import { index as wishlistIndex } from "@/routes/wishlist";
import { index as ordersIndex } from "@/routes/orders";
import { index as couponIndex } from "@/routes/coupons";
import type { SiteContact } from "@/types/store";

const page = usePage();
const name = computed(() => page.props.name as string);
const year = new Date().getFullYear();

// The logged-in user, or null for a guest. It comes from the "auth" data Laravel shares with every page.
const user = computed(() => page.props.auth.user);

const linkClass = "transition-colors hover:text-foreground";

// The contact details are edited by the admin on the Settings page and shared with every page by HandleInertiaRequests.
const contact = computed(
    () => (page.props.site as { contact: SiteContact }).contact,
);

// "tel:" links may only contain digits and a "+", so we strip spaces, dashes and brackets for the link but still show the number the way the admin typed it.
const phoneHref = computed(
    () => `tel:${contact.value.phone.replace(/[^\d+]/g, "")}`,
);

const shopLinks = [
    { label: "All products", href: productsIndex() },
    { label: "Tops", href: productsIndex({ query: { category: "tops" } }) },
    {
        label: "Bottoms",
        href: productsIndex({ query: { category: "bottoms" } }),
    },
    {
        label: "Outerwear",
        href: productsIndex({ query: { category: "outerwear" } }),
    },
    { label: "Sale", href: productsIndex({ query: { on_sale: 1 } }) },
];

// Scrolls to the top of the page smoothly.
function backToTop() {
    window.scrollTo({ top: 0, behavior: "smooth" });
}
</script>

<template>
    <footer class="mt-16 border-t border-border bg-card">
        <!-- MAIN COLUMNS: 1 on phones, 2 on tablets, 4 on large screens -->
        <div
            class="mx-auto grid max-w-7xl gap-10 px-4 py-12 sm:px-6 md:grid-cols-2 lg:grid-cols-4 lg:px-8"
        >
            <div>
                <Link
                    :href="home()"
                    class="text-lg font-semibold uppercase tracking-[0.25em]"
                >
                    {{ name }}
                </Link>
                <p class="mt-4 max-w-xs text-sm text-muted-foreground">
                    Modern menswear for every day, from essential tees to
                    tailored outerwear.
                </p>
            </div>

            <div>
                <h3 class="text-sm font-semibold uppercase tracking-wider">
                    Shop
                </h3>
                <ul class="mt-4 space-y-2 text-sm text-muted-foreground">
                    <li v-for="link in shopLinks" :key="link.label">
                        <Link :href="link.href" :class="linkClass">
                            {{ link.label }}
                        </Link>
                    </li>
                </ul>
            </div>

            <div>
                <h3 class="text-sm font-semibold uppercase tracking-wider">
                    Account
                </h3>
                <ul
                    v-if="user"
                    class="mt-4 space-y-2 text-sm text-muted-foreground"
                >
                    <li>
                        <Link :href="ordersIndex()" :class="linkClass">
                            My orders
                        </Link>
                    </li>
                    <li>
                        <Link :href="addressesIndex()" :class="linkClass">
                            My addresses
                        </Link>
                    </li>
                    <li>
                        <Link :href="wishlistIndex()" :class="linkClass">
                            My wishlist
                        </Link>
                    </li>
                    <li>
                        <Link :href="couponIndex()" :class="linkClass">
                            My coupons
                        </Link>
                    </li>
                </ul>

                <ul v-else class="mt-4 space-y-2 text-sm text-muted-foreground">
                    <li>
                        <Link :href="login()" :class="linkClass">Log in</Link>
                    </li>
                    <li>
                        <Link :href="register()" :class="linkClass">
                            Create an account
                        </Link>
                    </li>
                </ul>
            </div>

            <!-- CONTACT US -->
            <div>
                <h3 class="text-sm font-semibold uppercase tracking-wider">
                    Contact us
                </h3>
                <ul class="mt-4 space-y-3 text-sm text-muted-foreground">
                    <li class="flex items-start gap-3">
                        <Mail class="mt-0.5 size-4 shrink-0 text-primary" />
                        <a :href="`mailto:${contact.email}`" :class="linkClass">
                            {{ contact.email }}
                        </a>
                    </li>
                    <li class="flex items-start gap-3">
                        <Phone class="mt-0.5 size-4 shrink-0 text-primary" />
                        <a :href="phoneHref" :class="linkClass" dir="ltr">
                            {{ contact.phone }}
                        </a>
                    </li>
                    <li class="flex items-start gap-3">
                        <MapPin class="mt-0.5 size-4 shrink-0 text-primary" />
                        <span>{{ contact.address }}</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <Clock class="mt-0.5 size-4 shrink-0 text-primary" />
                        <span>{{ contact.hours }}</span>
                    </li>
                </ul>
            </div>
        </div>

        <!-- BOTTOM BAR -->
        <div class="border-t border-border">
            <div
                class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-6 sm:px-6 lg:px-8"
            >
                <p class="text-xs text-muted-foreground">
                    &copy; {{ year }} {{ name }}. All rights reserved.
                </p>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    class="cursor-pointer"
                    @click="backToTop"
                >
                    <ArrowUp class="size-4" />
                    Back to top
                </Button>
            </div>
        </div>
    </footer>
</template>
