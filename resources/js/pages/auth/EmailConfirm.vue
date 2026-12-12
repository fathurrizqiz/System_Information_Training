<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps<{
    status?: string;
}>();

const form = useForm({
    email: '',
});

const sendResetLinkEmail = () => {
    form.post('/lupa-password', {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Reset Kata Sandi" />
    <div class="flex min-h-screen flex-col items-center justify-center bg-slate-900 px-4">
        <div class="w-full max-w-md rounded-lg bg-slate-800 p-8 shadow-lg">
            <h1 class="mb-4 text-center text-2xl font-bold text-white">
                Reset Kata Sandi
            </h1>
            <p class="mb-6 text-center text-sm text-slate-400">
                Masukkan email yang terdaftar untuk menerima tautan reset kata sandi.
            </p>

            <p v-if="props.status" class="mb-4 text-sm text-green-300" role="status">
                {{ props.status }}
            </p>

            <form class="space-y-4" @submit.prevent="sendResetLinkEmail">
                <div>
                    <label for="email" class="mb-1 block text-sm text-white">Email</label>
                    <input
                        id="email"
                        v-model="form.email"
                        type="email"
                        autocomplete="email"
                        required
                        autofocus
                        class="w-full rounded border border-slate-600 bg-slate-700 px-3 py-2 text-white"
                        placeholder="Masukkan email Anda"
                    />
                    <p v-if="form.errors.email" class="mt-1 text-sm text-red-300">
                        {{ form.errors.email }}
                    </p>
                </div>
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="w-full rounded bg-blue-600 px-4 py-2 font-semibold text-white hover:bg-blue-700 disabled:opacity-50"
                >
                    {{ form.processing ? 'Mengirim...' : 'Kirim Tautan Reset' }}
                </button>
            </form>

            <a href="/login" class="mt-6 block text-center text-sm text-blue-300 hover:underline">
                Kembali ke Login
            </a>
        </div>
    </div>
</template>