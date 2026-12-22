<script setup lang="ts">
// A "controlled" switch: it shows whatever the parent says, and tells the parent when it is clicked.
// The parent saves the change and the new value comes back from the server.
const model = defineModel<boolean>({ required: true });

defineProps<{
    label: string; // the accessible name, read by screen readers
    disabled?: boolean;
}>();
</script>

<template>
    <button
        type="button"
        role="switch"
        :aria-checked="model"
        :aria-label="label"
        :disabled="disabled"
        class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring disabled:opacity-50"
        :class="model ? 'bg-primary' : 'bg-input'"
        @click="model = !model"
    >
        <!-- The round knob slides left or right -->
        <span
            class="inline-block size-5 rounded-full bg-background shadow transition-transform"
            :class="model ? 'translate-x-5.5' : 'translate-x-0.5'"
        />
    </button>
</template>
