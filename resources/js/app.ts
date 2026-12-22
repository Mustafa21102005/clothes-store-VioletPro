import { createInertiaApp } from "@inertiajs/vue3";
import { initializeTheme } from "@/composables/useAppearance";
import AuthLayout from "@/layouts/AuthLayout.vue";
import AdminLayout from "@/layouts/AdminLayout.vue";
import SettingsLayout from "@/layouts/settings/Layout.vue";
import StoreLayout from "@/layouts/StoreLayout.vue";
import { initializeFlashToast } from "@/lib/flashToast";

const appName = import.meta.env.VITE_APP_NAME || "Nordstrom";

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name) => {
        switch (true) {
            case name === "Welcome":
                return null;

            case name.startsWith("auth/"):
                return AuthLayout;

            case name.startsWith("admin/"):
                return AdminLayout;

            case name.startsWith("settings/"):
                return [StoreLayout, SettingsLayout];

            default:
                return StoreLayout;
        }
    },
    withApp: (app) => {
        app.directive("focus", {
            mounted: (el: HTMLElement, shouldFocus) => {
                if (shouldFocus.value !== false) {
                    el.focus();
                }
            },
        });
    },
    progress: {
        color: "var(--primary)",
    },
});

// This will set light / dark mode on page load...
initializeTheme();

// This will listen for flash toast data from the server...
initializeFlashToast();
