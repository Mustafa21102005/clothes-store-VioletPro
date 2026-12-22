<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import {
    MapPin,
    Package,
    Palette,
    ShieldCheck,
    Ticket,
    User,
} from "@lucide/vue";
import { useCurrentUrl } from "@/composables/useCurrentUrl";
import { toUrl } from "@/lib/utils";
import { index as addressesIndex } from "@/routes/addresses";
import { edit as editAppearance } from "@/routes/appearance";
import { index as couponsIndex } from "@/routes/coupons";
import { index as ordersIndex } from "@/routes/orders";
import { edit as editProfile } from "@/routes/profile";
import { edit as editSecurity } from "@/routes/security";
import type { NavItem } from "@/types";

// The side menu has two groups: the account SETTINGS, and quick links to the customer's SHOPPING pages
// (orders, addresses, coupons), so "My account" is one place to start from.
const settingsItems: NavItem[] = [
    { title: "Profile", href: editProfile(), icon: User },
    { title: "Security", href: editSecurity(), icon: ShieldCheck },
    { title: "Appearance", href: editAppearance(), icon: Palette },
];

const shoppingItems: NavItem[] = [
    { title: "My orders", href: ordersIndex(), icon: Package },
    { title: "Addresses", href: addressesIndex(), icon: MapPin },
    { title: "My coupons", href: couponsIndex(), icon: Ticket },
];

const { isCurrentOrParentUrl } = useCurrentUrl();

const linkClass = (item: NavItem) =>
    isCurrentOrParentUrl(item.href)
        ? "bg-accent text-accent-foreground"
        : "text-muted-foreground hover:bg-accent/60 hover:text-foreground";
</script>

<template>
    <div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8">
        <div class="mb-8">
            <h1 class="text-2xl font-semibold tracking-tight">My account</h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Manage your profile, security and shopping details
            </p>
        </div>

        <div class="flex flex-col gap-8 lg:flex-row lg:gap-12">
            <aside class="w-full shrink-0 lg:w-52">
                <nav class="space-y-6" aria-label="Account">
                    <div>
                        <p
                            class="mb-2 px-3 text-xs font-medium uppercase tracking-wider text-muted-foreground"
                        >
                            Settings
                        </p>
                        <!-- A row that scrolls sideways on phones, a column from "lg" up -->
                        <div
                            class="flex gap-1 overflow-x-auto lg:flex-col lg:overflow-visible"
                        >
                            <Link
                                v-for="item in settingsItems"
                                :key="toUrl(item.href)"
                                :href="item.href"
                                class="flex shrink-0 items-center gap-3 rounded-md px-3 py-2 text-sm font-medium transition-colors"
                                :class="linkClass(item)"
                            >
                                <component
                                    :is="item.icon"
                                    v-if="item.icon"
                                    class="size-4"
                                />
                                {{ item.title }}
                            </Link>
                        </div>
                    </div>

                    <div>
                        <p
                            class="mb-2 px-3 text-xs font-medium uppercase tracking-wider text-muted-foreground"
                        >
                            Shopping
                        </p>
                        <div
                            class="flex gap-1 overflow-x-auto lg:flex-col lg:overflow-visible"
                        >
                            <Link
                                v-for="item in shoppingItems"
                                :key="toUrl(item.href)"
                                :href="item.href"
                                class="flex shrink-0 items-center gap-3 rounded-md px-3 py-2 text-sm font-medium text-muted-foreground transition-colors hover:bg-accent/60 hover:text-foreground"
                            >
                                <component
                                    :is="item.icon"
                                    v-if="item.icon"
                                    class="size-4"
                                />
                                {{ item.title }}
                            </Link>
                        </div>
                    </div>
                </nav>
            </aside>

            <div class="min-w-0 max-w-2xl flex-1 space-y-6">
                <slot />
            </div>
        </div>
    </div>
</template>
