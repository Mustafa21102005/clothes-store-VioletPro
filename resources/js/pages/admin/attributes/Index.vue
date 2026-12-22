<script setup lang="ts">
import { Head, Link, router, useForm } from "@inertiajs/vue3";
import { Eye, EyeOff, Pencil, Plus, Trash2 } from "@lucide/vue";
import { computed, reactive, ref } from "vue";
import { toast } from "vue-sonner";
import {
    destroy,
    store,
    toggle,
    update,
} from "@/actions/App/Http/Controllers/Admin/AttributeValueController";
import InputError from "@/components/InputError.vue";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from "@/components/ui/dialog";
import { Input } from "@/components/ui/input";
import AdminLayout from "@/layouts/AdminLayout.vue";
import { index as seasonsIndex } from "@/routes/admin/seasons";
import type { AdminManagedGroup, AdminManagedValue } from "@/types/admin";

defineOptions({ layout: AdminLayout });

defineProps<{ groups: AdminManagedGroup[] }>();

// How many values of a group are hidden (shown next to the group's name).
const hiddenCount = (group: AdminManagedGroup) =>
    group.values.filter((value) => !value.is_active).length;

// ADD A VALUE (one text box per group)
// These two objects are keyed by the group's id, so each group keeps its own text and its own error.
const newValue = reactive<Record<number, string>>({});
const addError = reactive<Record<number, string>>({});
const adding = ref<number | null>(null); // the group being saved right now

function addValue(group: AdminManagedGroup) {
    const text = (newValue[group.id] ?? "").trim();

    if (!text) return;

    router.post(
        store.url(group.id),
        { value: text },
        {
            preserveScroll: true,
            onStart: () => (adding.value = group.id),
            onFinish: () => (adding.value = null),
            onSuccess: () => {
                newValue[group.id] = ""; // clear the box
                addError[group.id] = "";
            },
            onError: (errors) =>
                (addError[group.id] =
                    errors.value ?? "Could not add this value."),
        },
    );
}

// RENAME (a small dialog)
const editing = ref<AdminManagedValue | null>(null);
const editForm = useForm({ value: "" });

const editOpen = computed({
    get: () => editing.value !== null,
    set: (open: boolean) => {
        if (!open) editing.value = null;
    },
});

function openEdit(value: AdminManagedValue) {
    editing.value = value;
    editForm.clearErrors();
    editForm.value = value.value;
}

function saveEdit() {
    if (!editing.value) return;

    editForm.put(update.url(editing.value.id), {
        preserveScroll: true,
        onSuccess: () => (editing.value = null),
    });
}

// SHOW / HIDE
function toggleActive(value: AdminManagedValue) {
    router.patch(toggle.url(value.id), {}, { preserveScroll: true });
}

// DELETE (asks first; the server refuses a value that products still use)
const deleting = ref<AdminManagedValue | null>(null);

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
            toast.error(errors.value ?? "Could not delete this value."),
    });
}
</script>

<template>
    <Head title="Attributes" />

    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Attributes</h1>
            <p class="mt-1 max-w-2xl text-sm text-muted-foreground">
                The choices you tag products with, and customers filter by. A
                hidden value stays on the products that already have it, but
                can't be picked for new ones. Seasons are managed on the
                <Link
                    :href="seasonsIndex()"
                    class="underline underline-offset-4 hover:text-foreground"
                >
                    Seasons page
                </Link>
                .
            </p>
        </div>

        <!-- CSS columns instead of a grid: every card is exactly as tall as its own content, and the next card
             slides up under a short one, so there are no big empty gaps and no row has one shared height.
             break-inside-avoid stops a card from being cut in two between the columns. -->
        <div class="columns-1 gap-6 lg:columns-2">
            <Card
                v-for="group in groups"
                :key="group.id"
                class="mb-6 break-inside-avoid"
            >
                <CardHeader>
                    <CardTitle class="flex flex-wrap items-center gap-2">
                        {{ group.name }}
                        <Badge variant="secondary">
                            {{ group.values.length }}
                            {{ group.values.length === 1 ? "value" : "values" }}
                        </Badge>
                        <span
                            v-if="hiddenCount(group) > 0"
                            class="text-xs font-normal text-muted-foreground"
                        >
                            {{ hiddenCount(group) }} hidden
                        </span>
                    </CardTitle>
                </CardHeader>
                <CardContent class="space-y-4">
                    <ul
                        v-if="group.values.length"
                        class="divide-y divide-border rounded-lg border border-border"
                    >
                        <li
                            v-for="value in group.values"
                            :key="value.id"
                            class="flex items-center justify-between gap-3 px-3 py-2"
                            :class="{ 'opacity-60': !value.is_active }"
                        >
                            <div class="min-w-0">
                                <span class="text-sm font-medium">
                                    {{ value.value }}
                                </span>
                                <span
                                    class="ml-2 text-xs text-muted-foreground"
                                >
                                    {{ value.products_count }}
                                    {{
                                        value.products_count === 1
                                            ? "product"
                                            : "products"
                                    }}
                                </span>
                            </div>

                            <div class="flex items-center gap-1">
                                <Badge
                                    v-if="!value.is_active"
                                    variant="secondary"
                                >
                                    Hidden
                                </Badge>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    class="size-8"
                                    :aria-label="
                                        value.is_active ? 'Hide' : 'Show'
                                    "
                                    @click="toggleActive(value)"
                                >
                                    <component
                                        :is="value.is_active ? EyeOff : Eye"
                                        class="size-4"
                                    />
                                </Button>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    class="size-8"
                                    aria-label="Rename"
                                    @click="openEdit(value)"
                                >
                                    <Pencil class="size-4" />
                                </Button>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    class="size-8 text-muted-foreground hover:text-destructive"
                                    aria-label="Delete"
                                    :disabled="value.products_count > 0"
                                    :title="
                                        value.products_count > 0
                                            ? 'Products still use it'
                                            : 'Delete'
                                    "
                                    @click="deleting = value"
                                >
                                    <Trash2 class="size-4" />
                                </Button>
                            </div>
                        </li>
                    </ul>
                    <p v-else class="text-sm text-muted-foreground">
                        No values yet.
                    </p>

                    <!-- ADD A VALUE. Enter in the box adds it too. -->
                    <div>
                        <div class="flex gap-2">
                            <Input
                                v-model="newValue[group.id]"
                                :placeholder="`New ${group.name.toLowerCase()} value`"
                                maxlength="50"
                                @keydown.enter.prevent="addValue(group)"
                            />
                            <Button
                                type="button"
                                :disabled="adding === group.id"
                                @click="addValue(group)"
                            >
                                <Plus class="size-4" />
                                Add
                            </Button>
                        </div>
                        <InputError
                            class="mt-1"
                            :message="addError[group.id]"
                        />
                    </div>
                </CardContent>
            </Card>
        </div>
    </div>

    <!-- RENAME DIALOG -->
    <Dialog v-model:open="editOpen">
        <DialogContent class="sm:max-w-sm">
            <DialogHeader>
                <DialogTitle>Rename value</DialogTitle>
                <DialogDescription>
                    Products keep it, and filter links keep working.
                </DialogDescription>
            </DialogHeader>

            <form class="space-y-4" @submit.prevent="saveEdit">
                <div>
                    <Input v-model="editForm.value" maxlength="50" />
                    <InputError class="mt-1" :message="editForm.errors.value" />
                </div>
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="editing = null"
                    >
                        Cancel
                    </Button>
                    <Button type="submit" :disabled="editForm.processing">
                        Save
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>

    <!-- DELETE CONFIRMATION -->
    <Dialog v-model:open="deleteOpen">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Delete {{ deleting?.value }}?</DialogTitle>
                <DialogDescription>
                    This can't be undone. To keep it but stop offering it, use
                    Hide instead.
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
