<script setup>
import { useForm } from '@inertiajs/vue3';
import { LockKeyhole, ShieldCheck } from 'lucide-vue-next';

const form = useForm({ email: '', password: '', remember: false });

function submit() {
    form.post('/login');
}
</script>

<template>
    <main class="flex min-h-screen items-center justify-center bg-slate-950 px-4 py-12 text-slate-100">
        <section class="w-full max-w-md rounded-2xl border border-slate-800 bg-slate-900 p-8 shadow-2xl shadow-black/30">
            <div class="mb-8 flex items-center gap-3">
                <div class="rounded-xl bg-cyan-950 p-3 text-cyan-300"><ShieldCheck class="size-6" /></div>
                <div>
                    <p class="text-sm font-medium tracking-wide text-cyan-300">BITEL REPORTS</p>
                    <h1 class="mt-1 text-2xl font-semibold">Iniciar sesión</h1>
                </div>
            </div>

            <p class="mb-6 text-sm text-slate-400">Acceso solo para cuentas creadas por un administrador.</p>

            <form class="space-y-5" @submit.prevent="submit">
                <div>
                    <label for="email" class="mb-2 block text-sm font-medium">Correo electrónico</label>
                    <input id="email" v-model="form.email" type="email" autocomplete="username" required autofocus class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 outline-none focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20" />
                    <p v-if="form.errors.email" class="mt-2 text-sm text-rose-300">{{ form.errors.email }}</p>
                </div>

                <div>
                    <label for="password" class="mb-2 block text-sm font-medium">Contraseña</label>
                    <div class="relative">
                        <LockKeyhole class="pointer-events-none absolute left-3 top-3 size-4 text-slate-500" />
                        <input id="password" v-model="form.password" type="password" autocomplete="current-password" required class="w-full rounded-lg border border-slate-700 bg-slate-950 py-2.5 pl-10 pr-3 outline-none focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20" />
                    </div>
                </div>

                <label class="flex items-center gap-2 text-sm text-slate-400">
                    <input v-model="form.remember" type="checkbox" class="rounded border-slate-600 bg-slate-950 text-cyan-500 focus:ring-cyan-500" />
                    Mantener sesión iniciada
                </label>

                <p v-if="form.errors.password" class="text-sm text-rose-300">{{ form.errors.password }}</p>
                <button type="submit" :disabled="form.processing" class="w-full rounded-lg bg-cyan-500 px-4 py-2.5 font-semibold text-slate-950 transition hover:bg-cyan-400 disabled:cursor-wait disabled:opacity-60">
                    {{ form.processing ? 'Validando…' : 'Entrar' }}
                </button>
            </form>
        </section>
    </main>
</template>
