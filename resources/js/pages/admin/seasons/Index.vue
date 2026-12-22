<script setup lang="ts">
import { Head, router } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import { toast } from "vue-sonner";
import {
    preset,
    update,
} from "@/actions/App/Http/Controllers/Admin/SeasonController";
import ToggleSwitch from "@/components/admin/ToggleSwitch.vue";
import { Button } from "@/components/ui/button";
import AdminLayout from "@/layouts/AdminLayout.vue";
import type { Season } from "@/types/admin";

defineOptions({ layout: AdminLayout });

const props = defineProps<{
    seasons: Season[];
    stats: { active_products: number; visible_products: number };
}>();

const busy = ref(false); // true while a change is being saved, so double clicks can't start two

// Products that are active but kept out of the store by the season rule.
const hiddenCount = computed(
    () => props.stats.active_products - props.stats.visible_products,
);

function toggle(season: Season, value: boolean) {
    busy.value = true;

    router.patch(
        update.url(season.id),
        { is_active: value },
        {
            preserveScroll: true,
            onFinish: () => (busy.value = false),
            onSuccess: () =>
                toast.success(
                    `${season.name} is now ${value ? "visible" : "hidden"}`,
                ),
            onError: () => toast.error("Could not save the change."),
        },
    );
}

// Presets: "show exactly these seasons". Only slugs that exist are sent.
const slugs = computed(() => props.seasons.map((s) => s.slug));

const presets = computed(() =>
    [
        { label: "Spring collection", active: ["spring", "all-season"] },
        { label: "Summer collection", active: ["summer", "all-season"] },
        { label: "Autumn collection", active: ["autumn", "all-season"] },
        { label: "Winter collection", active: ["winter", "all-season"] },
        { label: "Show everything", active: slugs.value },
    ].map((item) => ({
        ...item,
        active: item.active.filter((slug) => slugs.value.includes(slug)),
    })),
);

function applyPreset(label: string, active: string[]) {
    busy.value = true;

    router.post(
        preset.url(),
        { active },
        {
            preserveScroll: true,
            onFinish: () => (busy.value = false),
            onSuccess: () => toast.success(`${label} is now showing`),
            onError: () => toast.error("Could not apply it."),
        },
    );
}
</script>

<template>
    <Head title="Seasons" />

    <div class="space-y-8">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Seasons</h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Choose which seasons the store shows. A product appears if it
                has no season, or at least one of its seasons is on.
            </p>
        </div>

        <!-- WHAT CUSTOMERS SEE RIGHT NOW -->
        <div class="rounded-xl border border-border bg-card p-5">
            <p class="text-sm text-muted-foreground">Showing in the store</p>
            <p class="mt-1 text-3xl font-semibold">
                {{ stats.visible_products }}
                <span class="text-base font-normal text-muted-foreground">
                    of {{ stats.active_products }} active products
                </span>
            </p>
            <p
                v-if="hiddenCount > 0"
                class="mt-1 text-sm text-muted-foreground"
            >
                {{ hiddenCount }} hidden by the season switches.
            </p>
        </div>

        <!-- QUICK PRESETS -->
        <section>
            <h2
                class="text-sm font-semibold uppercase tracking-wider text-muted-foreground"
            >
                Quick presets
            </h2>
            <div class="mt-3 flex flex-wrap gap-2">
                <Button
                    v-for="item in presets"
                    :key="item.label"
                    variant="outline"
                    :disabled="busy"
                    @click="applyPreset(item.label, item.active)"
                >
                    {{ item.label }}
                </Button>
            </div>
        </section>

        <!-- ONE SWITCH PER SEASON -->
        <section>
            <h2
                class="text-sm font-semibold uppercase tracking-wider text-muted-foreground"
            >
                Seasons
            </h2>
            <ul
                class="mt-3 divide-y divide-border rounded-xl border border-border bg-card"
            >
                <li
                    v-for="season in seasons"
                    :key="season.id"
                    class="flex items-center gap-4 px-5 py-4"
                >
                    <div class="min-w-0 flex-1">
                        <p class="font-medium">{{ season.name }}</p>
                        <p class="text-sm text-muted-foreground">
                            {{ season.products_count }}
                            {{
                                season.products_count === 1
                                    ? "product"
                                    : "products"
                            }}
                        </p>
                    </div>
                    <span
                        class="text-sm"
                        :class="
                            season.is_active
                                ? 'text-success'
                                : 'text-muted-foreground'
                        "
                    >
                        {{ season.is_active ? "Visible" : "Hidden" }}
                    </span>
                    <ToggleSwitch
                        :model-value="season.is_active"
                        :label="`Show ${season.name} products`"
                        :disabled="busy"
                        @update:model-value="(value) => toggle(season, value)"
                    />
                </li>
            </ul>
        </section>
    </div>
</template>
