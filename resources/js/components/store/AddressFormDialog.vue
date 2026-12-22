<script setup lang="ts">
import { useForm, usePage } from "@inertiajs/vue3";
import { LoaderCircle, MapPin, Plus } from "@lucide/vue";
import { computed, ref, watch } from "vue";
import { toast } from "vue-sonner";
import {
    store,
    update,
} from "@/actions/App/Http/Controllers/AddressController";
import InputError from "@/components/InputError.vue";
import { Button } from "@/components/ui/button";
import { Checkbox } from "@/components/ui/checkbox";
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
import type { Address, AddressCategory } from "@/types/store";

const props = defineProps<{
    categories: AddressCategory[];
    address: Address | null; // an address to edit, or null to create a new one
}>();

// defineModel makes "v-model:open" work: the parent controls whether the dialog is open, and we can close it too.
const open = defineModel<boolean>("open", { required: true });

const editing = computed(() => props.address !== null);

// The package is addressed to the customer's account name, so the form doesn't ask for a name.
const page = usePage();
const accountName = computed(
    () => (page.props.auth as { user: { name: string } }).user.name,
);

// The number saved on the customer's account (null until they save one with an address).
const accountPhone = computed(
    () =>
        (page.props.auth as { user: { phone?: string | null } }).user.phone ??
        null,
);

// Same idea as the server: "+966 50 123 4567" and "0501234567" are one number (05XXXXXXXX).
function normalizePhone(value: string): string {
    const clean = value.replace(/[\s-]+/g, "");
    const match = clean.match(/^(?:\+?966|0)?(5\d{8})$/);

    return match ? `0${match[1]}` : clean;
}

// With a number on the account the customer CHOOSES: use it, or type a different one for this address.
const phoneMode = ref<"account" | "custom">("custom");
const creating = ref(false); // true while the visitor is typing a NEW category name

// A customer can have only ONE address per category. A category is "taken" when they already have an
// address in it, EXCEPT the category of the address being edited (it is that address's own).
const isTaken = (category: AddressCategory) =>
    Boolean(category.taken) && category.id !== props.address?.category.id;

const hasTaken = computed(() => props.categories.some(isTaken));

// useForm holds the fields, the loading state (processing) and the server's validation errors.
const form = useForm({
    address_category_id: null as number | null,
    new_category: "",
    phone: "",
    city: "",
    district: "",
    line: "",
    postal_code: "",
    is_default: false,
    save_phone: true, // only matters when the account has no number yet
});

// Every time the dialog opens, fill the form: with the address being edited, or with a clean state.
watch(open, (isOpen) => {
    if (!isOpen) return;

    const a = props.address;

    form.clearErrors();

    // Editing: its own category. Adding: the first category that is still free.
    form.address_category_id =
        a?.category.id ??
        props.categories.find((category) => !isTaken(category))?.id ??
        null;

    // Adding, and every category is already in use: go straight to creating a new one.
    creating.value = a === null && form.address_category_id === null;

    form.new_category = "";
    // Adding: offer the account number (if there is one). Editing: keep "my number" only if this address uses it.
    if (
        accountPhone.value &&
        (a === null || normalizePhone(a.phone) === accountPhone.value)
    ) {
        phoneMode.value = "account";
        form.phone = accountPhone.value;
    } else {
        phoneMode.value = "custom";
        form.phone = a?.phone ?? "";
    }

    form.save_phone = true;
    form.city = a?.city ?? "";
    form.district = a?.district ?? "";
    form.line = a?.line ?? "";
    form.postal_code = a?.postal_code ?? "";
    form.is_default = a?.is_default ?? false;
});

// Switching between "my number" and "a different one" fills or clears the input.
watch(phoneMode, (mode) => {
    if (mode === "account") {
        form.phone = accountPhone.value ?? "";
    } else if (form.phone === accountPhone.value) {
        form.phone = ""; // don't leave the account number in the box for them to edit by mistake
    }
});

function pickCategory(category: AddressCategory) {
    if (isTaken(category)) return; // (the chip is disabled too)

    creating.value = false;
    form.address_category_id = category.id;
    form.new_category = "";
}

function startNewCategory() {
    creating.value = true;
    form.address_category_id = null;
}

// NEW: USE MY LOCATION ---------------------------------------------------------------------------------------

// true while we wait for the browser's permission prompt and the address lookup (disables the button, shows a spinner)
const locating = ref(false);

// The browser's geolocation uses callbacks. This wraps it in a Promise, so we can write "await getPosition()".
function getPosition(): Promise<GeolocationPosition> {
    return new Promise((resolve, reject) => {
        navigator.geolocation.getCurrentPosition(resolve, reject, {
            enableHighAccuracy: true, // ask for the GPS or the best available source
            timeout: 10000, // give up after 10 seconds
            maximumAge: 60000, // a position found in the last minute is fine
        });
    });
}

// Turns the coordinates into an address using OpenStreetMap's Nominatim. The answer's "address" object has
// different keys depending on the place (city or town or village...), so we try the likely ones in order.
async function lookupAddress(latitude: number, longitude: number) {
    const params = new URLSearchParams({
        format: "jsonv2",
        lat: String(latitude),
        lon: String(longitude),
        addressdetails: "1", // include the broken-down address
        zoom: "18", // 18 = down to the building level
        "accept-language": "en", // names in English, like the rest of the store
    });

    const response = await fetch(
        `https://nominatim.openstreetmap.org/reverse?${params}`,
    );

    if (!response.ok) throw new Error("Address lookup failed");

    const data = await response.json();
    const a = (data.address ?? {}) as Record<string, string | undefined>;

    return {
        city:
            a.city ??
            a.town ??
            a.village ??
            a.municipality ??
            a.county ??
            a.state ??
            "",
        district:
            a.suburb ?? a.neighbourhood ?? a.quarter ?? a.city_district ?? "",
        line: [a.road, a.house_number].filter(Boolean).join(" "),
        // The postal code field accepts 5 digits, so keep only the first 5 digits ("12211-3456" becomes "12211").
        postal_code: a.postcode?.match(/\d{5}/)?.[0] ?? "",
    };
}

async function useMyLocation() {
    // Browsers only allow location on HTTPS (or localhost). On plain http://clothes-store.test it is blocked.
    if (!window.isSecureContext) {
        toast.error(
            "Location needs a secure (HTTPS) page. Please type your address instead.",
        );

        return;
    }

    if (!("geolocation" in navigator)) {
        toast.error(
            "Your browser can't share its location. Please type your address.",
        );

        return;
    }

    locating.value = true;

    try {
        // The browser shows its own "Allow location?" prompt here and waits for the answer.
        const { coords } = await getPosition();
        const found = await lookupAddress(coords.latitude, coords.longitude);

        // Fill ONLY what we found, so we never erase something the customer already typed.
        if (found.city) form.city = found.city;
        if (found.district) form.district = found.district;
        if (found.line) form.line = found.line;
        if (found.postal_code) form.postal_code = found.postal_code;

        // The old server errors on these fields no longer apply to the new values.
        form.clearErrors("city", "district", "line", "postal_code");

        if (form.line) {
            toast.success("Location filled in. Please check the details.");
        } else {
            // Common for new areas: the map knows the neighbourhood but not the street.
            toast.info(
                "We found your area. Please add your street and building.",
            );
        }
    } catch (error) {
        if (error instanceof GeolocationPositionError) {
            // error.code: 1 = the customer said no, 2 = no position available, 3 = it took too long
            toast.error(
                error.code === 1
                    ? "Location permission was denied. Allow it in your browser's address bar, or type your address."
                    : "We couldn't get your location. Please type your address.",
            );
        } else {
            toast.error(
                "We couldn't look up your address. Please type it instead.",
            );
        }
    } finally {
        locating.value = false; // runs after success AND after errors, so the button never stays stuck
    }
}

// ------------------------------------------------------------------------------------------------------------

function submit() {
    // "Save to my account" only applies when there is no account number yet.
    if (accountPhone.value) {
        form.save_phone = false;

        if (phoneMode.value === "account") form.phone = accountPhone.value;
    }

    const options = {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
            toast.success(editing.value ? "Address updated" : "Address saved");
        },
    };

    if (props.address) {
        form.put(update.url(props.address.id), options);
    } else {
        form.post(store.url(), options);
    }
}

// The classes of a category chip, selected or not.
const chipClass = (selected: boolean) =>
    selected
        ? "border-primary bg-primary text-primary-foreground"
        : "border-border hover:bg-accent";
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>
                    {{ editing ? "Edit address" : "New address" }}
                </DialogTitle>
                <DialogDescription>
                    Where should we deliver your orders? They will be addressed
                    to {{ accountName }}.
                </DialogDescription>
            </DialogHeader>

            <form class="space-y-5" @submit.prevent="submit">
                <!-- CATEGORY -->
                <div class="space-y-2">
                    <Label>Save this address as</Label>
                    <div class="flex flex-wrap gap-2">
                        <!-- A category that already has an address is disabled and marked "in use" -->
                        <button
                            v-for="category in categories"
                            :key="category.id"
                            type="button"
                            :disabled="isTaken(category)"
                            :title="
                                isTaken(category)
                                    ? 'You already have an address in this category'
                                    : undefined
                            "
                            :aria-pressed="
                                !creating &&
                                form.address_category_id === category.id
                            "
                            class="cursor-pointer rounded-full border px-3 py-1 text-sm transition-colors disabled:cursor-not-allowed disabled:opacity-50 disabled:hover:bg-transparent"
                            :class="
                                chipClass(
                                    !creating &&
                                        form.address_category_id ===
                                            category.id,
                                )
                            "
                            @click="pickCategory(category)"
                        >
                            {{ category.name }}
                            <span v-if="isTaken(category)" class="text-xs">
                                &middot; in use
                            </span>
                        </button>

                        <button
                            type="button"
                            :aria-pressed="creating"
                            class="inline-flex cursor-pointer items-center gap-1 rounded-full border border-dashed px-3 py-1 text-sm transition-colors"
                            :class="chipClass(creating)"
                            @click="startNewCategory"
                        >
                            <Plus class="size-3.5" />
                            New
                        </button>
                    </div>

                    <p v-if="hasTaken" class="text-xs text-muted-foreground">
                        Categories marked "in use" already have an address. Edit
                        that address, or create a new category.
                    </p>

                    <Input
                        v-if="creating"
                        v-model="form.new_category"
                        maxlength="40"
                        placeholder="e.g. Parents' house"
                    />
                    <InputError
                        :message="
                            form.errors.address_category_id ??
                            form.errors.new_category
                        "
                    />
                </div>

                <!-- NEW: USE MY LOCATION. type="button" is essential: a button inside a <form> would otherwise SUBMIT it. -->
                <div class="space-y-2">
                    <Button
                        type="button"
                        variant="outline"
                        class="w-full cursor-pointer"
                        :disabled="locating"
                        @click="useMyLocation"
                    >
                        <LoaderCircle
                            v-if="locating"
                            class="size-4 animate-spin"
                        />
                        <MapPin v-else class="size-4" />
                        {{
                            locating
                                ? "Finding your location..."
                                : "Use my current location"
                        }}
                    </Button>
                    <p class="text-xs text-muted-foreground">
                        We will fill in the fields below. You can still edit
                        them before saving.
                    </p>
                </div>

                <!-- DETAILS: one column on phones, two from "sm" up -->
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-2">
                        <Label for="city">City</Label>
                        <Input
                            id="city"
                            v-model="form.city"
                            autocomplete="address-level2"
                            placeholder="Riyadh"
                        />
                        <InputError :message="form.errors.city" />
                    </div>

                    <div class="space-y-2">
                        <Label for="district">
                            District
                            <span class="text-muted-foreground">
                                (optional)
                            </span>
                        </Label>
                        <Input id="district" v-model="form.district" />
                        <InputError :message="form.errors.district" />
                    </div>

                    <!-- The error here also carries "this address is already saved as Home" -->
                    <div class="space-y-2 sm:col-span-2">
                        <Label for="line">Street and building</Label>
                        <Input
                            id="line"
                            v-model="form.line"
                            autocomplete="street-address"
                            placeholder="Example Street 3612"
                        />
                        <InputError :message="form.errors.line" />
                    </div>

                    <div class="space-y-2">
                        <Label for="postal_code">
                            Postal code
                            <span class="text-muted-foreground">
                                (optional)
                            </span>
                        </Label>
                        <Input
                            id="postal_code"
                            v-model="form.postal_code"
                            inputmode="numeric"
                            maxlength="5"
                            autocomplete="postal-code"
                        />
                        <InputError :message="form.errors.postal_code" />
                    </div>

                    <!-- MOBILE NUMBER: with a number on the account it is a choice, without one it is a plain input.
                         One column wide, so it sits next to the postal code and the form stays short. -->
                    <div class="space-y-2">
                        <Label for="phone">Mobile number</Label>

                        <div v-if="accountPhone" class="space-y-2">
                            <label
                                class="flex cursor-pointer items-center gap-2 text-sm"
                            >
                                <input
                                    v-model="phoneMode"
                                    type="radio"
                                    value="account"
                                    class="size-4 accent-primary"
                                />
                                Use my number
                                <span class="font-medium" dir="ltr">
                                    {{ accountPhone }}
                                </span>
                            </label>
                            <label
                                class="flex cursor-pointer items-center gap-2 text-sm"
                            >
                                <input
                                    v-model="phoneMode"
                                    type="radio"
                                    value="custom"
                                    class="size-4 accent-primary"
                                />
                                Use a different number
                            </label>
                        </div>

                        <Input
                            v-if="!accountPhone || phoneMode === 'custom'"
                            id="phone"
                            v-model="form.phone"
                            type="tel"
                            inputmode="tel"
                            autocomplete="tel"
                            placeholder="05XXXXXXXX"
                        />

                        <label
                            v-if="!accountPhone"
                            class="flex items-start gap-2 text-sm"
                        >
                            <Checkbox
                                class="mt-0.5"
                                :model-value="form.save_phone"
                                @update:model-value="
                                    (value) =>
                                        (form.save_phone = value === true)
                                "
                            />
                            Save this number to my account
                        </label>

                        <InputError :message="form.errors.phone" />
                    </div>
                </div>

                <!-- DEFAULT: an address that is already the default can't be un-defaulted here -->
                <label
                    class="flex items-center gap-2 text-sm"
                    :class="address?.is_default ? 'opacity-60' : ''"
                >
                    <Checkbox
                        :model-value="form.is_default"
                        :disabled="address?.is_default"
                        @update:model-value="
                            (value) => (form.is_default = value === true)
                        "
                    />
                    Use as my default address
                </label>

                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="open = false"
                    >
                        Cancel
                    </Button>
                    <Button type="submit" :disabled="form.processing">
                        {{ editing ? "Save changes" : "Save address" }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
