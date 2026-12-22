<script setup lang="ts">
import { Head, router } from "@inertiajs/vue3";
import { MapPin, Pencil, Phone, Plus, Trash2 } from "@lucide/vue";
import { computed, ref } from "vue";
import { toast } from "vue-sonner";
import {
    destroy,
    makeDefault,
} from "@/actions/App/Http/Controllers/AddressController";
import AddressFormDialog from "@/components/store/AddressFormDialog.vue";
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
import StoreLayout from "@/layouts/StoreLayout.vue";
import type { Address, AddressCategory } from "@/types/store";

defineOptions({ layout: StoreLayout });

const props = defineProps<{
    addresses: Address[];
    categories: AddressCategory[];
    max_addresses: number;
}>();

const formOpen = ref(false);
const editing = ref<Address | null>(null); // the address being edited (null = adding a new one)
const deleting = ref<Address | null>(null); // the address waiting for delete confirmation
const deleteOpen = computed({
    get: () => deleting.value !== null, // the confirmation dialog is open while an address is waiting
    set: (value: boolean) => {
        if (!value) deleting.value = null;
    }, // closing the dialog clears it
});

const canAdd = computed(() => props.addresses.length < props.max_addresses);

function openNew() {
    editing.value = null;
    formOpen.value = true;
}

function openEdit(address: Address) {
    editing.value = address;
    formOpen.value = true;
}

function setDefault(address: Address) {
    router.patch(
        makeDefault.url(address.id),
        {},
        {
            preserveScroll: true,
            onSuccess: () => toast.success("Default address updated"),
        },
    );
}

function confirmDelete() {
    if (!deleting.value) return;

    router.delete(destroy.url(deleting.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            deleting.value = null;
            toast("Address deleted");
        },
    });
}
</script>

<template>
    <Head title="My addresses" />

    <div class="mx-auto max-w-4xl px-4 py-8 sm:px-6 lg:px-8">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">
                    My addresses
                </h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Saved delivery addresses for faster checkout.
                </p>
            </div>
            <Button :disabled="!canAdd" @click="openNew">
                <Plus class="size-4" />
                Add address
            </Button>
        </div>

        <!-- EMPTY STATE -->
        <div
            v-if="addresses.length === 0"
            class="mt-10 rounded-xl border border-dashed border-border py-16 text-center"
        >
            <MapPin class="mx-auto size-10 text-muted-foreground" />
            <p class="mt-4 text-lg font-medium">No saved addresses yet</p>
            <p class="mt-1 text-sm text-muted-foreground">
                Add your home or work address to check out faster.
            </p>
            <Button class="mt-6" @click="openNew">
                Add your first address
            </Button>
        </div>

        <ul v-else class="mt-8 grid gap-4 sm:grid-cols-2">
            <li
                v-for="address in addresses"
                :key="address.id"
                class="flex flex-col rounded-xl border bg-card p-5"
                :class="address.is_default ? 'border-primary' : 'border-border'"
            >
                <div class="flex items-center gap-2">
                    <Badge variant="secondary">{{
                        address.category.name
                    }}</Badge>
                    <Badge v-if="address.is_default">Default</Badge>
                </div>

                <p class="mt-4 font-medium">{{ address.recipient_name }}</p>
                <p class="mt-1 text-sm text-muted-foreground">
                    {{ address.line }}<br />
                    {{
                        [address.district, address.city, address.postal_code]
                            .filter(Boolean)
                            .join(", ")
                    }}
                </p>
                <p
                    class="mt-2 flex items-center gap-1.5 text-sm text-muted-foreground"
                >
                    <Phone class="size-3.5" />
                    {{ address.phone }}
                </p>

                <div class="mt-auto flex flex-wrap items-center gap-1 pt-4">
                    <Button
                        variant="ghost"
                        size="sm"
                        @click="openEdit(address)"
                    >
                        <Pencil class="size-4" />
                        Edit
                    </Button>
                    <Button
                        variant="ghost"
                        size="sm"
                        class="text-muted-foreground hover:text-destructive"
                        @click="deleting = address"
                    >
                        <Trash2 class="size-4" />
                        Delete
                    </Button>
                    <Button
                        v-if="!address.is_default"
                        variant="link"
                        size="sm"
                        class="ml-auto"
                        @click="setDefault(address)"
                    >
                        Make default
                    </Button>
                </div>
            </li>
        </ul>

        <p v-if="!canAdd" class="mt-4 text-sm text-muted-foreground">
            You've reached the limit of {{ max_addresses }} addresses.
        </p>
    </div>

    <!-- The add/edit dialog. "address" is the one being edited, or null for a new one. -->
    <AddressFormDialog
        v-model:open="formOpen"
        :categories="categories"
        :address="editing"
    />

    <!-- Delete confirmation -->
    <Dialog v-model:open="deleteOpen">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Delete this address?</DialogTitle>
                <DialogDescription>
                    {{ deleting?.category.name }}: {{ deleting?.line }},
                    {{ deleting?.city }}. This can't be undone.
                </DialogDescription>
            </DialogHeader>
            <DialogFooter>
                <Button variant="outline" @click="deleting = null">
                    Cancel
                </Button>
                <Button variant="destructive" @click="confirmDelete">
                    Delete
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
