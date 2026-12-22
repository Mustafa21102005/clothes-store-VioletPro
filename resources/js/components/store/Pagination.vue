<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";
import { Button } from "@/components/ui/button";
import type { Paginated } from "@/types/store";

// "unknown" because this component doesn't care what the pages contain, only the navigation parts.
const props = defineProps<{ paginator: Paginated<unknown> }>();

// Laravel's "links" array also contains the Previous and Next entries; we draw those ourselves.
const pageLinks = computed(() =>
    props.paginator.links.filter(
        (l) => !l.label.includes("Previous") && !l.label.includes("Next"),
    ),
);
</script>

<template>
    <nav
        v-if="paginator.last_page > 1"
        class="mt-12 flex flex-wrap items-center justify-center gap-2"
        aria-label="Pagination"
    >
        <Button
            v-if="paginator.prev_page_url"
            variant="outline"
            size="sm"
            as-child
        >
            <Link :href="paginator.prev_page_url">Previous</Link>
        </Button>
        <Button v-else variant="outline" size="sm" disabled>Previous</Button>

        <template v-for="link in pageLinks" :key="link.label + link.page">
            <Button
                v-if="link.url"
                :variant="link.active ? 'default' : 'outline'"
                size="sm"
                as-child
            >
                <Link :href="link.url">{{ link.label }}</Link>
            </Button>
            <span v-else class="px-1 text-muted-foreground">
                {{ link.label }}
            </span>
        </template>

        <Button
            v-if="paginator.next_page_url"
            variant="outline"
            size="sm"
            as-child
        >
            <Link :href="paginator.next_page_url">Next</Link>
        </Button>
        <Button v-else variant="outline" size="sm" disabled>Next</Button>
    </nav>
</template>
