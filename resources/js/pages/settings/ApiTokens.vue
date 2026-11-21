<script setup lang="ts">
import { Form, Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import ApiTokenController from '@/actions/App/Http/Controllers/Settings/ApiTokenController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { index } from '@/routes/api-tokens';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Chei API',
                href: index(),
            },
        ],
    },
});

interface ApiToken {
    id: number;
    name: string;
    use_count: number;
    last_used_at: string | null;
    created_at: string;
}

defineProps<{
    tokens: ApiToken[];
    plainTextToken: string | null;
}>();

const copied = ref(false);
const copyFailed = ref(false);

function copyToken(token: string): void {
    copied.value = false;
    copyFailed.value = false;

    if (window.isSecureContext && navigator.clipboard?.writeText) {
        void navigator.clipboard.writeText(token).then(
            () => {
                copied.value = true;
            },
            () => {
                applyCopyResult(copyWithTextarea(token));
            },
        );

        return;
    }

    applyCopyResult(copyWithTextarea(token));
}

function applyCopyResult(ok: boolean): void {
    copied.value = ok;
    copyFailed.value = !ok;
}

function copyWithTextarea(value: string): boolean {
    const area = document.createElement('textarea');
    area.value = value;
    area.setAttribute('readonly', '');
    area.style.position = 'fixed';
    area.style.top = '0';
    area.style.left = '0';
    area.style.opacity = '0';
    document.body.appendChild(area);
    area.focus();
    area.select();
    area.setSelectionRange(0, value.length);

    let ok = false;

    try {
        ok = document.execCommand('copy');
    } catch {
        ok = false;
    }

    area.remove();

    return ok;
}

function revoke(id: number): void {
    router.delete(ApiTokenController.destroy.url(id), {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Chei API" />

    <h1 class="sr-only">Chei API</h1>

    <div class="max-w-4xl space-y-6">
        <Heading
            variant="small"
            title="Chei API"
            description="Generează chei pentru încărcarea înregistrărilor. Cheia se arată o singură dată. La fiecare cheie vezi de câte ori a fost folosită."
        />

        <div
            v-if="plainTextToken"
            class="space-y-3 rounded-xl border bg-card p-4 text-card-foreground"
        >
            <div>
                <p class="font-medium">Cheie nouă</p>
                <p class="text-sm text-muted-foreground">
                    Copiaz-o acum. După ce părăsești pagina nu o mai poți vedea.
                    Trimite-o ca
                    <span class="font-medium text-foreground">Authorization: Bearer</span>.
                </p>
            </div>
            <code
                class="block break-all rounded-md border bg-muted px-3 py-2 font-mono text-sm select-all"
            >
                {{ plainTextToken }}
            </code>
            <div class="flex items-center gap-3">
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    @click="copyToken(plainTextToken)"
                >
                    {{ copied ? 'Copiat' : 'Copiază' }}
                </Button>
                <p v-if="copyFailed" class="text-sm text-destructive">
                    Nu s-a putut copia. Selectează cheia de mai sus.
                </p>
            </div>
        </div>

        <Form
            v-bind="ApiTokenController.store.form()"
            reset-on-success
            class="flex flex-col gap-3 sm:flex-row sm:items-end"
            v-slot="{ errors, processing }"
        >
            <div class="grid w-full gap-2 sm:max-w-sm">
                <Label for="name">Nume</Label>
                <Input
                    id="name"
                    name="name"
                    required
                    maxlength="100"
                    placeholder="Telefon centrală"
                    autocomplete="off"
                />
                <InputError :message="errors.name" />
            </div>
            <Button :disabled="processing">Generează cheie</Button>
        </Form>

        <Card>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Nume</TableHead>
                            <TableHead class="w-[110px]">Folosiri</TableHead>
                            <TableHead class="w-[160px]">Ultima folosire</TableHead>
                            <TableHead class="w-[160px]">Creată</TableHead>
                            <TableHead class="w-[110px] text-right">Acțiuni</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="token in tokens" :key="token.id">
                            <TableCell class="font-medium">{{ token.name }}</TableCell>
                            <TableCell class="tabular-nums">{{ token.use_count }}</TableCell>
                            <TableCell class="text-muted-foreground">
                                {{ token.last_used_at ?? 'Niciodată' }}
                            </TableCell>
                            <TableCell class="text-muted-foreground">
                                {{ token.created_at }}
                            </TableCell>
                            <TableCell class="text-right">
                                <Dialog>
                                    <DialogTrigger as-child>
                                        <Button variant="ghost" size="sm" class="text-destructive">
                                            Revocă
                                        </Button>
                                    </DialogTrigger>
                                    <DialogContent>
                                        <DialogHeader>
                                            <DialogTitle>Revoci cheia „{{ token.name }}”?</DialogTitle>
                                            <DialogDescription>
                                                Dispozitivele care o folosesc nu vor mai putea
                                                încărca înregistrări.
                                            </DialogDescription>
                                        </DialogHeader>
                                        <DialogFooter>
                                            <DialogClose as-child>
                                                <Button variant="outline">Anulează</Button>
                                            </DialogClose>
                                            <Button
                                                variant="destructive"
                                                @click="revoke(token.id)"
                                            >
                                                Revocă
                                            </Button>
                                        </DialogFooter>
                                    </DialogContent>
                                </Dialog>
                            </TableCell>
                        </TableRow>
                        <TableRow v-if="tokens.length === 0">
                            <TableCell colspan="5" class="h-24 text-center text-muted-foreground">
                                Nu există chei API.
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>
    </div>
</template>
