<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AppearanceTabs from '@/components/AppearanceTabs.vue';
import Heading from '@/components/Heading.vue';
import { edit } from '@/routes/appearance';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Setări aspect',
                href: edit(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Setări aspect" />

    <h1 class="sr-only">Setări aspect</h1>

    <div class="max-w-xl space-y-6">
        <Heading
            variant="small"
            title="Setări aspect"
            description="Actualizează aspectul aplicației"
        />
        <AppearanceTabs />
    </div>
</template>
