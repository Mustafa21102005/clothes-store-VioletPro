<script setup lang="ts">
import { Moon, Sun } from "@lucide/vue";
import { Button } from "@/components/ui/button";
import { useAppearance } from "@/composables/useAppearance";

// resolvedAppearance is "light" or "dark" (never "system"), updateAppearance saves and applies a theme.
const { resolvedAppearance, updateAppearance } = useAppearance();

function toggle() {
    updateAppearance(resolvedAppearance.value === "dark" ? "light" : "dark");
}
</script>

<template>
    <Button
        variant="ghost"
        size="icon"
        aria-label="Toggle theme"
        @click="toggle"
    >
        <Sun class="hidden size-5 dark:block" />
        <Moon class="block size-5 dark:hidden" />
    </Button>
</template>
