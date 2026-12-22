<script setup lang="ts">
import { Link, usePage } from "@inertiajs/vue3";
import {
    FolderTree,
    LayoutDashboard,
    Menu,
    Package,
    Quote,
    Settings,
    ShoppingCartIcon,
    SlidersHorizontal,
    Star,
    Store,
    Sun,
    Ticket,
    UserGroup,
} from "@lucide/vue";
import { computed, watch } from "vue";
import ThemeToggle from "@/components/store/ThemeToggle.vue";
import UserMenuContent from "@/components/UserMenuContent.vue";
import { Avatar, AvatarFallback, AvatarImage } from "@/components/ui/avatar";
import { Badge } from "@/components/ui/badge";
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
import { Toaster } from "@/components/ui/sonner";
import { useInitials } from "@/composables/useInitials";
import { home } from "@/routes";
import { dashboard } from "@/routes/admin";
import { index as attributesIndex } from "@/routes/admin/attributes";
import { index as categoriesIndex } from "@/routes/admin/categories";
import { index as couponsIndex } from "@/routes/admin/coupons";
import { index as productsIndex } from "@/routes/admin/products";
import { index as reviewsIndex } from "@/routes/admin/reviews";
import { index as seasonsIndex } from "@/routes/admin/seasons";
import { index as testimonialsIndex } from "@/routes/admin/testimonials";
import { edit as settingsEdit } from "@/actions/App/Http/Controllers/Admin/SiteSettingController";
import { index as customersIndex } from "@/actions/App/Http/Controllers/Admin/CustomerController";
import { index as ordersIndex } from "@/routes/admin/orders";
import { toast } from "vue-sonner";

const page = usePage();
const user = computed(() => page.props.auth.user);
const name = computed(() => page.props.name as string);
const { getInitials } = useInitials();

const items = [
    {
        label: "Dashboard",
        href: dashboard().url,
        icon: LayoutDashboard,
        exact: true,
    },
    {
        label: "Site Settings",
        href: settingsEdit().url,
        icon: Settings,
        exact: false,
    },
    {
        label: "Products",
        href: productsIndex().url,
        icon: Package,
        exact: false,
    },
    {
        label: "Orders",
        href: ordersIndex().url,
        icon: ShoppingCartIcon,
        exact: false,
    },
    {
        label: "Customers",
        href: customersIndex().url,
        icon: UserGroup,
        exact: false,
    },
    {
        label: "Categories",
        href: categoriesIndex().url,
        icon: FolderTree,
        exact: false,
    },
    {
        label: "Attributes",
        href: attributesIndex().url,
        icon: SlidersHorizontal,
        exact: false,
    },
    {
        label: "Coupons",
        href: couponsIndex().url,
        icon: Ticket,
        exact: false,
        badge: 0,
    },
    {
        label: "Reviews",
        href: reviewsIndex().url,
        icon: Star,
        exact: false,
    },
    {
        label: "Testimonials",
        href: testimonialsIndex().url,
        icon: Quote,
        exact: false,
    },
    {
        label: "Seasons",
        href: seasonsIndex().url,
        icon: Sun,
        exact: false,
    },
];

const auth = computed(() => page.props.auth);

// The current address without the "?filters=..." part.
const path = computed(() => page.url.split("?")[0]);

const isActive = (item: (typeof items)[number]) =>
    item.exact ? path.value === item.href : path.value.startsWith(item.href);

const linkClass = (item: (typeof items)[number]) =>
    isActive(item)
        ? "bg-accent text-accent-foreground"
        : "text-muted-foreground hover:bg-accent/60 hover:text-foreground";

watch(
    () =>
        page.props.flash as {
            success?: string | null;
            error?: string | null;
        } | null,
    (flash) => {
        if (flash?.success) toast.success(flash.success);
        if (flash?.error) toast.error(flash.error);
    },
    { immediate: true },
);
</script>

<template>
    <div
        class="min-h-screen bg-background text-foreground lg:grid lg:grid-cols-[16rem_1fr]"
    >
        <!-- SIDEBAR (large screens). sticky + h-screen keeps it in place while the content scrolls. -->
        <aside
            class="sticky top-0 hidden h-screen flex-col border-r border-border bg-card lg:flex"
        >
            <div
                class="flex h-14 items-center gap-2 border-b border-border px-5"
            >
                <span class="font-semibold uppercase tracking-[0.2em]">
                    {{ name }}
                </span>
                <Badge v-if="auth.user?.is_admin" variant="secondary">
                    Admin
                </Badge>
            </div>

            <nav class="flex-1 space-y-1 p-3">
                <template v-if="auth.user?.is_admin">
                    <Link
                        v-for="item in items"
                        :key="item.label"
                        :href="item.href"
                        class="flex items-center gap-3 rounded-md px-3 py-2 text-sm font-medium transition-colors"
                        :class="linkClass(item)"
                    >
                        <component :is="item.icon" class="size-4" />
                        {{ item.label }}
                    </Link>
                </template>
            </nav>

            <div class="border-t border-border p-3">
                <Link
                    :href="home()"
                    class="flex items-center gap-3 rounded-md px-3 py-2 text-sm text-muted-foreground transition-colors hover:bg-accent/60 hover:text-foreground"
                >
                    <Store class="size-4" />
                    Back to store
                </Link>
            </div>
        </aside>

        <div class="flex min-w-0 flex-col">
            <!-- TOP BAR -->
            <header
                class="sticky top-0 z-30 flex h-14 items-center gap-2 border-b border-border bg-background/80 px-4 backdrop-blur sm:px-6"
            >
                <!-- The menu button and drawer, only below "lg" -->
                <Sheet>
                    <SheetTrigger as-child>
                        <Button
                            variant="ghost"
                            size="icon"
                            class="lg:hidden"
                            aria-label="Open menu"
                        >
                            <Menu class="size-5" />
                        </Button>
                    </SheetTrigger>
                    <SheetContent side="left" class="w-72">
                        <SheetHeader>
                            <SheetTitle>{{ name }} Admin</SheetTitle>
                        </SheetHeader>
                        <nav class="space-y-1 px-4">
                            <SheetClose
                                v-for="item in items"
                                :key="item.label"
                                as-child
                            >
                                <Link
                                    :href="item.href"
                                    class="flex items-center gap-3 rounded-md px-3 py-2 text-sm font-medium"
                                    :class="linkClass(item)"
                                >
                                    <component :is="item.icon" class="size-4" />
                                    {{ item.label }}
                                </Link>
                            </SheetClose>
                            <SheetClose as-child>
                                <Link
                                    :href="home()"
                                    class="flex items-center gap-3 rounded-md px-3 py-2 text-sm text-muted-foreground"
                                >
                                    <Store class="size-4" />
                                    Back to store
                                </Link>
                            </SheetClose>
                        </nav>
                    </SheetContent>
                </Sheet>

                <div class="ml-auto flex items-center gap-1">
                    <ThemeToggle />

                    <DropdownMenu v-if="user">
                        <DropdownMenuTrigger as-child>
                            <Button
                                variant="ghost"
                                size="icon"
                                class="rounded-full"
                                aria-label="Account menu"
                            >
                                <Avatar class="size-8">
                                    <AvatarImage
                                        v-if="user.avatar"
                                        :src="user.avatar"
                                        :alt="user.name"
                                    />
                                    <AvatarFallback>
                                        {{ getInitials(user.name) }}
                                    </AvatarFallback>
                                </Avatar>
                            </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end" class="w-56">
                            <UserMenuContent :user="user" />
                        </DropdownMenuContent>
                    </DropdownMenu>
                </div>
            </header>

            <main class="flex-1 p-4 sm:p-6 lg:p-8">
                <slot />
            </main>
        </div>

        <Toaster />
    </div>
</template>
