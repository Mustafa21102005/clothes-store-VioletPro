<script setup lang="ts">
import { Link, usePage } from "@inertiajs/vue3";
import { Heart, Menu, Search, ShoppingBag } from "@lucide/vue";
import { computed, ref } from "vue";
import SearchModal from "@/components/store/SearchModal.vue";
import ThemeToggle from "@/components/store/ThemeToggle.vue";
import UserMenuContent from "@/components/UserMenuContent.vue";
import { Avatar, AvatarFallback, AvatarImage } from "@/components/ui/avatar";
import { Button } from "@/components/ui/button";
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from "@/components/ui/dropdown-menu";
import {
    Sheet,
    SheetClose,
    SheetContent,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from "@/components/ui/sheet";
import { useInitials } from "@/composables/useInitials";
import { useWishlist } from "@/composables/useWishlist";
import { home, login, register } from "@/routes";
import { dashboard as adminDashboard } from "@/routes/admin";
import { index as cartIndex } from "@/routes/cart";
import { index as productsIndex } from "@/routes/products";
import { index as wishlistIndex } from "@/routes/wishlist";

const page = usePage();
const auth = computed(() => page.props.auth);
const name = computed(() => page.props.name as string);

const { getInitials } = useInitials();
const cartCount = computed(() => (page.props.cart as { count: number }).count);
const { count: wishlistCount } = useWishlist();

const searchOpen = ref(false);

const links = [
    { label: "Shop", href: productsIndex() },
    { label: "Tops", href: productsIndex({ query: { category: "tops" } }) },
    {
        label: "Bottoms",
        href: productsIndex({ query: { category: "bottoms" } }),
    },
    {
        label: "Outerwear",
        href: productsIndex({ query: { category: "outerwear" } }),
    },
    {
        label: "Sale",
        href: productsIndex({ query: { on_sale: 1 } }),
        highlight: true,
    },
];

// The classes of a link inside the slide-out menu (written once, used several times below).
const menuLinkClass =
    "flex items-center justify-between rounded-md px-3 py-2 text-base font-medium hover:bg-accent";
</script>

<template>
    <header
        class="sticky top-0 z-40 w-full border-b border-border bg-background/80 backdrop-blur"
    >
        <div
            class="mx-auto flex h-16 max-w-7xl items-center gap-2 px-4 sm:px-6 lg:px-8"
        >
            <!-- Mobile menu. shrink-0: the button must never be squeezed by a long logo -->
            <Sheet>
                <SheetTrigger as-child>
                    <Button
                        variant="ghost"
                        size="icon"
                        class="shrink-0 lg:hidden"
                        aria-label="Open menu"
                    >
                        <Menu class="size-5" />
                    </Button>
                </SheetTrigger>
                <SheetContent side="left" class="w-72">
                    <SheetHeader>
                        <SheetTitle>{{ name }}</SheetTitle>
                    </SheetHeader>

                    <nav class="flex flex-col gap-1 px-4">
                        <SheetClose
                            v-for="link in links"
                            :key="link.label"
                            as-child
                        >
                            <Link
                                :href="link.href"
                                :class="[
                                    menuLinkClass,
                                    link.highlight ? 'text-destructive' : '',
                                ]"
                            >
                                {{ link.label }}
                            </Link>
                        </SheetClose>
                    </nav>

                    <!-- Things the phone header has no room for. From "sm" up they live in the header instead. -->
                    <div
                        class="mt-4 flex flex-col gap-1 border-t border-border px-4 pt-4"
                    >
                        <SheetClose as-child>
                            <Link
                                :href="wishlistIndex()"
                                :class="menuLinkClass"
                            >
                                <span class="flex items-center gap-2">
                                    <Heart class="size-4" />
                                    Wishlist
                                </span>
                                <span
                                    v-if="wishlistCount > 0"
                                    class="text-sm text-muted-foreground"
                                >
                                    {{ wishlistCount }}
                                </span>
                            </Link>
                        </SheetClose>

                        <SheetClose v-if="auth.user?.is_admin" as-child>
                            <Link
                                :href="adminDashboard()"
                                :class="menuLinkClass"
                            >
                                Admin
                            </Link>
                        </SheetClose>

                        <template v-if="!auth.user">
                            <SheetClose as-child>
                                <Link :href="login()" :class="menuLinkClass">
                                    Log in
                                </Link>
                            </SheetClose>
                            <SheetClose as-child>
                                <Link :href="register()" :class="menuLinkClass">
                                    Sign up
                                </Link>
                            </SheetClose>
                        </template>

                        <div
                            class="flex items-center justify-between px-3 py-2"
                        >
                            <span class="text-base font-medium">Theme</span>
                            <ThemeToggle />
                        </div>
                    </div>
                </SheetContent>
            </Sheet>

            <!-- Logo. min-w-0 + truncate: when space runs out it shows "..." instead of pushing the icons off the screen.
                 Smaller and tighter on phones, the full size from "sm" up. -->
            <Link
                :href="home()"
                class="min-w-0 truncate text-base font-semibold uppercase tracking-[0.15em] sm:text-lg sm:tracking-[0.25em]"
            >
                {{ name }}
            </Link>

            <!-- Desktop navigation -->
            <nav class="ml-8 hidden items-center gap-6 lg:flex">
                <Link
                    v-for="link in links"
                    :key="link.label"
                    :href="link.href"
                    class="text-sm font-medium transition-colors hover:text-foreground"
                    :class="
                        link.highlight
                            ? 'text-destructive'
                            : 'text-muted-foreground'
                    "
                >
                    {{ link.label }}
                </Link>
            </nav>

            <!-- Right actions. shrink-0: the icons keep their size, the logo is what gives way. -->
            <div class="ml-auto flex shrink-0 items-center gap-1">
                <!-- Unified Search Trigger (Desktop pill + Mobile icon) -->
                <button
                    type="button"
                    aria-label="Search products"
                    class="mr-1 hidden h-9 w-48 cursor-pointer items-center justify-between rounded-md border border-input bg-background px-3 text-sm text-muted-foreground transition-colors hover:bg-accent/50 hover:text-foreground md:flex lg:w-56"
                    @click="searchOpen = true"
                >
                    <span class="flex items-center gap-2">
                        <Search class="size-4" />
                        <span>Search...</span>
                    </span>
                    <kbd
                        class="pointer-events-none rounded border border-border bg-muted px-1.5 py-0.5 font-mono text-[10px] font-medium text-muted-foreground"
                    >
                        CTRL + K
                    </kbd>
                </button>

                <Button
                    variant="ghost"
                    size="icon"
                    class="md:hidden"
                    aria-label="Search products"
                    @click="searchOpen = true"
                >
                    <Search class="size-5" />
                </Button>

                <Button
                    v-if="auth.user?.is_admin"
                    variant="ghost"
                    size="sm"
                    as-child
                    class="hidden sm:inline-flex"
                >
                    <Link :href="adminDashboard()">Admin</Link>
                </Button>

                <!-- Hidden on phones (it is in the slide-out menu there). A wrapper div, because we don't
                     know if ThemeToggle passes a class down to its button. -->
                <div class="hidden sm:block">
                    <ThemeToggle />
                </div>

                <!-- The wishlist heart is in the slide-out menu on phones -->
                <Button
                    variant="ghost"
                    size="icon"
                    class="relative hidden sm:inline-flex"
                    aria-label="Wishlist"
                    as-child
                >
                    <Link :href="wishlistIndex()">
                        <Heart class="size-5" />
                        <span
                            v-if="wishlistCount > 0"
                            class="absolute -right-0.5 -top-0.5 flex size-4 items-center justify-center rounded-full bg-primary text-[10px] font-semibold text-primary-foreground"
                        >
                            {{ wishlistCount }}
                        </span>
                    </Link>
                </Button>

                <Button
                    variant="ghost"
                    size="icon"
                    class="relative"
                    aria-label="Cart"
                    as-child
                >
                    <Link :href="cartIndex()">
                        <ShoppingBag class="size-5" />
                        <span
                            v-if="cartCount > 0"
                            class="absolute -right-0.5 -top-0.5 flex size-4 items-center justify-center rounded-full bg-primary text-[10px] font-semibold text-primary-foreground"
                        >
                            {{ cartCount }}
                        </span>
                    </Link>
                </Button>

                <DropdownMenu v-if="auth.user">
                    <DropdownMenuTrigger as-child>
                        <Button
                            variant="ghost"
                            size="icon"
                            class="rounded-full"
                            aria-label="Account menu"
                        >
                            <Avatar class="size-8">
                                <AvatarImage
                                    v-if="auth.user.avatar"
                                    :src="auth.user.avatar"
                                    :alt="auth.user.name"
                                />
                                <AvatarFallback>{{
                                    getInitials(auth.user.name)
                                }}</AvatarFallback>
                            </Avatar>
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end" class="w-56">
                        <UserMenuContent :user="auth.user" />
                    </DropdownMenuContent>
                </DropdownMenu>

                <template v-else>
                    <Button
                        variant="ghost"
                        as-child
                        class="hidden sm:inline-flex"
                    >
                        <Link :href="login()">Log in</Link>
                    </Button>
                    <!-- On phones "Sign up" is in the slide-out menu -->
                    <Button as-child class="hidden sm:inline-flex">
                        <Link :href="register()">Sign up</Link>
                    </Button>
                </template>
            </div>
        </div>
    </header>

    <SearchModal v-model:open="searchOpen" />
</template>
