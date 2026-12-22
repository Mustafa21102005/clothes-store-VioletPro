<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { watch } from "vue";
import {
    store,
    update,
} from "@/actions/App/Http/Controllers/Admin/ProductColorController";
import InputError from "@/components/InputError.vue";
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
import type { AdminColorSummary } from "@/types/admin";

const props = defineProps<{
    productId: number;
    color: AdminColorSummary | null;
}>();

const open = defineModel<boolean>("open", { required: true });

const form = useForm({ name: "", hex: "#111111" });

// The usual clothing colors, one click away. Picking one fills the swatch and (if allowed) the name.
const presets = [
    { name: "Black", hex: "#111111" },
    { name: "White", hex: "#f5f5f5" },
    { name: "Navy", hex: "#1f2a44" },
    { name: "Grey", hex: "#8a8d91" },
    { name: "Charcoal", hex: "#36393f" },
    { name: "Beige", hex: "#d8c7a8" },
    { name: "Khaki", hex: "#b5a27a" },
    { name: "Olive", hex: "#5b6236" },
    { name: "Burgundy", hex: "#6d1f2f" },
    { name: "Sky Blue", hex: "#7fb2e5" },
    { name: "Indigo", hex: "#2c3e66" },
    { name: "Brown", hex: "#6b4a32" },
];

// Every time the dialog opens, fill the form with the color being edited, or reset it.
watch(open, (isOpen) => {
    if (!isOpen) return;

    form.clearErrors();
    form.name = props.color?.name ?? "";
    form.hex = props.color?.hex ?? "#111111";
});

function pick(preset: (typeof presets)[number]) {
    form.hex = preset.hex;

    // Only overwrite the name when it's empty or is itself a preset's name, so a name the admin typed is kept.
    if (!form.name || presets.some((p) => p.name === form.name)) {
        form.name = preset.name;
    }
}

// The browser's color picker hands us the new value in its event.
function onPicker(event: Event) {
    form.hex = (event.target as HTMLInputElement).value;
}

function submit() {
    const options = {
        preserveScroll: true,
        onSuccess: () => (open.value = false),
    };

    if (props.color) {
        // Routes with two ids take an object whose keys are the URL's placeholder names.
        form.put(
            update.url({ product: props.productId, color: props.color.id }),
            options,
        );
    } else {
        form.post(store.url(props.productId), options);
    }
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>
                    {{ color ? "Edit color" : "Add a color" }}
                </DialogTitle>
                <DialogDescription>
                    The name and swatch customers see on the product page.
                </DialogDescription>
            </DialogHeader>

            <form class="space-y-5" @submit.prevent="submit">
                <!-- QUICK PICK -->
                <div class="space-y-2">
                    <Label>Quick pick</Label>
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="preset in presets"
                            :key="preset.name"
                            type="button"
                            :title="preset.name"
                            :aria-label="preset.name"
                            class="size-7 rounded-full border border-border transition-shadow"
                            :class="
                                form.hex === preset.hex
                                    ? 'ring-2 ring-primary ring-offset-2 ring-offset-background'
                                    : 'hover:ring-2 hover:ring-border'
                            "
                            :style="{ backgroundColor: preset.hex }"
                            @click="pick(preset)"
                        />
                    </div>
                </div>

                <div class="space-y-2">
                    <Label for="color-name">Name</Label>
                    <Input
                        id="color-name"
                        v-model="form.name"
                        maxlength="50"
                        placeholder="Navy"
                    />
                    <InputError :message="form.errors.name" />
                </div>

                <!-- The browser's own color picker, plus the hex code as text, kept in sync through form.hex -->
                <div class="space-y-2">
                    <Label for="color-hex">Swatch color</Label>
                    <div class="flex items-center gap-3">
                        <input
                            type="color"
                            :value="form.hex"
                            aria-label="Pick a color"
                            class="size-10 cursor-pointer rounded-md border border-input bg-transparent p-1"
                            @input="onPicker"
                        />
                        <Input
                            id="color-hex"
                            v-model="form.hex"
                            maxlength="7"
                            placeholder="#1f2a44"
                            class="w-32 font-mono"
                        />
                    </div>
                    <InputError :message="form.errors.hex" />
                </div>

                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="open = false"
                    >
                        Cancel
                    </Button>
                    <Button type="submit" :disabled="form.processing">
                        {{ color ? "Save color" : "Add color" }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
