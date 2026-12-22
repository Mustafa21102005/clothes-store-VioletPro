<script setup lang="ts">
import { Ruler } from "@lucide/vue";
import { computed, ref } from "vue";
import { Button } from "@/components/ui/button";
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from "@/components/ui/sheet";
import { fitAdvice, formatRange, sizeGuides } from "@/data/sizeGuides";
import type { SizeGuideKey, Unit } from "@/data/sizeGuides";

const props = defineProps<{
    guide: SizeGuideKey; // which guide to show: tops, bottoms or outerwear
    fit?: string | null; // the product's Fit value ("Slim"), for the advice paragraph
    selectedSize?: string | null; // the size the visitor picked, to highlight its row
}>();

const unit = ref<Unit>("cm");
const data = computed(() => sizeGuides[props.guide]);
const advice = computed(() =>
    props.fit ? fitAdvice[props.fit.toLowerCase()] : null,
);
</script>

<template>
    <Sheet>
        <SheetTrigger as-child>
            <Button variant="link" class="h-auto gap-1.5 p-0 text-sm">
                <Ruler class="size-4" />
                Size guide
            </Button>
        </SheetTrigger>

        <!-- side="right" slides the drawer in from the right edge -->
        <SheetContent side="right" class="w-full overflow-y-auto sm:max-w-md">
            <SheetHeader>
                <SheetTitle>{{ data.title }}</SheetTitle>
                <SheetDescription>{{ data.intro }}</SheetDescription>
            </SheetHeader>

            <div class="space-y-8 px-4 pb-8">
                <!-- Unit switch: two buttons that act like one toggle -->
                <div
                    class="inline-flex rounded-md border border-border p-0.5"
                    role="group"
                    aria-label="Measurement unit"
                >
                    <button
                        v-for="option in ['cm', 'in'] as const"
                        :key="option"
                        type="button"
                        class="rounded px-3 py-1 text-sm transition-colors"
                        :class="
                            unit === option
                                ? 'bg-primary text-primary-foreground'
                                : 'text-muted-foreground hover:text-foreground'
                        "
                        :aria-pressed="unit === option"
                        @click="unit = option"
                    >
                        {{ option }}
                    </button>
                </div>

                <!-- Measurements table; the visitor's selected size is highlighted -->
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr
                                class="border-b border-border text-left text-muted-foreground"
                            >
                                <th class="py-2 pr-4 font-medium">Size</th>
                                <th
                                    v-for="column in data.columns"
                                    :key="column.key"
                                    class="py-2 pr-4 font-medium"
                                >
                                    {{ column.label }} ({{ unit }})
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="row in data.rows"
                                :key="row.size"
                                class="border-b border-border/60"
                                :class="
                                    row.size === selectedSize
                                        ? 'bg-accent font-semibold'
                                        : ''
                                "
                            >
                                <td class="py-2 pl-2 pr-4">{{ row.size }}</td>
                                <td
                                    v-for="column in data.columns"
                                    :key="column.key"
                                    class="py-2 pr-4"
                                >
                                    {{
                                        formatRange(
                                            row.values[column.key],
                                            unit,
                                        )
                                    }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Fit advice, only when the product has a Fit value we have text for -->
                <p v-if="advice" class="rounded-md bg-muted p-3 text-sm">
                    {{ advice }}
                </p>

                <section>
                    <h3 class="text-sm font-semibold uppercase tracking-wider">
                        How to measure
                    </h3>
                    <ol class="mt-3 space-y-3 text-sm">
                        <li v-for="step in data.howToMeasure" :key="step.title">
                            <span class="font-medium">{{ step.title }}: </span>
                            <span class="text-muted-foreground">
                                {{ step.text }}
                            </span>
                        </li>
                    </ol>
                </section>
            </div>
        </SheetContent>
    </Sheet>
</template>
