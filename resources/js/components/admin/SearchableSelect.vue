<script setup lang="ts">
import { Check, ChevronDown, Search } from "@lucide/vue";
import { onClickOutside } from "@vueuse/core";
import { computed, nextTick, ref, useId, watch } from "vue";

interface Option {
    value: string | number;
    label: string;
}

const props = withDefaults(
    defineProps<{
        options: Option[];
        placeholder?: string;
        searchPlaceholder?: string;
        emptyText?: string;
        id?: string; // lets a <Label for="..."> point at the button
        invalid?: boolean; // draws the red error border
    }>(),
    {
        placeholder: "Select...",
        searchPlaceholder: "Search...",
        emptyText: "Nothing found.",
    },
);

// v-model: the chosen option's value (or null when nothing is chosen yet).
const model = defineModel<string | number | null>({ default: null });

const root = ref<HTMLElement | null>(null); // the whole component, to detect clicks outside of it
const trigger = ref<HTMLButtonElement | null>(null); // the button that shows the chosen value
const searchBox = ref<HTMLInputElement | null>(null);
const itemEls = ref<HTMLElement[]>([]); // every option's element, to scroll the highlighted one into view

const open = ref(false); // is the panel showing?
const query = ref(""); // what the admin typed in the search box
const active = ref(0); // the highlighted option (moved with the arrow keys or the mouse)

const listId = `list-${useId()}`; // a unique id that links the button to its list, for screen readers

const selected = computed(
    () => props.options.find((option) => option.value === model.value) ?? null,
);

// The options that match the search. Typing "jean" keeps every label that contains "jean", ignoring upper/lower case.
const filtered = computed(() => {
    const text = query.value.trim().toLowerCase();

    return text
        ? props.options.filter((option) =>
              option.label.toLowerCase().includes(text),
          )
        : props.options;
});

// Typing changes the list, so start the highlight at the top again.
watch(query, () => (active.value = 0));

async function openList() {
    open.value = true;
    query.value = "";

    // Start the highlight on the chosen option, or on the first one if nothing is chosen.
    active.value = Math.max(
        0,
        props.options.findIndex((option) => option.value === model.value),
    );

    await nextTick(); // wait until the panel exists in the page
    searchBox.value?.focus(); // so you can type right away
    scrollToActive();
}

function close(returnFocus = false) {
    open.value = false;

    if (returnFocus) trigger.value?.focus(); // after choosing or pressing Escape, the keyboard goes back to the button
}

function choose(option: Option) {
    model.value = option.value;
    close(true);
}

function scrollToActive() {
    // block: "nearest" scrolls only as much as needed to bring the item into view.
    itemEls.value[active.value]?.scrollIntoView({ block: "nearest" });
}

function move(step: number) {
    if (filtered.value.length === 0) return;

    // The "+ length ... % length" part wraps around: going down from the last option lands on the first.
    active.value =
        (active.value + step + filtered.value.length) % filtered.value.length;
    nextTick(scrollToActive);
}

// The keyboard, while the search box has focus.
function onKey(event: KeyboardEvent) {
    switch (event.key) {
        case "ArrowDown":
            event.preventDefault();
            move(1);
            break;
        case "ArrowUp":
            event.preventDefault();
            move(-1);
            break;
        case "Enter": {
            // preventDefault matters here: Enter inside a form would otherwise submit the whole product form.
            event.preventDefault();
            const option = filtered.value[active.value];

            if (option) choose(option);
            break;
        }
        case "Escape":
            event.preventDefault();
            close(true);
            break;
        case "Tab":
            close();
            break;
    }
}

// Remembers each option's element by its position, using a "function ref" (Vue calls it for every element).
function setItem(element: unknown, index: number) {
    if (element) itemEls.value[index] = element as HTMLElement;
}

// Clicking anywhere outside the component closes the panel.
onClickOutside(root, () => close());
</script>

<template>
    <!-- "relative" lets the panel be positioned right under the button. A class passed from the parent lands here. -->
    <div ref="root" class="relative">
        <button
            :id="id"
            ref="trigger"
            type="button"
            role="combobox"
            :aria-expanded="open"
            aria-haspopup="listbox"
            :aria-controls="listId"
            :aria-invalid="invalid"
            class="flex h-9 w-full items-center justify-between gap-2 rounded-md border border-input bg-transparent px-3 py-2 text-sm whitespace-nowrap shadow-xs outline-none transition-[color,box-shadow] focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 aria-invalid:border-destructive"
            @click="open ? close() : openList()"
            @keydown.down.prevent="openList"
        >
            <span
                class="truncate"
                :class="selected ? '' : 'text-muted-foreground'"
            >
                {{ selected ? selected.label : placeholder }}
            </span>
            <ChevronDown class="size-4 shrink-0 opacity-50" />
        </button>

        <div
            v-if="open"
            class="absolute left-0 z-50 mt-1 w-full min-w-48 overflow-hidden rounded-md border border-border bg-popover text-popover-foreground shadow-md"
        >
            <!-- THE SEARCH BOX -->
            <div class="flex items-center gap-2 border-b border-border px-3">
                <Search class="size-4 shrink-0 text-muted-foreground" />
                <input
                    ref="searchBox"
                    v-model="query"
                    type="text"
                    autocomplete="off"
                    :placeholder="searchPlaceholder"
                    aria-label="Search"
                    class="h-9 w-full bg-transparent text-sm outline-none placeholder:text-muted-foreground"
                    @keydown="onKey"
                />
            </div>

            <!-- THE OPTIONS. max-h-60 + overflow-y-auto makes a long list scroll inside the panel. -->
            <ul
                :id="listId"
                role="listbox"
                class="max-h-60 overflow-y-auto p-1"
            >
                <li
                    v-for="(option, index) in filtered"
                    :key="option.value"
                    :ref="(element) => setItem(element, index)"
                    role="option"
                    :aria-selected="option.value === model"
                    class="flex cursor-pointer items-center justify-between rounded-sm px-2 py-1.5 text-sm"
                    :class="
                        index === active
                            ? 'bg-accent text-accent-foreground'
                            : ''
                    "
                    @mouseenter="active = index"
                    @click="choose(option)"
                >
                    {{ option.label }}
                    <Check v-if="option.value === model" class="size-4" />
                </li>

                <li
                    v-if="filtered.length === 0"
                    class="px-2 py-6 text-center text-sm text-muted-foreground"
                >
                    {{ emptyText }}
                </li>
            </ul>
        </div>
    </div>
</template>
