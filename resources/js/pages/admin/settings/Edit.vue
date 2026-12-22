<script setup lang="ts">
import { Head, useForm } from "@inertiajs/vue3";
import { ArrowDown, ArrowUp, Plus, Trash2 } from "@lucide/vue";
import { onBeforeUnmount, ref, watch } from "vue";
import { toast } from "vue-sonner";
import { update } from "@/actions/App/Http/Controllers/Admin/SiteSettingController";
import InputError from "@/components/InputError.vue";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import AdminLayout from "@/layouts/AdminLayout.vue";
import type { AdminSiteSettings } from "@/types/admin";

defineOptions({ layout: AdminLayout });

const props = defineProps<{ settings: AdminSiteSettings }>();

const MAX_MILESTONES = 8; // the same limit as the server
const MAX_IMAGE_MB = 1;

// One form holds everything, so one Save button saves both sections.
const form = useForm({
    contact_email: props.settings.contact_email,
    contact_phone: props.settings.contact_phone,
    contact_address: props.settings.contact_address,
    contact_hours: props.settings.contact_hours,
    history_title: props.settings.history_title,
    history_description: props.settings.history_description,
    history_image: null as File | null, // a NEW photo chosen by the admin
    remove_image: false, // true = delete the current photo
    // Copies of the milestones, so editing the form never changes the page's props.
    milestones: props.settings.milestones.map((milestone) => ({
        ...milestone,
    })),
});

// Errors for the milestones have keys like "milestones.0.title", which are not typed fields, so we read them by name.
const error = (key: string) =>
    (form.errors as Record<string, string | undefined>)[key];

// THE PHOTO
const preview = ref<string | null>(props.settings.history_image_url); // what the preview square shows
let blobUrl: string | null = null; // a temporary address for a photo that is chosen but not saved yet
const fileInput = ref<HTMLInputElement | null>(null);

function dropBlob() {
    if (blobUrl) {
        URL.revokeObjectURL(blobUrl); // frees the memory the temporary address was holding
        blobUrl = null;
    }
}

function onFile(event: Event) {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];

    if (!file) return;

    // Check the size here too, so the admin finds out BEFORE a slow upload.
    if (file.size > MAX_IMAGE_MB * 1024 * 1024) {
        toast.error(`The photo must be smaller than ${MAX_IMAGE_MB} MB.`);
        input.value = "";

        return;
    }

    dropBlob();
    blobUrl = URL.createObjectURL(file);
    preview.value = blobUrl;
    form.history_image = file;
    form.remove_image = false;
}

function removeImage() {
    dropBlob();
    preview.value = null;
    form.history_image = null;
    form.remove_image = true;

    if (fileInput.value) fileInput.value.value = ""; // clear the file picker too
}

// After saving, the page gets fresh props: show the real saved photo instead of the temporary one.
watch(
    () => props.settings.history_image_url,
    (url) => {
        dropBlob();
        preview.value = url;
    },
);

onBeforeUnmount(dropBlob);

// THE MILESTONES
function addMilestone() {
    if (form.milestones.length >= MAX_MILESTONES) return;

    form.milestones.push({ year: "", title: "", text: "" });
}

function removeMilestone(index: number) {
    form.milestones.splice(index, 1);
}

// Moves a milestone up (-1) or down (+1) by swapping it with its neighbor.
function move(index: number, by: -1 | 1) {
    const current = form.milestones[index];
    const other = form.milestones[index + by];

    if (!current || !other) return; // already first or last

    form.milestones[index] = other;
    form.milestones[index + by] = current;
}

// SAVING. forceFormData: the form carries a file, so it must be sent as multipart form data.
function submit() {
    form.post(update.url(), {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            form.history_image = null;
            form.remove_image = false;

            if (fileInput.value) fileInput.value.value = "";
        },
    });
}
</script>

<template>
    <Head title="Settings" />

    <form class="space-y-8" @submit.prevent="submit">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Settings</h1>
            <p class="mt-1 max-w-xl text-sm text-muted-foreground">
                The contact details shown in the footer of every page, and the
                "Our history" section of the home page.
            </p>
        </div>

        <!-- 1. CONTACT DETAILS -->
        <section class="space-y-4 rounded-xl border border-border bg-card p-5">
            <div>
                <h2 class="font-medium">Contact details</h2>
                <p class="text-sm text-muted-foreground">
                    Shown in the footer.
                </p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="space-y-2">
                    <Label for="contact-email">Email</Label>
                    <Input
                        id="contact-email"
                        v-model="form.contact_email"
                        type="email"
                    />
                    <InputError :message="form.errors.contact_email" />
                </div>

                <div class="space-y-2">
                    <Label for="contact-phone">Phone</Label>
                    <Input
                        id="contact-phone"
                        v-model="form.contact_phone"
                        type="tel"
                        dir="ltr"
                        placeholder="+966 50 000 0000"
                    />
                    <InputError :message="form.errors.contact_phone" />
                </div>

                <div class="space-y-2 sm:col-span-2">
                    <Label for="contact-address">Address</Label>
                    <Input
                        id="contact-address"
                        v-model="form.contact_address"
                    />
                    <InputError :message="form.errors.contact_address" />
                </div>

                <div class="space-y-2 sm:col-span-2">
                    <Label for="contact-hours">Opening hours</Label>
                    <Input
                        id="contact-hours"
                        v-model="form.contact_hours"
                        placeholder="Sun - Thu, 9 AM - 6 PM"
                    />
                    <InputError :message="form.errors.contact_hours" />
                </div>
            </div>
        </section>

        <!-- 2. OUR HISTORY -->
        <section class="space-y-5 rounded-xl border border-border bg-card p-5">
            <div>
                <h2 class="font-medium">Our history</h2>
                <p class="text-sm text-muted-foreground">
                    The story section on the home page.
                </p>
            </div>

            <div class="space-y-2">
                <Label for="history-title">Title</Label>
                <Input
                    id="history-title"
                    v-model="form.history_title"
                    maxlength="120"
                />
                <InputError :message="form.errors.history_title" />
            </div>

            <div class="space-y-2">
                <Label for="history-description">Description</Label>
                <!-- Plain textarea: the project has no shadcn Textarea installed. -->
                <textarea
                    id="history-description"
                    v-model="form.history_description"
                    rows="7"
                    maxlength="2000"
                    class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                />
                <p class="text-xs text-muted-foreground">
                    Leave a blank line between paragraphs.
                    {{ form.history_description.length }}/2000
                </p>
                <InputError :message="form.errors.history_description" />
            </div>

            <!-- THE PHOTO -->
            <div class="space-y-2">
                <Label>Photo</Label>

                <div class="flex flex-wrap items-start gap-4">
                    <div
                        class="flex aspect-video w-56 items-center justify-center overflow-hidden rounded-lg border border-border bg-muted text-xs text-muted-foreground"
                    >
                        <img
                            v-if="preview"
                            :src="preview"
                            alt="Preview of the history photo"
                            class="size-full object-cover"
                        />
                        <span v-else>No photo</span>
                    </div>

                    <div class="space-y-2">
                        <input
                            ref="fileInput"
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            class="block w-full text-sm file:mr-3 file:cursor-pointer file:rounded-md file:border file:border-input file:bg-background file:px-3 file:py-1.5 file:text-sm file:font-medium hover:file:bg-accent"
                            @change="onFile"
                        />
                        <p class="text-xs text-muted-foreground">
                            JPG, PNG or WebP, up to {{ MAX_IMAGE_MB }} MB. A
                            wide photo (about 1200 x 675) looks best. It shows
                            on large screens.
                        </p>
                        <Button
                            v-if="preview"
                            type="button"
                            variant="outline"
                            size="sm"
                            @click="removeImage"
                        >
                            <Trash2 class="size-4" />
                            Remove photo
                        </Button>
                    </div>
                </div>
                <InputError :message="form.errors.history_image" />
            </div>

            <!-- THE MILESTONES -->
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <Label>Timeline milestones</Label>
                    <span class="text-xs text-muted-foreground">
                        {{ form.milestones.length }}/{{ MAX_MILESTONES }}.
                        Oldest first.
                    </span>
                </div>

                <p
                    v-if="form.milestones.length === 0"
                    class="rounded-lg border border-dashed border-border px-4 py-6 text-center text-sm text-muted-foreground"
                >
                    No milestones. The timeline is hidden on the home page.
                </p>

                <div
                    v-for="(milestone, index) in form.milestones"
                    :key="index"
                    class="space-y-3 rounded-lg border border-border p-4"
                >
                    <div class="grid gap-3 sm:grid-cols-[8rem_1fr]">
                        <div class="space-y-1">
                            <Label :for="`m-year-${index}`" class="text-xs"
                                >Year</Label
                            >
                            <Input
                                :id="`m-year-${index}`"
                                v-model="milestone.year"
                                maxlength="20"
                                placeholder="2020"
                            />
                            <InputError
                                :message="error(`milestones.${index}.year`)"
                            />
                        </div>
                        <div class="space-y-1">
                            <Label :for="`m-title-${index}`" class="text-xs"
                                >Title</Label
                            >
                            <Input
                                :id="`m-title-${index}`"
                                v-model="milestone.title"
                                maxlength="60"
                            />
                            <InputError
                                :message="error(`milestones.${index}.title`)"
                            />
                        </div>
                    </div>

                    <div class="space-y-1">
                        <Label :for="`m-text-${index}`" class="text-xs"
                            >Text</Label
                        >
                        <textarea
                            :id="`m-text-${index}`"
                            v-model="milestone.text"
                            rows="2"
                            maxlength="200"
                            class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                        />
                        <InputError
                            :message="error(`milestones.${index}.text`)"
                        />
                    </div>

                    <div class="flex items-center gap-1">
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            class="size-8"
                            aria-label="Move up"
                            :disabled="index === 0"
                            @click="move(index, -1)"
                        >
                            <ArrowUp class="size-4" />
                        </Button>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            class="size-8"
                            aria-label="Move down"
                            :disabled="index === form.milestones.length - 1"
                            @click="move(index, 1)"
                        >
                            <ArrowDown class="size-4" />
                        </Button>
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            class="ml-auto text-muted-foreground hover:text-destructive"
                            @click="removeMilestone(index)"
                        >
                            <Trash2 class="size-4" />
                            Remove
                        </Button>
                    </div>
                </div>

                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    :disabled="form.milestones.length >= MAX_MILESTONES"
                    @click="addMilestone"
                >
                    <Plus class="size-4" />
                    Add milestone
                </Button>
                <InputError :message="form.errors.milestones" />
            </div>
        </section>

        <div class="flex justify-end">
            <Button type="submit" :disabled="form.processing">
                {{ form.processing ? "Saving..." : "Save settings" }}
            </Button>
        </div>
    </form>
</template>
