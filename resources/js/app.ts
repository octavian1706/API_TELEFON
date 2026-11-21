import "./bootstrap";
import { createInertiaApp } from "@inertiajs/vue3";
import { echo } from "@inertiajs/vue3/echo"; // ← adaugă asta
import { initializeTheme } from "@/composables/useAppearance";
import AppLayout from "@/layouts/AppLayout.vue";
import AuthLayout from "@/layouts/AuthLayout.vue";
import SettingsLayout from "@/layouts/settings/Layout.vue";
import { initializeFlashToast } from "@/lib/flashToast";
import { plugin as VueTippy } from "vue-tippy";
import { configureEcho } from "@laravel/echo-vue";

configureEcho({
    broadcaster: "reverb",
    ...(typeof window !== "undefined"
        ? { wsHost: window.location.hostname }
        : {}),
});
import "tippy.js/dist/tippy.css";

const appName = import.meta.env.VITE_APP_NAME || "Laravel";

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name) => {
        switch (true) {
            case name === "Welcome":
                return null;
            case name.startsWith("auth/"):
                return AuthLayout;
            case name.startsWith("settings/"):
                return [AppLayout, SettingsLayout];
            default:
                return AppLayout;
        }
    },
    live: echo(),
    withApp: (app) => {
        app.directive("focus", {
            mounted: (el: HTMLElement, shouldFocus) => {
                if (shouldFocus.value !== false) {
                    el.focus();
                }
            },
        });

        app.use(VueTippy, {
            directive: "tippy",
            component: "tippy",
            componentSingleton: "tippy-singleton",
            defaultProps: {
                placement: "auto-end",
                allowHTML: true,
            },
        });
    },
    progress: {
        color: "#4B5563",
    },
});

initializeTheme();
initializeFlashToast();
