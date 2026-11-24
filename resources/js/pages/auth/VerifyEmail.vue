
<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';

const form = useForm({});

const resendEmail = () => {
    form.post('/email/verification-notification');
};
</script>

<template>
    <div class="mx-auto mt-20 max-w-md space-y-5 text-center">
        <h1 class="text-2xl font-bold">
            Verifică adresa de email
        </h1>

        <p class="text-gray-500">
            Ți-am trimis un link de confirmare pe email.
            Verifică inboxul pentru a-ți activa contul.
        </p>

        <button
            type="button"
            @click="resendEmail"
            :disabled="form.processing"
            class="rounded-lg bg-blue-600 px-5 py-3 text-white"
        >
            Retrimite emailul
        </button>

        <p v-if="form.recentlySuccessful" class="text-green-600">
            Emailul a fost retrimis!
        </p>
    </div>
</template>
