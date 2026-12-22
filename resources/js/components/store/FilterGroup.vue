<script setup lang="ts">
import { ChevronDown } from "@lucide/vue";
import { ref } from "vue";
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from "@/components/ui/collapsible";

const props = withDefaults(
    defineProps<{
        title: string;
        count?: number; // how many selections are active inside this group
        defaultOpen?: boolean; // collapsed by default
    }>(),
    { count: 0, defaultOpen: false },
);

// Each group remembers its own open/closed state.
const open = ref(props.defaultOpen);
</script>

<template>
    <!-- v-model:open connects the Collapsible to our "open" variable, so we can also use it for the arrow -->
    <Collapsible v-model:open="open" class="border-b border-border py-4">
        <CollapsibleTrigger
            class="flex w-full items-center justify-between text-left"
        >
            <span
                class="flex items-center gap-2 text-sm font-semibold uppercase tracking-wider"
            >
                {{ title }}
                <!-- The count bubble, only when something inside is selected. normal-case cancels the heading's uppercase. -->
                <span
                    v-if="count > 0"
                    class="rounded-full bg-primary px-1.5 text-[10px] font-semibold normal-case text-primary-foreground"
                >
                    {{ count }}
                </span>
            </span>
            <ChevronDown
                class="size-4 text-muted-foreground transition-transform duration-200"
                :class="open ? 'rotate-180' : ''"
            />
        </CollapsibleTrigger>

        <CollapsibleContent
            class="overflow-hidden pt-3 data-[state=closed]:animate-collapsible-up data-[state=open]:animate-collapsible-down"
        >
            <slot />
        </CollapsibleContent>
    </Collapsible>
</template>
