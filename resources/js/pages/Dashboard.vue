<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import { Activity, CircleAlert, FileClock, FileCheck2, FileDown, FileX2, Moon, Server, ShieldCheck, Sun, Users, Wifi } from 'lucide-vue-next';

const props = defineProps({
    connections: { type: Object, required: true },
    mode: { type: String, required: true },
    msuiteEnabled: { type: Boolean, required: true },
    whatsapp: { type: Object, required: true },
    metrics: { type: Object, required: true },
    recent: { type: Array, required: true },
    alerts: { type: Array, required: true },
    authorizedSystems: { type: Number, required: true },
});

const page = usePage();
const logout = useForm({});
const lightTheme = ref(false);
const modeLabel = computed(() => props.mode === 'mock' ? 'Modo demostración' : (props.msuiteEnabled ? 'Conexión real' : 'Conexión deshabilitada'));

onMounted(() => {
    lightTheme.value = localStorage.getItem('bitel-theme') === 'light';
    document.documentElement.classList.toggle('theme-light', lightTheme.value);
});

watch(lightTheme, (isLight) => {
    document.documentElement.classList.toggle('theme-light', isLight);
    localStorage.setItem('bitel-theme', isLight ? 'light' : 'dark');
});

function statusLabel(status) {
    return ({ connected: 'Conectado', disconnected: 'Desconectado', not_configured: 'Sin configurar', error: 'Error', timeout: 'Timeout', demo: 'Demostración' })[status] || 'Desconocido';
}

function componentStatus(component, key) {
    return props.connections[component]?.details?.response?.[key] || 'unknown';
}

function formatDate(value) {
    if (!value) return 'Sin registro';
    return new Intl.DateTimeFormat('es-PE', { dateStyle: 'short', timeStyle: 'short', timeZone: 'America/Lima' }).format(new Date(value));
}
</script>

<template>
    <main class="min-h-screen bg-slate-950 text-slate-100">
        <div class="mx-auto max-w-7xl px-5 py-8 sm:px-8">
            <header class="mb-8 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="text-sm font-medium text-cyan-400">BITEL · CENTRO DE OPERACIONES</p>
                    <h1 class="mt-2 text-3xl font-semibold tracking-tight">Panel administrativo</h1>
                    <p class="mt-2 text-slate-400">Estados comprobados, solicitudes y actividad reciente.</p>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <span class="text-sm text-slate-400">{{ page.props.auth.user?.name }}</span>
                    <a href="/admin/settings/msuite" class="rounded-lg border border-slate-700 px-3 py-2 text-sm text-slate-300 hover:bg-slate-800">Configuración MSuite</a>
                    <button class="rounded-lg border border-slate-700 p-2 text-slate-300 hover:bg-slate-800" :aria-label="lightTheme ? 'Activar modo oscuro' : 'Activar modo claro'" @click="lightTheme = !lightTheme"><Sun v-if="!lightTheme" class="size-4" /><Moon v-else class="size-4" /></button>
                    <button class="rounded-lg border border-slate-700 px-3 py-2 text-sm text-slate-300 hover:bg-slate-800" @click="logout.post('/logout')">Cerrar sesión</button>
                </div>
            </header>

            <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5" aria-label="Estado de los servicios">
                <article class="rounded-2xl border border-slate-800 bg-slate-900 p-5"><div class="flex items-center gap-3"><Server class="text-cyan-400" /><h2 class="font-medium">Intermediario</h2></div><p class="mt-4 text-xl font-semibold">{{ statusLabel(connections.bridge?.status) }}</p><p class="mt-1 text-sm text-slate-400">{{ connections.bridge?.http_status ? `HTTP ${connections.bridge.http_status}` : 'Sin comprobación' }}</p></article>
                <article class="rounded-2xl border border-slate-800 bg-slate-900 p-5"><div class="flex items-center gap-3"><Wifi class="text-cyan-400" /><h2 class="font-medium">MSuite</h2></div><p class="mt-4 text-xl font-semibold">{{ statusLabel(connections.msuite?.details?.response?.msuite || connections.msuite?.status) }}</p><p class="mt-1 text-sm text-slate-400">Gateway: {{ statusLabel(componentStatus('msuite', 'gateway')) }}</p></article>
                <article class="rounded-2xl border border-slate-800 bg-slate-900 p-5"><div class="flex items-center gap-3"><Activity class="text-cyan-400" /><h2 class="font-medium">Bitel</h2></div><p class="mt-4 text-xl font-semibold">{{ statusLabel(connections.bitel?.status) }}</p><p class="mt-1 text-sm text-slate-400">Última conexión exitosa: {{ formatDate(connections.lastSuccessful) }}</p></article>
                <article class="rounded-2xl border border-slate-800 bg-slate-900 p-5"><div class="flex items-center gap-3"><ShieldCheck class="text-cyan-400" /><h2 class="font-medium">WhatsApp</h2></div><p class="mt-4 text-xl font-semibold">{{ statusLabel(whatsapp.status) }}</p><p class="mt-1 text-sm text-slate-400">La integración oficial aún no está configurada.</p></article>
                <article class="rounded-2xl border border-slate-800 bg-slate-900 p-5"><div class="flex items-center gap-3"><Server class="text-cyan-400" /><h2 class="font-medium">Sistemas permitidos</h2></div><p class="mt-4 text-xl font-semibold">{{ authorizedSystems }}</p><p class="mt-1 text-sm text-slate-400">Destinos activos en la lista autorizada.</p></article>
            </section>

            <section class="mt-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-5" aria-label="Resumen de reportes y usuarios">
                <article class="metric"><FileCheck2 class="text-emerald-400" /><p>Reportes generados</p><strong>{{ metrics.generated }}</strong></article>
                <article class="metric"><FileDown class="text-cyan-400" /><p>Reportes enviados</p><strong>{{ metrics.sent ?? 'Pendiente' }}</strong></article>
                <article class="metric"><FileClock class="text-amber-400" /><p>Reportes pendientes</p><strong>{{ metrics.pending }}</strong></article>
                <article class="metric"><FileX2 class="text-rose-400" /><p>Reportes fallidos</p><strong>{{ metrics.failed }}</strong></article>
                <article class="metric"><Users class="text-violet-400" /><p>Usuarios registrados</p><strong>{{ metrics.users }}</strong></article>
            </section>

            <section class="mt-5 grid gap-5 lg:grid-cols-2">
                <article class="rounded-2xl border border-slate-800 bg-slate-900 p-5">
                    <h2 class="mb-4 font-semibold">Actividad reciente</h2>
                    <div v-if="recent.length" class="divide-y divide-slate-800">
                        <div v-for="(item, index) in recent" :key="`${item.type}-${index}`" class="flex items-start justify-between gap-4 py-3"><div><p class="text-sm">{{ item.label }}</p><p v-if="item.error" class="mt-1 font-mono text-xs text-rose-300">{{ item.error }}</p><p v-if="item.http_status" class="mt-1 text-xs text-slate-500">HTTP {{ item.http_status }} · {{ item.duration_ms ?? '—' }} ms</p></div><time class="shrink-0 text-xs text-slate-500">{{ formatDate(item.created_at) }}</time></div>
                    </div>
                    <p v-else class="text-sm text-slate-500">Todavía no hay actividad registrada.</p>
                </article>
                <article class="rounded-2xl border border-slate-800 bg-slate-900 p-5">
                    <div class="mb-4 flex items-center gap-2"><CircleAlert class="size-5 text-amber-400" /><h2 class="font-semibold">Alertas y errores recientes</h2></div>
                    <div v-if="alerts.length" class="space-y-3"><div v-for="(alert, index) in alerts" :key="`${alert.code}-${index}`" class="rounded-xl border border-rose-950 bg-rose-950/30 p-3"><p class="font-mono text-sm text-rose-200">{{ alert.code }}</p><p class="mt-1 text-xs text-slate-400">{{ alert.component }} · {{ formatDate(alert.created_at) }}</p></div></div>
                    <p v-else class="text-sm text-slate-500">No hay errores registrados.</p>
                    <p class="mt-5 text-xs text-slate-500">{{ modeLabel }}. Los componentes sin comprobación se muestran como desconocidos.</p>
                </article>
            </section>

            <footer class="mt-8 flex items-center gap-2 text-sm text-slate-500"><ShieldCheck class="size-4" /> Las comprobaciones de conexión no consultan rutas fuera de la lista autorizada.</footer>
        </div>
    </main>
</template>

<style scoped>
.metric { display: flex; flex-direction: column; gap: .75rem; border: 1px solid #1e293b; border-radius: 1rem; background: #0f172a; padding: 1.25rem; }
.metric p { color: #94a3b8; font-size: .875rem; }
.metric strong { font-size: 1.5rem; line-height: 2rem; }
:global(html.theme-light) .metric { border-color: #cbd5e1; background: white; }
:global(html.theme-light) .metric p { color: #475569; }
</style>
