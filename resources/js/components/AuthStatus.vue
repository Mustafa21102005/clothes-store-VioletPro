<script setup lang="ts">
defineProps<{ message: string }>();
</script>

<template>
    <div
        role="status"
        class="mb-6 rounded-md border border-success/30 bg-success/10 px-4 py-3 text-center text-sm font-medium text-success"
    >
        {{ message }}
    </div>
</template>
