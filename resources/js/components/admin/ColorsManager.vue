<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { ImagePlus, Pencil, Plus, Star, Trash2 } from "@lucide/vue";
import { computed, ref } from "vue";
import { toast } from "vue-sonner";
import {
    destroy as destroyImage,
    makePrimary,
    store as uploadImages,
} from "@/actions/App/Http/Controllers/Admin/ColorImageController";
import { destroy as destroyColor } from "@/actions/App/Http/Controllers/Admin/ProductColorController";
import ColorFormDialog from "@/components/admin/ColorFormDialog.vue";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import {
    Card,
    CardAction,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from "@/components/ui/card";
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from "@/components/ui/dialog";
import type {
    AdminColorImage,
    AdminColorSummary,
    SizeOptions,
} from "@/types/admin";
import VariantsEditor from "@/components/admin/VariantsEditor.vue";

const props = defineProps<{
    productId: number;
    colors: AdminColorSummary[];
    sizeOptions: SizeOptions;
}>();

// THE COLOR DIALOG
const formOpen = ref(false);
const editing = ref<AdminColorSummary | null>(null);

function openNew() {
    editing.value = null;
    formOpen.value = true;
}

function openEdit(color: AdminColorSummary) {
    editing.value = color;
    formOpen.value = true;
}

// THE CONFIRMATION DIALOG, shared by "delete color" and "delete photo".
// "confirm" holds what to say and what to run on Yes. The dialog is open while it holds something.
const confirm = ref<{
    title: string;
    description: string;
    run: () => void;
} | null>(null);

const confirmOpen = computed({
    get: () => confirm.value !== null,
    set: (open: boolean) => {
        if (!open) confirm.value = null;
    },
});

function askDeleteColor(color: AdminColorSummary) {
    confirm.value = {
        title: `Delete ${color.name}?`,
        description:
            "Its photos and sizes are deleted too, and it disappears from customers' carts. This can't be undone.",
        run: () =>
            router.delete(
                destroyColor.url({ product: props.productId, color: color.id }),
                { preserveScroll: true },
            ),
    };
}

function askDeleteImage(color: AdminColorSummary, image: AdminColorImage) {
    confirm.value = {
        title: "Delete this photo?",
        description:
            "The file is removed from the server. This can't be undone.",
        run: () =>
            router.delete(
                destroyImage.url({
                    product: props.productId,
                    color: color.id,
                    image: image.id,
                }),
                { preserveScroll: true },
            ),
    };
}

function runConfirmed() {
    confirm.value?.run();
    confirm.value = null;
}

// SETTING THE MAIN PHOTO
function setMain(color: AdminColorSummary, image: AdminColorImage) {
    router.patch(
        makePrimary.url({
            product: props.productId,
            color: color.id,
            image: image.id,
        }),
        {},
        { preserveScroll: true },
    );
}

// UPLOADING. "uploading" is the id of the color being uploaded to, and "progress" its percentage.
const uploading = ref<number | null>(null);
const progress = ref(0);
const dragOver = ref<number | null>(null); // the color whose upload tile has files dragged over it

function upload(
    color: AdminColorSummary,
    files: FileList | File[] | null | undefined,
) {
    const list = Array.from(files ?? []);

    if (list.length === 0) return;

    router.post(
        uploadImages.url({ product: props.productId, color: color.id }),
        { images: list },
        {
            forceFormData: true,
            preserveScroll: true,
            onStart: () => {
                uploading.value = color.id;
                progress.value = 0;
            },
            onProgress: (event) =>
                (progress.value = Math.round(event?.percentage ?? 0)),
            onFinish: () => (uploading.value = null),
            onError: (errors) =>
                toast.error(Object.values(errors)[0] ?? "The upload failed."),
        },
    );
}

function onPick(color: AdminColorSummary, event: Event) {
    const input = event.target as HTMLInputElement;

    upload(color, input.files);
    input.value = ""; // forget the selection, so choosing the same file again still triggers the change event
}

function onDrop(color: AdminColorSummary, event: DragEvent) {
    dragOver.value = null;
    upload(color, event.dataTransfer?.files);
}
</script>

<template>
    <Card>
        <CardHeader>
            <CardTitle>Colors and photos</CardTitle>
            <CardDescription>
                Each color has its own photos. The main photo is shown on cards
                and first in the gallery.
            </CardDescription>

            <!-- CardAction pins its content to the top-right corner of the header -->
            <CardAction>
                <Button size="sm" @click="openNew">
                    <Plus class="size-4" />
                    Add color
                </Button>
            </CardAction>
        </CardHeader>

        <CardContent>
            <p
                v-if="colors.length === 0"
                class="rounded-lg border border-dashed border-border py-10 text-center text-sm text-muted-foreground"
            >
                No colors yet. Add the first one to start adding photos.
            </p>

            <ul v-else class="space-y-6">
                <li
                    v-for="color in colors"
                    :key="color.id"
                    class="rounded-xl border border-border p-4"
                >
                    <!-- THE COLOR'S HEADER -->
                    <div
                        class="flex flex-wrap items-center justify-between gap-3"
                    >
                        <div class="flex items-center gap-3">
                            <span
                                class="size-7 rounded-full border border-border"
                                :style="{ backgroundColor: color.hex }"
                            />
                            <div>
                                <p class="font-medium">{{ color.name }}</p>
                                <p
                                    class="font-mono text-xs text-muted-foreground"
                                >
                                    {{ color.hex }}
                                </p>
                            </div>
                        </div>
                        <div class="flex gap-1">
                            <Button
                                variant="ghost"
                                size="sm"
                                @click="openEdit(color)"
                            >
                                <Pencil class="size-4" />
                                Edit
                            </Button>
                            <Button
                                variant="ghost"
                                size="sm"
                                class="text-muted-foreground hover:text-destructive"
                                @click="askDeleteColor(color)"
                            >
                                <Trash2 class="size-4" />
                                Delete
                            </Button>
                        </div>
                    </div>

                    <!-- THE PHOTOS: thumbnails, then an upload tile at the end -->
                    <div
                        class="mt-4 grid grid-cols-3 gap-3 sm:grid-cols-4 lg:grid-cols-6"
                    >
                        <div
                            v-for="image in color.images"
                            :key="image.id"
                            class="group relative aspect-3/4 overflow-hidden rounded-lg bg-muted"
                        >
                            <img
                                :src="image.url"
                                :alt="`${color.name} photo`"
                                loading="lazy"
                                class="size-full object-cover"
                            />

                            <Badge
                                v-if="image.is_primary"
                                class="absolute left-1.5 top-1.5"
                            >
                                Main
                            </Badge>

                            <!-- The buttons are always visible on touch screens (no hover there), and appear on hover or keyboard focus on desktop -->
                            <div
                                class="absolute inset-x-0 bottom-0 flex items-center justify-between gap-1 bg-linear-to-t from-black/70 to-transparent p-1.5 opacity-100 transition-opacity sm:opacity-0 sm:group-focus-within:opacity-100 sm:group-hover:opacity-100"
                            >
                                <button
                                    v-if="!image.is_primary"
                                    type="button"
                                    class="flex items-center gap-1 rounded bg-background/90 px-1.5 py-1 text-[11px] font-medium text-foreground hover:bg-background"
                                    @click="setMain(color, image)"
                                >
                                    <Star class="size-3" />
                                    Make main
                                </button>
                                <span v-else />
                                <button
                                    type="button"
                                    aria-label="Delete photo"
                                    class="rounded bg-background/90 p-1 text-destructive hover:bg-background"
                                    @click="askDeleteImage(color, image)"
                                >
                                    <Trash2 class="size-3.5" />
                                </button>
                            </div>
                        </div>

                        <!-- THE UPLOAD TILE: click it to pick files, or drop files on it -->
                        <label
                            :for="`upload-${color.id}`"
                            class="flex aspect-3/4 cursor-pointer flex-col items-center justify-center gap-1 rounded-lg border-2 border-dashed px-2 text-center text-xs transition-colors"
                            :class="
                                dragOver === color.id
                                    ? 'border-primary bg-primary/10'
                                    : 'border-border text-muted-foreground hover:border-primary hover:text-foreground'
                            "
                            @dragover.prevent="dragOver = color.id"
                            @dragleave="dragOver = null"
                            @drop.prevent="onDrop(color, $event)"
                        >
                            <template v-if="uploading === color.id">
                                <span
                                    class="text-sm font-semibold text-foreground"
                                >
                                    {{ progress }}%
                                </span>
                                Uploading...
                            </template>
                            <template v-else>
                                <ImagePlus class="size-6" />
                                Add photos
                                <span class="text-[10px] opacity-70">
                                    or drop them here
                                </span>
                            </template>
                        </label>

                        <!-- The real file input is hidden (sr-only keeps it available to keyboards and screen readers) -->
                        <input
                            :id="`upload-${color.id}`"
                            type="file"
                            multiple
                            accept="image/jpeg,image/png,image/webp"
                            class="sr-only"
                            :disabled="uploading === color.id"
                            @change="onPick(color, $event)"
                        />
                    </div>

                    <VariantsEditor
                        :product-id="productId"
                        :color="color"
                        :size-options="sizeOptions"
                    />
                </li>
            </ul>
        </CardContent>
    </Card>

    <ColorFormDialog
        v-model:open="formOpen"
        :product-id="productId"
        :color="editing"
    />

    <!-- THE CONFIRMATION -->
    <Dialog v-model:open="confirmOpen">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>{{ confirm?.title }}</DialogTitle>
                <DialogDescription>
                    {{ confirm?.description }}
                </DialogDescription>
            </DialogHeader>
            <DialogFooter>
                <Button variant="outline" @click="confirm = null">
                    Keep it
                </Button>
                <Button variant="destructive" @click="runConfirmed">
                    Yes, delete
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
