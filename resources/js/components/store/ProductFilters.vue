<script setup lang="ts">
import { useDebounceFn } from "@vueuse/core";
import { ChevronRight } from "@lucide/vue";
import { computed, ref, watch } from "vue";
import FilterGroup from "@/components/store/FilterGroup.vue";
import { Checkbox } from "@/components/ui/checkbox";
import { Input } from "@/components/ui/input";
import { isOnSale } from "@/lib/filters";
import type { Filters, Sidebar, SidebarCategory } from "@/types/store";

const props = defineProps<{
    sidebar: Sidebar; // the lists to display (categories, colors...)
    filters: Filters; // what is currently selected
}>();

// This component never navigates by itself. It only announces "the filters should become this",
// and the page decides what to do. That keeps it reusable for desktop AND the mobile drawer.
const emit = defineEmits<{ change: [filters: Filters] }>();

// ---------------------------------------------------------------------------------------------
// CHANGING FILTERS (the same logic as before)
// ---------------------------------------------------------------------------------------------

function setCategory(slug?: string) {
    emit("change", { ...props.filters, category: slug });
}

function toggleAttr(attributeSlug: string, valueSlug: string) {
    const current = props.filters.attr?.[attributeSlug] ?? [];
    const next = current.includes(valueSlug)
        ? current.filter((v) => v !== valueSlug)
        : [...current, valueSlug];

    emit("change", {
        ...props.filters,
        attr: { ...props.filters.attr, [attributeSlug]: next },
    });
}

// Colors and sizes work the same way, so one function handles both.
function toggleList(key: "color" | "size", value: string) {
    const current = props.filters[key] ?? [];
    const next = current.includes(value)
        ? current.filter((v) => v !== value)
        : [...current, value];

    emit("change", { ...props.filters, [key]: next } as Filters);
}

function toggleSale(checked: boolean) {
    emit("change", { ...props.filters, on_sale: checked ? 1 : undefined });
}

// PRICE: the inputs keep their own text while the visitor types.
const minInput = ref(String(props.filters.min_price ?? ""));
const maxInput = ref(String(props.filters.max_price ?? ""));

// When the URL changes from outside (a chip removed, "clear all", the Back button), refresh the boxes.
watch(
    () => [props.filters.min_price, props.filters.max_price],
    ([min, max]) => {
        minInput.value = String(min ?? "");
        maxInput.value = String(max ?? "");
    },
);

// Wait until the visitor stops typing for 600 ms, so we don't reload on every keystroke.
const applyPrice = useDebounceFn(() => {
    const sameMin = String(props.filters.min_price ?? "") === minInput.value;
    const sameMax = String(props.filters.max_price ?? "") === maxInput.value;
    if (sameMin && sameMax) return;

    emit("change", {
        ...props.filters,
        min_price: minInput.value === "" ? undefined : minInput.value,
        max_price: maxInput.value === "" ? undefined : maxInput.value,
    });
}, 600);

watch([minInput, maxInput], applyPrice);

// ---------------------------------------------------------------------------------------------
// COUNTS for the little bubbles on the group headers
// ---------------------------------------------------------------------------------------------

const attrCount = (slug: string) => (props.filters.attr?.[slug] ?? []).length;

const priceActive = computed(() => {
    const min = props.filters.min_price;
    const max = props.filters.max_price;

    return (min !== undefined && min !== "") ||
        (max !== undefined && max !== "")
        ? 1
        : 0;
});

// ---------------------------------------------------------------------------------------------
// CATEGORIES: each main category can open to show its sub-categories
// ---------------------------------------------------------------------------------------------

// What the visitor opened or closed by hand: { tops: true, bottoms: false }. A missing key means "decide for me".
const expandedParents = ref<Record<string, boolean>>({});

// Is the selected category this parent, or one of its children?
const selectedInside = (parent: SidebarCategory) =>
    props.filters.category === parent.slug ||
    parent.children.some((child) => child.slug === props.filters.category);

// ?? picks the visitor's choice when there is one, otherwise "open if the selected category is inside".
// So the category you are browsing is always visible, without you opening anything.
const isParentOpen = (parent: SidebarCategory) =>
    expandedParents.value[parent.slug] ?? selectedInside(parent);

function toggleParent(parent: SidebarCategory) {
    expandedParents.value[parent.slug] = !isParentOpen(parent);
}

const categoryClass = (active: boolean) =>
    active
        ? "font-semibold text-foreground"
        : "text-muted-foreground transition-colors hover:text-foreground";

// ---------------------------------------------------------------------------------------------
// "SHOW MORE" for long lists (fabric, colors)
// ---------------------------------------------------------------------------------------------

const VALUE_LIMIT = 4; // how many attribute values to show before the "Show more" button
const COLOR_LIMIT = 12; // how many color swatches to show before the "Show more" button
const MIN_HIDDEN = 2; // only hide items when at least this many get hidden, so we never offer "Show 1 more"

// Which lists the visitor expanded: { "attr:fabric": true, colors: true }
const expandedLists = ref<Record<string, boolean>>({});

function toggleExpanded(key: string) {
    expandedLists.value[key] = !expandedLists.value[key];
}

interface ListView<T> {
    visible: T[]; // what to draw
    hidden: number; // how many are being kept back
    expanded: boolean;
}

// Decides what part of a list to show. A SELECTED item is always shown, even beyond the limit,
// so a selection can never disappear behind "Show more".
function limitedView<T>(
    items: T[],
    limit: number,
    key: string,
    isSelected: (item: T) => boolean,
): ListView<T> {
    const expanded = Boolean(expandedLists.value[key]);

    if (expanded || items.length - limit < MIN_HIDDEN) {
        return { visible: items, hidden: 0, expanded };
    }

    const visible = items.filter(
        (item, index) => index < limit || isSelected(item),
    );

    return { visible, hidden: items.length - visible.length, expanded };
}

// One view per attribute group (fabric, fit, season, occasion), keyed by the attribute's slug.
const attributeViews = computed(() =>
    Object.fromEntries(
        props.sidebar.attributes.map((attribute) => [
            attribute.slug,
            limitedView(
                attribute.values,
                VALUE_LIMIT,
                `attr:${attribute.slug}`,
                (item) =>
                    (props.filters.attr?.[attribute.slug] ?? []).includes(
                        item.slug,
                    ),
            ),
        ]),
    ),
);

const colorView = computed(() =>
    limitedView(props.sidebar.colors, COLOR_LIMIT, "colors", (color) =>
        (props.filters.color ?? []).includes(color.name),
    ),
);

// The "Show more / Show less" text button, shared by every list that uses it.
const moreButtonClass =
    "mt-3 text-xs font-medium text-muted-foreground underline-offset-2 hover:text-foreground hover:underline";
</script>

<template>
    <div>
        <!-- ON SALE: one checkbox, so it stays visible instead of hiding inside a group -->
        <label
            class="flex items-center gap-2 border-b border-border pb-4 text-sm"
        >
            <Checkbox
                :model-value="isOnSale(filters.on_sale)"
                @update:model-value="(v) => toggleSale(v === true)"
            />
            On sale only
        </label>

        <!-- CATEGORIES -->
        <FilterGroup title="Categories" :count="filters.category ? 1 : 0">
            <ul class="space-y-1 text-sm">
                <li>
                    <button
                        type="button"
                        :class="categoryClass(!filters.category)"
                        @click="setCategory(undefined)"
                    >
                        All products
                    </button>
                </li>

                <li v-for="parent in sidebar.categories" :key="parent.slug">
                    <!-- The name selects the whole category; the arrow only shows or hides its children -->
                    <div class="flex items-center justify-between">
                        <button
                            type="button"
                            class="flex-1 py-1 text-left"
                            :class="
                                categoryClass(filters.category === parent.slug)
                            "
                            @click="setCategory(parent.slug)"
                        >
                            {{ parent.name }}
                        </button>
                        <button
                            type="button"
                            class="rounded p-1 text-muted-foreground transition-colors hover:bg-accent hover:text-foreground"
                            :aria-expanded="isParentOpen(parent)"
                            :aria-label="`${isParentOpen(parent) ? 'Hide' : 'Show'} ${parent.name} sub-categories`"
                            @click="toggleParent(parent)"
                        >
                            <ChevronRight
                                class="size-4 transition-transform duration-200"
                                :class="isParentOpen(parent) ? 'rotate-90' : ''"
                            />
                        </button>
                    </div>

                    <ul
                        v-if="isParentOpen(parent)"
                        class="ml-1 mt-1 space-y-1 border-l border-border pl-3"
                    >
                        <li v-for="child in parent.children" :key="child.slug">
                            <button
                                type="button"
                                class="py-0.5"
                                :class="
                                    categoryClass(
                                        filters.category === child.slug,
                                    )
                                "
                                @click="setCategory(child.slug)"
                            >
                                {{ child.name }}
                            </button>
                        </li>
                    </ul>
                </li>
            </ul>
        </FilterGroup>

        <!-- ATTRIBUTE GROUPS: Fabric, Fit, Season, Occasion. One loop draws them all, so new attributes appear by themselves. -->
        <FilterGroup
            v-for="attribute in sidebar.attributes"
            :key="attribute.slug"
            :title="attribute.name"
            :count="attrCount(attribute.slug)"
        >
            <div class="space-y-2">
                <label
                    v-for="item in attributeViews[attribute.slug].visible"
                    :key="item.slug"
                    class="flex items-center gap-2 text-sm"
                >
                    <Checkbox
                        :model-value="
                            (filters.attr?.[attribute.slug] ?? []).includes(
                                item.slug,
                            )
                        "
                        @update:model-value="
                            toggleAttr(attribute.slug, item.slug)
                        "
                    />
                    {{ item.value }}
                </label>
            </div>

            <button
                v-if="
                    attributeViews[attribute.slug].hidden > 0 ||
                    attributeViews[attribute.slug].expanded
                "
                type="button"
                :class="moreButtonClass"
                @click="toggleExpanded(`attr:${attribute.slug}`)"
            >
                {{
                    attributeViews[attribute.slug].expanded
                        ? "Show less"
                        : `Show ${attributeViews[attribute.slug].hidden} more`
                }}
            </button>
        </FilterGroup>

        <!-- COLOR: round swatches. aria-pressed tells screen readers whether a swatch is selected. -->
        <FilterGroup title="Color" :count="(filters.color ?? []).length">
            <div class="flex flex-wrap gap-2">
                <button
                    v-for="color in colorView.visible"
                    :key="color.name"
                    type="button"
                    :title="color.name"
                    :aria-label="color.name"
                    :aria-pressed="(filters.color ?? []).includes(color.name)"
                    class="size-7 rounded-full border border-border transition-shadow"
                    :class="
                        (filters.color ?? []).includes(color.name)
                            ? 'ring-2 ring-primary ring-offset-2 ring-offset-background'
                            : 'hover:ring-2 hover:ring-border'
                    "
                    :style="{ backgroundColor: color.hex }"
                    @click="toggleList('color', color.name)"
                />
            </div>

            <button
                v-if="colorView.hidden > 0 || colorView.expanded"
                type="button"
                :class="moreButtonClass"
                @click="toggleExpanded('colors')"
            >
                {{
                    colorView.expanded
                        ? "Show less"
                        : `Show ${colorView.hidden} more`
                }}
            </button>
        </FilterGroup>

        <!-- SIZE: small outlined buttons, filled with the accent color when selected -->
        <FilterGroup title="Size" :count="(filters.size ?? []).length">
            <div class="flex flex-wrap gap-2">
                <button
                    v-for="size in sidebar.sizes"
                    :key="size"
                    type="button"
                    :aria-pressed="(filters.size ?? []).includes(size)"
                    class="min-w-10 rounded-md border px-2.5 py-1.5 text-sm transition-colors"
                    :class="
                        (filters.size ?? []).includes(size)
                            ? 'border-primary bg-primary text-primary-foreground'
                            : 'border-border hover:bg-accent'
                    "
                    @click="toggleList('size', size)"
                >
                    {{ size }}
                </button>
            </div>
        </FilterGroup>

        <!-- PRICE -->
        <FilterGroup title="Price" :count="priceActive">
            <div class="flex items-center gap-2">
                <Input
                    v-model="minInput"
                    type="number"
                    min="0"
                    inputmode="numeric"
                    :placeholder="`Min ${sidebar.price_range.min}`"
                />
                <span class="text-muted-foreground">&ndash;</span>
                <Input
                    v-model="maxInput"
                    type="number"
                    min="0"
                    inputmode="numeric"
                    :placeholder="`Max ${sidebar.price_range.max}`"
                />
            </div>
        </FilterGroup>
    </div>
</template>
