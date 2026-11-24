<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { home } from '@/routes';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div
        class="flex min-h-svh flex-col items-center justify-center gap-4 bg-background p-4 md:p-6"
    >
        <div class="w-full max-w-sm">
            <div class="flex flex-col gap-5">
                <div class="flex flex-col items-center gap-2">
                    <Link
                        :href="home()"
                        class="flex flex-col items-center gap-2 font-medium"
                    >
                        <div
                            class="mb-0.5 flex h-8 w-8 items-center justify-center rounded-md"
                        >
                            <AppLogoIcon
                                class="size-8 fill-current text-[var(--foreground)] dark:text-white"
                            />
                        </div>
                        <span class="sr-only">{{ title }}</span>
                    </Link>
                    <div class="space-y-2 text-center">
                        <h1 class="text-lg font-medium">{{ title }}</h1>
                        <p class="text-center text-xs text-muted-foreground">
                            {{ description }}
                        </p>
                    </div>
                </div>
                <slot />
            </div>
        </div>
    </div>
</template>
