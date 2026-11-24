```vue
<template>
    <div class="min-h-screen bg-background p-6">
        <div class="mx-auto max-w-6xl space-y-6">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <h1 class="text-3xl font-bold tracking-tight">Înregistrări</h1>
            </div>

            <div>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div
                        class="bg-blue-500 text-accent shadow-[0px_0px_42px_0px_rgba(43,127,255,1)] w-full rounded-lg p-5 flex flex-col justify-between">
                        <h1 class="text-3xl sm:text-5xl font-black">Total</h1>
                        <p class="text-3xl sm:text-5xl text-right font-semibold">{{ stats.total }}</p>
                    </div>

                    <div
                        class="bg-green-500 text-accent shadow-[0px_0px_42px_0px_rgba(0,201,80,1)] w-full rounded-lg p-5 flex flex-col justify-between">
                        <h1 class="text-3xl sm:text-5xl font-black">Transcrise</h1>
                        <p class="text-3xl sm:text-5xl text-right font-semibold">{{ stats.transcribed }}</p>
                    </div>

                    <div
                        class="bg-orange-500 text-accent shadow-[0px_0px_42px_0px_rgba(255,105,0,1)] w-full rounded-lg p-5 flex flex-col justify-between">
                        <h1 class="text-3xl sm:text-5xl font-black">În așteptare</h1>
                        <p class="text-3xl sm:text-5xl text-right font-semibold">{{ stats.pending }}</p>
                    </div>
                </div>
            </div>

            <div class="max-w-sm">
                <Input v-model="search" type="text" placeholder="Caută după nume fișier sau text transcris..." />
            </div>

            <Card>
                <CardContent class="p-0">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead class="w-[60px]">ID</TableHead>
                                <TableHead>Fișier</TableHead>
                                <TableHead class="w-[100px]">Mărime</TableHead>
                                <TableHead class="w-[100px]">Telefon</TableHead>
                                <TableHead class="w-[120px]">Status</TableHead>
                                <TableHead class="w-[100px]">Sincronizare</TableHead>
                                <TableHead class="w-[150px]">Data</TableHead>
                                <TableHead class="w-[150px]">Acțiuni</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow v-for="rec in filteredRecordings" :key="rec.id">
                                <TableCell class="font-medium">{{ rec.id }}</TableCell>
                                <TableCell><p class="truncate max-w-xs">{{ rec.file_name }}</p></TableCell>
                                <TableCell>{{ formatSize(rec.file_size) }}</TableCell>
                                <TableCell>{{ rec.phone_number }}</TableCell>
                                <TableCell>
                                    <Badge :variant="statusVariant(rec.status)"
                                        v-tippy="rec.status == 'failed' ? rec.transcribe_error : ''">
                                        {{ statusLabel(rec.status) }}
                                    </Badge>
                                </TableCell>
                                <TableCell>
                                    <div class="flex justify-center mr-5 items-center">
                                        <div v-if="rec.synced"
                                            class="text-white font-medium bg-green-500 w-fit p-1 rounded-full shadow-[0px_0px_42px_0px_rgba(0,201,80,1)]">
                                            <Check class="w-3 h-3" />
                                        </div>
                                        <div v-else
                                            class="text-white font-medium bg-red-500 w-fit p-1 rounded-full">
                                            <X class="w-3 h-3" />
                                        </div>
                                    </div>
                                </TableCell>
                                <TableCell class="text-muted-foreground">{{ rec.created_at }}</TableCell>
                                <TableCell>
                                    <div class="flex items-center space-x-2">
                                        <div v-if="!rec.file_path" class="flex justify-start items-center">
                                            <button @click="toggleAudio(rec.id)" v-if="playingId !== rec.id"
                                                v-tippy="'Porneste inregistrarea'">
                                                <Play class="w-4" />
                                                <span class="sr-only">Pornește înregistrarea</span>
                                            </button>
                                            <button v-else @click="toggleAudio(rec.id)"
                                                v-tippy="'Opreste inregistrarea'">
                                                <Square class="w-4" />
                                                <span class="sr-only">Oprește înregistrarea</span>
                                            </button>
                                        </div>
                                        <div v-else>-</div>

                                        <div class="flex justify-start items-center">
                                            <Dialog>
                                                <DialogTrigger as-child>
                                                    <Button :disabled="!rec.transcris" variant="ghost" size="sm"
                                                        v-tippy="'Vezi transcrierea'"
                                                        :class="rec.transcris ? 'text-destructive hover:bg-destructive/10 hover:text-destructive' : 'text-muted-foreground'">
                                                        <ScrollText class="h-4 w-4" />
                                                    </Button>
                                                </DialogTrigger>

                                                <DialogContent class="max-w-2xl">
                                                    <DialogTitle>
                                                        Transcriere apel
                                                        <span class="font-semibold text-blue-500">{{ rec.phone_number }}</span> |
                                                        <span class="font-semibold text-blue-500">
                                                            {{ rec.created_at }}
                                                        </span>
                                                    </DialogTitle>

                                                    <DialogDescription class="transcript-scroll max-h-[60vh] overflow-y-auto pr-3">
                                                        <div class="space-y-2 text-sm">
                                                            <div 
                                                                v-for="seg in parseSegments(rec.segments)" 
                                                                :key="seg.id"
                                                                :data-seg-id="seg.id"
                                                                :data-rec-id="rec.id"
                                                                class="flex gap-3 p-2.5 rounded-md transition-all duration-200"
                                                                :class="{
                                                                    'bg-accent border-l-4 border-yellow-500': isActiveSegment(seg, rec.id),
                                                                    'hover:bg-accent/50': !isActiveSegment(seg, rec.id)
                                                                }"
                                                            >
                                                                <span 
                                                                    class="font-semibold shrink-0 min-w-[100px]"
                                                                    :class="{
                                                                        'text-red-500': seg.speaker === 'Operator',
                                                                        'text-foreground': seg.speaker === 'Client',
                                                                        'text-muted-foreground': seg.speaker === 'Necunoscut'
                                                                    }"
                                                                >
                                                                    [{{ seg.speaker }}]:
                                                                </span>
                                                                <span class="text-foreground leading-relaxed">{{ seg.text.trim() }}</span>
                                                            </div>

                                                            <div v-if="!parseSegments(rec.segments).length" class="text-muted-foreground py-4 text-center">
                                                                Nu există segmente.
                                                            </div>
                                                        </div>
                                                    </DialogDescription>

                                                    <DialogFooter class="gap-2 flex justify-between items-center">
                                                        <div class="flex items-center gap-3">
                                                            <Button v-if="!rec.file_path" variant="outline" size="icon"
                                                                @click="toggleAudio(rec.id)">
                                                                <Play v-if="playingId !== rec.id" class="w-4 h-4" />
                                                                <Square v-else class="w-4 h-4" />
                                                            </Button>
                                                            <a :href="`/descarca-audio/${rec.id}`" :download="rec.file_name"
                                                                v-tippy="'Descarca audio'" class="btn-download">
                                                                <Download class="w-4 h-4 text-blue-500" />
                                                            </a>
                                                            <Button variant="outline" size="icon"
                                                                @click="downloadTranscript(rec)"
                                                                v-tippy="'Descarca transcript .txt'">
                                                                <Download class="w-4 h-4" />
                                                            </Button>
                                                        </div>

                                                        <DialogClose as-child>
                                                            <Button variant="secondary"
                                                                class="bg-destructive text-white px-3 py-1 rounded-sm text-sm font-semibold cursor-pointer hover:bg-destructive/90 ml-auto">
                                                                Ieși
                                                            </Button>
                                                        </DialogClose>
                                                    </DialogFooter>
                                                </DialogContent>
                                            </Dialog>
                                        </div>

                                        <a :href="`/descarca-audio/${rec.id}`" :download="rec.file_name"
                                            v-tippy="'Descarca'" class="btn-download">
                                            <Download class="w-4 h-4 text-blue-500" />
                                        </a>
                                    </div>
                                </TableCell>
                            </TableRow>
                            <TableRow v-if="filteredRecordings.length === 0">
                                <TableCell colspan="8" class="h-24 text-center text-muted-foreground">
                                    Nu există înregistrări.
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                </CardContent>
            </Card>

            <div v-if="recordings.last_page > 1"
                class="flex flex-col sm:flex-row items-center justify-between gap-3 border-t px-4 py-3">
                <p class="text-sm text-muted-foreground">
                    Pagina {{ recordings.current_page }} din {{ recordings.last_page }}
                    ({{ recordings.total }} total)
                </p>
                <div class="flex flex-wrap gap-1">
                    <Button variant="outline" size="sm" :disabled="recordings.current_page === 1"
                        @click="goToPage(recordings.current_page - 1)">
                        Anterior
                    </Button>
                    <Button v-for="link in recordings.links.slice(1, -1)" :key="link.label"
                        :variant="link.active ? 'default' : 'outline'" size="sm" :disabled="!link.url"
                        @click="link.url && goToPage(parseInt(link.label))">
                        {{ link.label }}
                    </Button>
                    <Button variant="outline" size="sm" :disabled="recordings.current_page === recordings.last_page"
                        @click="goToPage(recordings.current_page + 1)">
                        Următor
                    </Button>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { Badge } from '@/components/ui/badge';
import { Input } from '@/components/ui/input';
import { Card, CardContent } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { Check, Square, Play, ScrollText, Download, X } from '@lucide/vue';
import Spinner from '@/components/ui/spinner/Spinner.vue';
import Dialog from '@/components/ui/dialog/Dialog.vue';
import DialogClose from '@/components/ui/dialog/DialogClose.vue';
import DialogContent from '@/components/ui/dialog/DialogContent.vue';
import DialogDescription from '@/components/ui/dialog/DialogDescription.vue';
import DialogFooter from '@/components/ui/dialog/DialogFooter.vue';
import DialogTitle from '@/components/ui/dialog/DialogTitle.vue';
import DialogTrigger from '@/components/ui/dialog/DialogTrigger.vue';
import moment from 'moment';

export default {
    name: 'RecordingsIndex',

    components: {
        Table,
        TableBody,
        TableCell,
        TableHead,
        TableHeader,
        TableRow,
        Badge,
        Input,
        Card,
        CardContent,
        Check,
        Spinner,
        Play,
        Square,
        ScrollText,
        Dialog,
        DialogClose,
        DialogContent,
        DialogDescription,
        DialogFooter,
        DialogTitle,
        DialogTrigger,
        Button,
        Download,
        X
    },

    props: {
        recordings: {
            type: Object,
            required: true,
            default: () => ({
                data: [],
                links: [],
                current_page: 1,
                last_page: 1,
                total: 0,
            }),
        },
        stats: {
            type: Object,
            required: true,
            default: () => ({
                total: 0,
                transcribed: 0,
                pending: 0,
            }),
        },
    },

    data() {
        return {
            search: '',
            playingId: null,
            audio: null,
            currentTime: 0,
            lastScrolledSegId: null,
        };
    },

    computed: {
        recordingsList() {
            return this.recordings.data ?? [];
        },

        filteredRecordings() {
            if (!this.search) {
                return this.recordingsList;
            }
            const q = this.search.toLowerCase();
            return this.recordingsList.filter((rec) =>
                rec.file_name.toLowerCase().includes(q) ||
                (rec.text && rec.text.toLowerCase().includes(q)) ||
                (rec.phone_number && rec.phone_number.includes(q))
            );
        },
    },

    watch: {
        currentTime() {
            this.scrollToActiveSegment();
        },
    },

    methods: {
        parseSegments(segments) {
            if (!segments) return [];
            try {
                return typeof segments === 'string' ? JSON.parse(segments) : segments;
            } catch (e) {
                console.error('Eroare la parsare segments:', e);
                return [];
            }
        },

        isActiveSegment(seg, recId) {
            if (this.playingId !== recId || !this.audio) return false;
            return this.currentTime >= seg.start && this.currentTime < seg.end;
        },

        scrollToActiveSegment() {
            if (!this.playingId) return;

            const rec = this.recordingsList.find(r => r.id === this.playingId);
            if (!rec) return;

            const segments = this.parseSegments(rec.segments);
            const active = segments.find(seg => this.isActiveSegment(seg, this.playingId));

            if (!active || active.id === this.lastScrolledSegId) return;

            this.$nextTick(() => {
                const el = document.querySelector(`[data-seg-id="${active.id}"][data-rec-id="${this.playingId}"]`);
                if (el) {
                    el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    this.lastScrolledSegId = active.id;
                }
            });
        },

        downloadTranscript(rec) {
            const segments = this.parseSegments(rec.segments);
            if (!segments.length) return;

            const content = segments.map(seg => {
                const speaker = seg.speaker || 'Necunoscut';
                const text = (seg.text || '').trim();
                return `[${speaker}]: ${text}`;
            }).join('\n\n');

            const blob = new Blob([content], { type: 'text/plain;charset=utf-8' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `transcript_${rec.phone_number || rec.id}_${rec.created_at}.txt`;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
        },

        formatSize(bytes) {
            if (!bytes) return '0 B';
            const units = ['B', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(1024));
            return (bytes / Math.pow(1024, i)).toFixed(1) + ' ' + units[i];
        },

        toggleAudio(recordingId) {
            if (this.playingId === recordingId) {
                this.stopAudio();
                return;
            }

            if (this.audio) {
                this.stopAudio();
            }

            const url = `/recordings/${recordingId}/audio`;
            this.audio = new Audio(url);
            this.playingId = recordingId;
            this.currentTime = 0;
            this.lastScrolledSegId = null;

            this.audio.addEventListener('timeupdate', () => {
                this.currentTime = this.audio.currentTime;
            });

            this.audio.play().catch((err) => {
                console.error('Redarea a eșuat:', err);
                this.stopAudio();
            });

            this.audio.addEventListener('ended', () => {
                this.stopAudio();
            });
        },

        stopAudio() {
            if (this.audio) {
                this.audio.pause();
                this.audio.currentTime = 0;
                this.audio = null;
            }
            this.playingId = null;
            this.currentTime = 0;
            this.lastScrolledSegId = null;
        },

        statusLabel(status) {
            const labels = {
                uploaded: 'Incarcat',
                transcribed: 'Transcris',
                failed: 'Eroare',
            };
            return labels[status] || status;
        },

        statusVariant(status) {
            const variants = {
                uploaded: 'secondary',
                transcribed: 'default',
                failed: 'destructive',
            };
            return variants[status] || 'outline';
        },

        goToPage(page) {
            if (page < 1 || page > this.recordings.last_page) return;
            this.$inertia.get('/recordings', { page }, {
                preserveState: true,
                preserveScroll: true,
                only: ['recordings'],
            });
        },
    },

    created() {
        this.moment = moment;
    },
};
</script>

<style scoped>
.transcript-scroll::-webkit-scrollbar {
    width: 6px;
}

.transcript-scroll::-webkit-scrollbar-track {
    background: hsl(var(--muted));
    border-radius: 9999px;
}

.transcript-scroll::-webkit-scrollbar-thumb {
    background: hsl(var(--muted-foreground) / 0.4);
    border-radius: 9999px;
}

.transcript-scroll::-webkit-scrollbar-thumb:hover {
    background: hsl(var(--muted-foreground) / 0.6);
}
</style>
```
