<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { dashboard } from '@/routes';
import recordings from '@/routes/recordings';

defineOptions({
    layout: {
        breadcrumbs: [
            {
        title: 'Panou de control',
                href: dashboard(),
            },
        ],
    },
});

interface Stats {
    total: number;
    transcribed: number;
    pending: number;
    failed: number;
    today: number;
}

interface RecentRecording {
    id: number;
    phone_number: string | null;
    file_name: string;
    status: string;
    created_at: string;
}

const props = defineProps<{
    stats: Stats;
    recent: RecentRecording[];
}>();

const cards = [
    {
        key: 'total' as const,
        label: 'Total',
        hint: 'toate apelurile',
        bar: 'bg-chart-1',
    },
    {
        key: 'transcribed' as const,
        label: 'Transcrise',
        hint: 'gata de citit',
        bar: 'bg-chart-2',
    },
    {
        key: 'pending' as const,
        label: 'În așteptare',
        hint: 'încă se procesează',
        bar: 'bg-chart-4',
    },
    {
        key: 'failed' as const,
        label: 'Erori',
        hint: 'transcriere eșuată',
        bar: 'bg-destructive',
    },
];

const statusLabel: Record<string, string> = {
    uploaded: 'Încărcat',
    transcribed: 'Transcris',
    failed: 'Eroare',
};

const statusClass: Record<string, string> = {
    uploaded: 'bg-chart-4/20 text-foreground',
    transcribed: 'bg-chart-2/15 text-chart-2',
    failed: 'bg-destructive/15 text-destructive',
};

function share(count: number): string {
    if (props.stats.total === 0) {
        return '0%';
    }

    return `${Math.round((count / props.stats.total) * 100)}%`;
}
</script>

<template>
    <Head title="Panou de control" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <div class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">Panou de control</h1>
                <p class="text-sm text-muted-foreground">
                    {{ stats.today }}
                    {{ stats.today === 1 ? 'înregistrare nouă azi' : 'înregistrări noi azi' }}
                </p>
            </div>
            <Link
                :href="recordings.index.url()"
                class="text-sm font-medium text-primary underline-offset-4 hover:underline"
            >
                Vezi toate
            </Link>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <article
                v-for="card in cards"
                :key="card.key"
                class="overflow-hidden rounded-xl border bg-card text-card-foreground shadow-sm"
            >
                <div class="h-1.5" :class="card.bar" />
                <div class="p-5">
                    <p class="text-sm text-muted-foreground">{{ card.label }}</p>
                    <p class="mt-2 text-3xl font-semibold tabular-nums">
                        {{ stats[card.key] }}
                    </p>
                    <p class="mt-1 text-xs text-muted-foreground">{{ card.hint }}</p>
                </div>
            </article>
        </div>

        <section class="rounded-xl border bg-card text-card-foreground shadow-sm">
            <div class="flex flex-col gap-3 border-b px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <h2 class="font-medium">Distribuție</h2>
                <p class="text-xs text-muted-foreground">
                    {{ share(stats.transcribed) }} transcrise ·
                    {{ share(stats.pending) }} în așteptare ·
                    {{ share(stats.failed) }} erori
                </p>
            </div>
            <div class="p-5">
                <div class="flex h-2 overflow-hidden rounded-full bg-muted">
                    <div class="bg-chart-2" :style="{ width: share(stats.transcribed) }" />
                    <div class="bg-chart-4" :style="{ width: share(stats.pending) }" />
                    <div class="bg-destructive" :style="{ width: share(stats.failed) }" />
                </div>
            </div>
        </section>

        <section class="rounded-xl border bg-card text-card-foreground shadow-sm">
            <div class="border-b px-5 py-4">
                <h2 class="font-medium">Ultimele înregistrări</h2>
            </div>

            <p
                v-if="recent.length === 0"
                class="px-5 py-10 text-center text-sm text-muted-foreground"
            >
                Nu există înregistrări.
            </p>

            <ul v-else class="divide-y">
                <li
                    v-for="recording in recent"
                    :key="recording.id"
                    class="flex flex-col gap-2 px-5 py-3 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div class="min-w-0">
                        <p class="truncate font-medium">
                            {{ recording.phone_number || 'Număr necunoscut' }}
                        </p>
                        <p class="truncate text-sm text-muted-foreground">
                            {{ recording.file_name }}
                        </p>
                    </div>
                    <div class="flex shrink-0 items-center gap-3">
                        <span
                            class="rounded-md px-2 py-0.5 text-xs font-medium"
                            :class="statusClass[recording.status] ?? 'bg-muted text-muted-foreground'"
                        >
                            {{ statusLabel[recording.status] ?? recording.status }}
                        </span>
                        <span class="text-sm tabular-nums text-muted-foreground">
                            {{ recording.created_at }}
                        </span>
                    </div>
                </li>
            </ul>
        </section>
    </div>
</template>
