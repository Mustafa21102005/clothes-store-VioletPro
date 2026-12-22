<script setup lang="ts">
import { Head } from "@inertiajs/vue3";
import AppearanceTabs from "@/components/AppearanceTabs.vue";
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from "@/components/ui/card";
</script>

<template>
    <Head title="Appearance settings" />

    <h1 class="sr-only">Appearance settings</h1>

    <Card>
        <CardHeader>
            <CardTitle>Appearance</CardTitle>
            <CardDescription>
                Choose light, dark, or follow your device.
            </CardDescription>
        </CardHeader>
        <CardContent>
            <AppearanceTabs />
        </CardContent>
    </Card>
</template>
