<script setup lang="ts">
import { Link, usePage } from "@inertiajs/vue3";
import { ArrowLeft, Heart, PackageCheck, Ticket } from "@lucide/vue";
import { home } from "@/routes";

// title and description come from each page's defineOptions({ layout: { title, description } }).
defineProps<{
    title?: string;
    description?: string;
}>();

const page = usePage();
const name = page.props.name as string; // the store name, shared by the server on every page

const perks = [
    { icon: PackageCheck, text: "Track every order, step by step" },
    { icon: Ticket, text: "Earn reward coupons on your orders" },
    { icon: Heart, text: "Save your favourites for later" },
];
</script>

<template>
    <div class="min-h-svh bg-background text-foreground lg:grid lg:grid-cols-2">
        <aside
            class="relative hidden flex-col justify-between overflow-hidden border-r border-border bg-card p-12 lg:flex"
        >
            <!-- Soft rose-gold glows in two corners. color-mix() makes the theme's primary color see-through. -->
            <div
                class="pointer-events-none absolute inset-0"
                :style="{
                    background:
                        'radial-gradient(60% 50% at 15% 0%, color-mix(in oklab, var(--primary) 22%, transparent), transparent), radial-gradient(50% 40% at 100% 100%, color-mix(in oklab, var(--primary) 14%, transparent), transparent)',
                }"
            />

            <Link
                :href="home()"
                class="relative flex items-center gap-3 self-start"
            >
                <span class="text-lg font-semibold uppercase tracking-[0.2em]">
                    {{ name }}
                </span>
            </Link>

            <div class="relative max-w-md">
                <h2 class="text-4xl leading-tight font-semibold tracking-tight">
                    Clothes you'll love wearing.
                </h2>
                <p class="mt-4 text-muted-foreground">
                    Create an account to make shopping with us easier.
                </p>

                <ul class="mt-8 space-y-4">
                    <li
                        v-for="perk in perks"
                        :key="perk.text"
                        class="flex items-center gap-3 text-sm"
                    >
                        <span
                            class="flex size-9 shrink-0 items-center justify-center rounded-full bg-primary/15 text-primary"
                        >
                            <component :is="perk.icon" class="size-4" />
                        </span>
                        {{ perk.text }}
                    </li>
                </ul>
            </div>

            <p class="relative text-xs text-muted-foreground">
                &copy; {{ new Date().getFullYear() }} {{ name }}
            </p>
        </aside>

        <main
            class="flex min-h-svh flex-col justify-center px-6 py-10 sm:px-10"
        >
            <div class="mx-auto w-full max-w-sm space-y-8">
                <Link
                    :href="home()"
                    class="flex items-center justify-center gap-3 lg:hidden"
                >
                    <span
                        class="text-lg font-semibold uppercase tracking-[0.2em]"
                    >
                        {{ name }}
                    </span>
                </Link>

                <div class="space-y-2 text-center lg:text-left">
                    <h1 class="text-2xl font-semibold tracking-tight">
                        {{ title }}
                    </h1>
                    <p v-if="description" class="text-sm text-muted-foreground">
                        {{ description }}
                    </p>
                </div>

                <div>
                    <slot />
                </div>

                <Link
                    :href="home()"
                    class="flex items-center justify-center gap-2 text-sm text-muted-foreground transition-colors hover:text-foreground lg:justify-start"
                >
                    <ArrowLeft class="size-4" />
                    Back to store
                </Link>
            </div>
        </main>
    </div>
</template>
