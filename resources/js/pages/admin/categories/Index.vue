<script setup lang="ts">
import { Head, router, useForm } from "@inertiajs/vue3";
import {
    ChevronDown,
    Eye,
    EyeOff,
    Pencil,
    Plus,
    Search,
    Trash2,
} from "@lucide/vue";
import { useDebounceFn } from "@vueuse/core";
import { computed, ref, watch } from "vue";
import { toast } from "vue-sonner";
import {
    destroy,
    store,
    toggle,
    update,
} from "@/actions/App/Http/Controllers/Admin/CategoryController";
import InputError from "@/components/InputError.vue";
import Pagination from "@/components/store/Pagination.vue";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from "@/components/ui/dialog";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from "@/components/ui/select";
import AdminLayout from "@/layouts/AdminLayout.vue";
import { index as categoriesIndex } from "@/routes/admin/categories";
import type {
    AdminCategoryFilters,
    AdminCategoryNode,
    AdminCategoryParent,
} from "@/types/admin";
import type { Paginated } from "@/types/store";

defineOptions({ layout: AdminLayout });

const props = defineProps<{
    categories: Paginated<AdminCategoryNode>; // one page of MAIN categories, each with ALL its `children`
    parents: AdminCategoryParent[]; // ALL main categories, for the "Parent category" select
    filters: AdminCategoryFilters;
    counts: { main: number; sub: number; hidden: number }; // over every category, not just this page
}>();

const NONE = "none"; // stands for "no parent" in the select, which can't hold null

// SEARCH
const search = ref(props.filters.search ?? "");

type Query = NonNullable<Parameters<typeof router.get>[1]>;

function applySearchNow() {
    const query: Record<string, string> = {};

    if (search.value.trim()) query.search = search.value.trim();

    // No "page" in the address: a new search always starts again from page 1.
    router.get(categoriesIndex().url, query as Query, {
        preserveState: true, // keep the typed text in the box
        preserveScroll: true,
        replace: true,
        only: ["categories", "filters", "counts"], // the select's `parents` list doesn't change
    });
}

// Wait 400ms after the last keystroke before asking the server.
const applySearch = useDebounceFn(applySearchNow, 400);
watch(search, applySearch);

// COLLAPSING a main category (hides its sub-categories, to keep a long page short)
const collapsed = ref<number[]>([]); // ids of the main categories that are folded
const searching = computed(() => Boolean(props.filters.search));

// While searching, everything stays open so the match is never hidden inside a folded card.
const isOpen = (id: number) => searching.value || !collapsed.value.includes(id);

function toggleOpen(id: number) {
    collapsed.value = collapsed.value.includes(id)
        ? collapsed.value.filter((other) => other !== id)
        : [...collapsed.value, id];
}

const allCollapsed = computed(
    () =>
        props.categories.data.length > 0 &&
        props.categories.data.every((parent) =>
            collapsed.value.includes(parent.id),
        ),
);

function toggleAll() {
    collapsed.value = allCollapsed.value
        ? []
        : props.categories.data.map((parent) => parent.id);
}

// ADD / EDIT (one dialog for both)
const formOpen = ref(false);
const editing = ref<AdminCategoryNode | null>(null); // null = we are adding a new one

const form = useForm({
    name: "",
    parent_id: null as number | null,
    is_active: true,
});

// A category that already has sub-categories must stay a main category, so its parent select is hidden.
const canHaveParent = computed(() => !editing.value?.children?.length);

// A category can't be its own parent.
const parentChoices = computed(() =>
    props.parents.filter((parent) => parent.id !== editing.value?.id),
);

function openCreate(parentId: number | null) {
    editing.value = null;
    form.reset(); // back to the starting values above
    form.clearErrors();
    form.parent_id = parentId; // "Sub-category" on a card pre-selects that parent
    formOpen.value = true;
}

function openEdit(category: AdminCategoryNode) {
    editing.value = category;
    form.clearErrors();
    form.name = category.name;
    form.parent_id = category.parent_id;
    form.is_active = category.is_active;
    formOpen.value = true;
}

function setParent(value: unknown) {
    form.parent_id = value === NONE ? null : Number(value);
}

function submit() {
    const options = {
        preserveScroll: true,
        onSuccess: () => (formOpen.value = false), // close only when the server accepted it
    };

    // PUT to change the one we are editing, POST to create a new one.
    if (editing.value) {
        form.put(update.url(editing.value.id), options);
    } else {
        form.post(store.url(), options);
    }
}

// SHOW / HIDE
function toggleActive(category: AdminCategoryNode) {
    router.patch(toggle.url(category.id), {}, { preserveScroll: true });
}

// DELETE (asks first; the server refuses a category that still has products or sub-categories)
const deleting = ref<AdminCategoryNode | null>(null);

const deleteOpen = computed({
    get: () => deleting.value !== null,
    set: (open: boolean) => {
        if (!open) deleting.value = null;
    },
});

function confirmDelete() {
    if (!deleting.value) return;

    router.delete(destroy.url(deleting.value.id), {
        preserveScroll: true,
        onFinish: () => (deleting.value = null),
        onError: (errors) =>
            toast.error(errors.category ?? "Could not delete this category."),
    });
}

// Why the delete button is off (shown as a tooltip), or null when deleting is allowed.
function deleteBlockedReason(category: AdminCategoryNode): string | null {
    if (category.children?.length) return "Delete its sub-categories first";
    if (category.products_count > 0) return "It still has products";

    return null;
}

// "1 product" / "2 products". For words that don't just add an "s", pass the plural as the third argument.
const plural = (count: number, word: string, many: string = word + "s") =>
    `${count} ${count === 1 ? word : many}`;
</script>

<template>
    <Head title="Categories" />

    <div class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">
                    Categories
                </h1>
                <p class="mt-1 max-w-xl text-sm text-muted-foreground">
                    Main categories group the store, and sub-categories sit
                    under them. A hidden category is switched off in the store.
                </p>
            </div>
            <Button @click="openCreate(null)">
                <Plus class="size-4" />
                Add category
            </Button>
        </div>

        <!-- THE NUMBERS (over all categories, whatever page or search you are on) -->
        <div class="grid grid-cols-3 gap-3 sm:max-w-lg">
            <div class="rounded-xl border border-border bg-card px-4 py-3">
                <p class="text-2xl font-semibold">{{ counts.main }}</p>
                <p class="text-xs text-muted-foreground">Main</p>
            </div>
            <div class="rounded-xl border border-border bg-card px-4 py-3">
                <p class="text-2xl font-semibold">{{ counts.sub }}</p>
                <p class="text-xs text-muted-foreground">Sub-categories</p>
            </div>
            <div class="rounded-xl border border-border bg-card px-4 py-3">
                <p class="text-2xl font-semibold">{{ counts.hidden }}</p>
                <p class="text-xs text-muted-foreground">Hidden</p>
            </div>
        </div>

        <!-- SEARCH + fold/unfold all -->
        <div class="flex flex-wrap items-center gap-3">
            <div class="relative w-full sm:w-80">
                <Search
                    class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground"
                />
                <Input
                    v-model="search"
                    placeholder="Search a category or sub-category"
                    class="pl-9"
                />
            </div>
            <Button
                v-if="categories.data.length > 0 && !searching"
                variant="outline"
                @click="toggleAll"
            >
                {{ allCollapsed ? "Expand all" : "Collapse all" }}
            </Button>
        </div>

        <!-- THE LIST: one card per MAIN category, holding all of its sub-categories -->
        <div class="space-y-4">
            <div
                v-for="parent in categories.data"
                :key="parent.id"
                class="overflow-hidden rounded-xl border border-border bg-card"
            >
                <!-- MAIN CATEGORY ROW -->
                <div
                    class="flex flex-wrap items-center justify-between gap-3 p-4"
                    :class="{ 'opacity-60': !parent.is_active }"
                >
                    <!-- The name side folds / unfolds the sub-categories -->
                    <button
                        type="button"
                        class="flex min-w-0 items-center gap-3 text-left"
                        :aria-expanded="isOpen(parent.id)"
                        @click="toggleOpen(parent.id)"
                    >
                        <ChevronDown
                            class="size-4 shrink-0 text-muted-foreground transition-transform"
                            :class="{ '-rotate-90': !isOpen(parent.id) }"
                        />
                        <span class="min-w-0">
                            <span class="block font-semibold">
                                {{ parent.name }}
                            </span>
                            <span class="block text-xs text-muted-foreground">
                                {{ parent.slug }} &middot;
                                {{
                                    plural(
                                        parent.children?.length ?? 0,
                                        "sub-category",
                                        "sub-categories",
                                    )
                                }}
                                &middot;
                                {{ plural(parent.products_count, "product") }}
                            </span>
                        </span>
                    </button>

                    <div class="flex items-center gap-1">
                        <Badge v-if="!parent.is_active" variant="secondary">
                            Hidden
                        </Badge>
                        <Button
                            variant="ghost"
                            size="sm"
                            @click="openCreate(parent.id)"
                        >
                            <Plus class="size-4" />
                            Sub-category
                        </Button>
                        <Button
                            variant="ghost"
                            size="icon"
                            class="size-8"
                            :aria-label="parent.is_active ? 'Hide' : 'Show'"
                            @click="toggleActive(parent)"
                        >
                            <component
                                :is="parent.is_active ? EyeOff : Eye"
                                class="size-4"
                            />
                        </Button>
                        <Button
                            variant="ghost"
                            size="icon"
                            class="size-8"
                            aria-label="Edit"
                            @click="openEdit(parent)"
                        >
                            <Pencil class="size-4" />
                        </Button>
                        <Button
                            variant="ghost"
                            size="icon"
                            class="size-8 text-muted-foreground hover:text-destructive"
                            aria-label="Delete"
                            :disabled="deleteBlockedReason(parent) !== null"
                            :title="deleteBlockedReason(parent) ?? 'Delete'"
                            @click="deleting = parent"
                        >
                            <Trash2 class="size-4" />
                        </Button>
                    </div>
                </div>

                <!-- ITS SUB-CATEGORIES (all of them, however many) -->
                <template v-if="isOpen(parent.id)">
                    <ul
                        v-if="parent.children?.length"
                        class="divide-y divide-border border-t border-border bg-muted/30"
                    >
                        <li
                            v-for="child in parent.children"
                            :key="child.id"
                            class="flex flex-wrap items-center justify-between gap-3 py-3 pl-12 pr-4"
                            :class="{ 'opacity-60': !child.is_active }"
                        >
                            <div class="min-w-0">
                                <p class="text-sm">{{ child.name }}</p>
                                <p class="text-xs text-muted-foreground">
                                    {{ child.slug }} &middot;
                                    {{
                                        plural(child.products_count, "product")
                                    }}
                                </p>
                            </div>

                            <div class="flex items-center gap-1">
                                <Badge
                                    v-if="!child.is_active"
                                    variant="secondary"
                                >
                                    Hidden
                                </Badge>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    class="size-8"
                                    :aria-label="
                                        child.is_active ? 'Hide' : 'Show'
                                    "
                                    @click="toggleActive(child)"
                                >
                                    <component
                                        :is="child.is_active ? EyeOff : Eye"
                                        class="size-4"
                                    />
                                </Button>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    class="size-8"
                                    aria-label="Edit"
                                    @click="openEdit(child)"
                                >
                                    <Pencil class="size-4" />
                                </Button>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    class="size-8 text-muted-foreground hover:text-destructive"
                                    aria-label="Delete"
                                    :disabled="
                                        deleteBlockedReason(child) !== null
                                    "
                                    :title="
                                        deleteBlockedReason(child) ?? 'Delete'
                                    "
                                    @click="deleting = child"
                                >
                                    <Trash2 class="size-4" />
                                </Button>
                            </div>
                        </li>
                    </ul>
                    <p
                        v-else
                        class="border-t border-border bg-muted/30 py-3 pl-12 pr-4 text-sm text-muted-foreground"
                    >
                        No sub-categories yet.
                    </p>
                </template>
            </div>

            <p
                v-if="categories.data.length === 0"
                class="rounded-xl border border-dashed border-border px-4 py-16 text-center text-sm text-muted-foreground"
            >
                {{
                    searching
                        ? "No categories match your search."
                        : "No categories yet. Add the first one."
                }}
            </p>
        </div>

        <Pagination v-if="categories.last_page > 1" :paginator="categories" />
    </div>

    <!-- ADD / EDIT DIALOG -->
    <Dialog v-model:open="formOpen">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>
                    {{ editing ? "Edit category" : "Add category" }}
                </DialogTitle>
                <DialogDescription>
                    <template v-if="editing">
                        The web address ({{ editing.slug }}) stays the same when
                        you rename it.
                    </template>
                    <template v-else>
                        The web address is made from the name.
                    </template>
                </DialogDescription>
            </DialogHeader>

            <form class="space-y-4" @submit.prevent="submit">
                <div class="space-y-2">
                    <Label for="category-name">Name</Label>
                    <Input id="category-name" v-model="form.name" />
                    <InputError :message="form.errors.name" />
                </div>

                <div v-if="canHaveParent" class="space-y-2">
                    <Label>Parent category</Label>
                    <Select
                        :model-value="
                            form.parent_id === null
                                ? NONE
                                : String(form.parent_id)
                        "
                        @update:model-value="setParent"
                    >
                        <SelectTrigger class="w-full">
                            <SelectValue placeholder="None (main category)" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem :value="NONE">
                                None (main category)
                            </SelectItem>
                            <SelectItem
                                v-for="parent in parentChoices"
                                :key="parent.id"
                                :value="String(parent.id)"
                            >
                                {{ parent.name }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="form.errors.parent_id" />
                </div>

                <label class="flex items-center gap-2 text-sm">
                    <input
                        v-model="form.is_active"
                        type="checkbox"
                        class="size-4 accent-primary"
                    />
                    Visible in the store
                </label>

                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="formOpen = false"
                    >
                        Cancel
                    </Button>
                    <Button type="submit" :disabled="form.processing">
                        {{ editing ? "Save changes" : "Add category" }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>

    <!-- DELETE CONFIRMATION -->
    <Dialog v-model:open="deleteOpen">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Delete {{ deleting?.name }}?</DialogTitle>
                <DialogDescription>
                    This can't be undone. To keep it but take it off the store,
                    use Hide instead.
                </DialogDescription>
            </DialogHeader>
            <DialogFooter>
                <Button variant="outline" @click="deleting = null">
                    Keep it
                </Button>
                <Button variant="destructive" @click="confirmDelete">
                    Yes, delete
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
