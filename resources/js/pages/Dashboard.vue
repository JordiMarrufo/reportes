<script setup>
import { computed } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import { Activity, ShieldCheck, Wifi, Server, CircleAlert } from 'lucide-vue-next';

const props = defineProps({
    mode: { type: String, required: true },
    msuiteEnabled: { type: Boolean, required: true },
    bridgeConfigured: { type: Boolean, required: true },
});

const modeLabel = computed(() => props.mode === 'real' ? 'Conexión real' : 'Demostración');
const page = usePage();
const logout = useForm({});
</script>

<template>
    <main class="min-h-screen bg-slate-950 text-slate-100">
        <div class="mx-auto max-w-7xl px-5 py-8 sm:px-8">
            <header class="mb-10 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="text-sm font-medium text-cyan-400">BITEL · CENTRO DE OPERACIONES</p>
                    <h1 class="mt-2 text-3xl font-semibold tracking-tight">Panel de conexión</h1>
                    <p class="mt-2 text-slate-400">Supervisa el puente privado y gestiona solicitudes autorizadas.</p>
                </div>
                <div class="flex items-center gap-4">
                    <span class="text-sm text-slate-400">{{ page.props.auth.user?.name }}</span>
                    <button class="rounded-lg border border-slate-700 px-3 py-2 text-sm text-slate-300 hover:bg-slate-800" @click="logout.post('/logout')">Cerrar sesión</button>
                    <span class="rounded-full border border-cyan-800 bg-cyan-950/70 px-4 py-2 text-sm text-cyan-200">{{ modeLabel }}</span>
                </div>
            </header>

            <section class="grid gap-4 md:grid-cols-3" aria-label="Estado de conexión">
                <article class="rounded-2xl border border-slate-800 bg-slate-900 p-5">
                    <div class="flex items-center gap-3"><Server class="text-cyan-400" /><h2 class="font-medium">MSuite</h2></div>
                    <p class="mt-4 text-2xl font-semibold">{{ msuiteEnabled ? 'Habilitado' : 'Deshabilitado' }}</p>
                    <p class="mt-1 text-sm text-slate-400">La autenticación no confirma conectividad con Bitel.</p>
                </article>
                <article class="rounded-2xl border border-slate-800 bg-slate-900 p-5">
                    <div class="flex items-center gap-3"><Wifi class="text-cyan-400" /><h2 class="font-medium">Intermediario</h2></div>
                    <p class="mt-4 text-2xl font-semibold">{{ bridgeConfigured ? 'Configurado' : 'Sin configurar' }}</p>
                    <p class="mt-1 text-sm text-slate-400">El servicio propuesto no se instala ni se inicia desde Laravel.</p>
                </article>
                <article class="rounded-2xl border border-slate-800 bg-slate-900 p-5">
                    <div class="flex items-center gap-3"><Activity class="text-cyan-400" /><h2 class="font-medium">Bitel</h2></div>
                    <p class="mt-4 text-2xl font-semibold">{{ mode === 'real' ? 'No comprobado' : 'Modo demostración' }}</p>
                    <p class="mt-1 text-sm text-slate-400">No se muestran resultados simulados como datos reales.</p>
                </article>
            </section>

            <section class="mt-6 rounded-2xl border border-amber-900/70 bg-amber-950/30 p-5 text-amber-100">
                <div class="flex gap-3"><CircleAlert class="mt-0.5 shrink-0 text-amber-400" /><div>
                    <h2 class="font-medium">Integración pendiente de infraestructura</h2>
                    <p class="mt-1 text-sm text-amber-200/80">El intermediario REST (puerto propuesto 18080) debe ser instalado y autorizado por el administrador. Este panel no ejecuta comandos Docker.</p>
                </div></div>
            </section>

            <footer class="mt-10 flex items-center gap-2 text-sm text-slate-500"><ShieldCheck class="size-4" /> Solicitudes limitadas a sistemas autorizados y destinos configurados.</footer>
        </div>
    </main>
</template>
