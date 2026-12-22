<script setup lang="ts">
import { Check, X } from "@lucide/vue";
import type { TimelineEvent } from "@/types/store";

defineProps<{ events: TimelineEvent[] }>();

const formatDate = (iso: string) =>
    new Date(iso).toLocaleString("en-US", {
        dateStyle: "medium",
        timeStyle: "short",
    });

const dotClass = (state: TimelineEvent["state"]) =>
    ({
        done: "border-primary bg-primary text-primary-foreground",
        current: "border-primary bg-background ring-4 ring-primary/20",
        upcoming: "border-border bg-background",
        cancelled:
            "border-destructive bg-destructive text-destructive-foreground",
    })[state];
</script>

<template>
    <ol>
        <li
            v-for="(event, index) in events"
            :key="event.status"
            class="relative flex gap-4 pb-8 last:pb-0"
        >
            <span
                v-if="index < events.length - 1"
                class="absolute bottom-0 left-3 top-7 w-px -translate-x-1/2"
                :class="
                    event.state === 'upcoming' ||
                    events[index + 1].state === 'upcoming'
                        ? 'bg-border'
                        : 'bg-primary/60'
                "
            />

            <span
                class="relative z-10 flex size-6 shrink-0 items-center justify-center rounded-full border-2"
                :class="dotClass(event.state)"
            >
                <Check v-if="event.state === 'done'" class="size-3.5" />
                <X v-else-if="event.state === 'cancelled'" class="size-3.5" />
                <!-- the current step shows a small filled dot -->
                <span
                    v-else-if="event.state === 'current'"
                    class="size-2 rounded-full bg-primary"
                />
            </span>

            <div class="-mt-0.5 min-w-0">
                <p
                    class="font-medium"
                    :class="[
                        event.state === 'upcoming'
                            ? 'text-muted-foreground'
                            : '',
                        event.state === 'cancelled' ? 'text-destructive' : '',
                    ]"
                >
                    {{ event.label }}
                </p>
                <p v-if="event.at" class="text-xs text-muted-foreground">
                    {{ formatDate(event.at) }}
                </p>
                <p
                    v-if="event.note && event.status !== 'pending'"
                    class="mt-0.5 text-xs text-muted-foreground"
                >
                    {{ event.note }}
                </p>
            </div>
        </li>
    </ol>
</template>
