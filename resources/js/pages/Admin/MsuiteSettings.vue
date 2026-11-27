<script setup>
import { onMounted, ref, watch } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import { CircleAlert, LoaderCircle, Moon, Save, Server, ShieldCheck, Sun, Wifi } from 'lucide-vue-next';

const props = defineProps({
    settings: { type: Object, required: true },
    systems: { type: Array, required: true },
    checks: { type: Array, required: true },
    lastSuccessful: { type: String, default: null },
});

const page = usePage();
const lightTheme = ref(false);
const form = useForm({
    connection_name: props.settings.connection_name,
    container_name: props.settings.container_name,
    container_ip: props.settings.container_ip || '',
    bridge_host: props.settings.bridge_host,
    bridge_port: props.settings.bridge_port,
    bridge_token: '',
    bitel_base_url: props.settings.bitel_base_url,
    connect_timeout: props.settings.connect_timeout,
    request_timeout: props.settings.request_timeout,
    max_retries: props.settings.max_retries,
    monitor_interval: props.settings.monitor_interval,
    enabled: props.settings.enabled,
    mode: props.settings.mode,
    verify_ssl: props.settings.verify_ssl,
});
const checkForm = useForm({ destination_id: props.systems[0]?.code || '' });

onMounted(() => {
    lightTheme.value = localStorage.getItem('bitel-theme') === 'light';
    document.documentElement.classList.toggle('theme-light', lightTheme.value);
});

watch(lightTheme, (isLight) => {
    document.documentElement.classList.toggle('theme-light', isLight);
    localStorage.setItem('bitel-theme', isLight ? 'light' : 'dark');
});

function save() {
    form.put('/admin/settings/msuite');
}

function check(component) {
    checkForm.post(`/admin/settings/msuite/check/${component}`, { preserveScroll: true });
}

function formatDate(value) {
    return new Intl.DateTimeFormat('es-PE', { dateStyle: 'short', timeStyle: 'medium', timeZone: 'America/Lima' }).format(new Date(value));
}

function latest(component) {
    return props.checks.find((check) => check.component === component);
}

function label(status) {
    return ({ connected: 'Conectado', disconnected: 'Desconectado', not_configured: 'Sin configurar', error: 'Error', timeout: 'Timeout', demo: 'Modo demostración' })[status] || 'Desconocido';
}

function detailStatus(key) {
    const check = latest('msuite');
    return check?.details?.response?.[key] || 'unknown';
}
</script>

<template>
    <main class="min-h-screen bg-slate-950 text-slate-100">
        <div class="mx-auto max-w-6xl px-5 py-8 sm:px-8">
            <header class="mb-7 flex flex-wrap items-start justify-between gap-4">
                <div>
                    <a href="/" class="text-sm text-cyan-300 hover:text-cyan-200">← Panel</a>
                    <h1 class="mt-3 text-3xl font-semibold">Configuración de conexión MSuite</h1>
                    <p class="mt-2 max-w-2xl text-sm text-slate-400">Laravel solo usa el intermediario local autorizado. No se ejecutan comandos Docker ni se cambia la configuración del contenedor.</p>
                </div>
                <div class="flex items-center gap-3"><button class="rounded-lg border border-slate-700 p-2 text-slate-300 hover:bg-slate-800" :aria-label="lightTheme ? 'Activar modo oscuro' : 'Activar modo claro'" @click="lightTheme = !lightTheme"><Sun v-if="!lightTheme" class="size-4" /><Moon v-else class="size-4" /></button><span class="rounded-full border border-amber-900 bg-amber-950/60 px-3 py-1.5 text-sm text-amber-200">{{ form.mode === 'mock' ? 'Modo demostración' : 'Modo real' }}</span></div>
            </header>

            <div v-if="page.props.flash?.notice" class="mb-5 rounded-lg border border-emerald-900 bg-emerald-950/50 p-3 text-sm text-emerald-200">{{ page.props.flash.notice }}</div>
            <div v-if="form.hasErrors" class="mb-5 rounded-lg border border-rose-900 bg-rose-950/40 p-4 text-sm text-rose-200">Revisa los campos marcados antes de guardar.</div>

            <form class="space-y-6" @submit.prevent="save">
                <section class="rounded-2xl border border-slate-800 bg-slate-900 p-5 sm:p-6">
                    <div class="mb-5 flex items-center gap-3"><Server class="text-cyan-300" /><div><h2 class="font-semibold">Conexión y modo</h2><p class="text-sm text-slate-400">La conexión real se mantiene apagada hasta configurar un puente autorizado.</p></div></div>
                    <div class="grid gap-4 md:grid-cols-2">
                        <label class="field">Nombre de conexión<input v-model="form.connection_name" class="control" maxlength="120" /><small v-if="form.errors.connection_name">{{ form.errors.connection_name }}</small></label>
                        <label class="field">Modo<select v-model="form.mode" class="control"><option value="mock">Demostración</option><option value="real">Real</option></select></label>
                        <label class="field">Nombre del contenedor<input v-model="form.container_name" class="control" /><small v-if="form.errors.container_name">{{ form.errors.container_name }}</small></label>
                        <label class="field">IP observada (informativa)<input v-model="form.container_ip" class="control" placeholder="Se deja vacía si cambia" /><small v-if="form.errors.container_ip">{{ form.errors.container_ip }}</small></label>
                        <label class="field">Host local del intermediario<input v-model="form.bridge_host" class="control" placeholder="http://127.0.0.1" /><small v-if="form.errors.bridge_host">{{ form.errors.bridge_host }}</small></label>
                        <label class="field">Puerto propuesto<input v-model.number="form.bridge_port" type="number" min="1" max="65535" class="control" /><small v-if="form.errors.bridge_port">{{ form.errors.bridge_port }}</small></label>
                        <label class="field md:col-span-2">Token del intermediario
                            <input v-model="form.bridge_token" type="password" autocomplete="new-password" class="control" :placeholder="settings.bridge_token_configured ? 'Token guardado; vacío conserva el actual' : 'No configurado'" />
                            <small v-if="form.errors.bridge_token">{{ form.errors.bridge_token }}</small>
                            <small v-else>El token se cifra en MariaDB y nunca se devuelve a la interfaz.</small>
                        </label>
                        <label class="field md:col-span-2">URL base autorizada de Bitel<input v-model="form.bitel_base_url" class="control" /><small v-if="form.errors.bitel_base_url">{{ form.errors.bitel_base_url }}</small><small v-else>Solo hosts y puertos Bitel permitidos están aceptados.</small></label>
                        <label class="flex items-center gap-3 text-sm"><input v-model="form.enabled" type="checkbox" class="rounded border-slate-600 bg-slate-950 text-cyan-500" /> Habilitar conexión MSuite</label>
                        <label class="flex items-center gap-3 text-sm"><input v-model="form.verify_ssl" type="checkbox" class="rounded border-slate-600 bg-slate-950 text-cyan-500" /> Validar certificados TLS</label>
                    </div>
                </section>

                <section class="rounded-2xl border border-slate-800 bg-slate-900 p-5 sm:p-6">
                    <div class="mb-5 flex items-center gap-3"><ShieldCheck class="text-cyan-300" /><div><h2 class="font-semibold">Límites y monitoreo</h2><p class="text-sm text-slate-400">Los reintentos se aplican únicamente a comprobaciones seguras, no a solicitudes de reportes.</p></div></div>
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <label class="field">Conexión (segundos)<input v-model.number="form.connect_timeout" type="number" min="1" max="30" class="control" /><small v-if="form.errors.connect_timeout">{{ form.errors.connect_timeout }}</small></label>
                        <label class="field">Respuesta (segundos)<input v-model.number="form.request_timeout" type="number" min="1" max="120" class="control" /><small v-if="form.errors.request_timeout">{{ form.errors.request_timeout }}</small></label>
                        <label class="field">Reintentos<input v-model.number="form.max_retries" type="number" min="0" max="5" class="control" /><small v-if="form.errors.max_retries">{{ form.errors.max_retries }}</small></label>
                        <label class="field">Monitoreo (minutos)<input v-model.number="form.monitor_interval" type="number" min="5" max="1440" class="control" /><small v-if="form.errors.monitor_interval">{{ form.errors.monitor_interval }}</small></label>
                    </div>
                </section>

                <div class="flex justify-end">
                    <button type="submit" :disabled="form.processing" class="inline-flex items-center gap-2 rounded-lg bg-cyan-400 px-5 py-2.5 font-semibold text-slate-950 hover:bg-cyan-300 disabled:opacity-60"><LoaderCircle v-if="form.processing" class="size-4 animate-spin" /><Save v-else class="size-4" />Guardar configuración</button>
                </div>
            </form>

            <section class="mt-10 rounded-2xl border border-slate-800 bg-slate-900 p-5 sm:p-6">
                <div class="mb-5 flex items-center gap-3"><Wifi class="text-cyan-300" /><div><h2 class="font-semibold">Pruebas de conectividad</h2><p class="text-sm text-slate-400">Cada estado se comprueba por separado; autenticación no implica conectividad con Bitel.</p></div></div>
                <div class="flex flex-wrap gap-3">
                    <button class="action" :disabled="checkForm.processing" @click="check('bridge')">Probar intermediario</button>
                    <button class="action" :disabled="checkForm.processing" @click="check('msuite')">Estado MSuite / gateway</button>
                    <select v-model="checkForm.destination_id" class="control min-w-56"><option v-for="system in systems" :key="system.code" :value="system.code">{{ system.name }}</option></select>
                    <button class="action" :disabled="checkForm.processing || !checkForm.destination_id" @click="check('bitel')">Probar acceso Bitel</button>
                </div>
                <div class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                    <article v-for="item in [
                        { label: 'Intermediario', value: latest('bridge')?.status || 'unknown' },
                        { label: 'Contenedor', value: detailStatus('container') },
                        { label: 'Autenticación MSuite', value: detailStatus('authentication') },
                        { label: 'Gateway', value: detailStatus('gateway') },
                        { label: 'Portal Bitel', value: latest('bitel')?.status || 'unknown' },
                    ]" :key="item.label" class="rounded-xl border border-slate-800 bg-slate-950 p-4">
                        <p class="text-xs text-slate-500">{{ item.label }}</p><p class="mt-2 font-medium">{{ label(item.value) }}</p>
                    </article>
                </div>
                <p class="mt-4 text-sm text-slate-400">Última conexión Bitel confirmada: <span class="text-slate-200">{{ lastSuccessful ? formatDate(lastSuccessful) : 'Sin conexión exitosa registrada' }}</span></p>
                <p v-if="checkForm.errors.destination_id" class="mt-2 text-sm text-rose-300">{{ checkForm.errors.destination_id }}</p>
                <div v-if="checkForm.processing" class="mt-4 flex items-center gap-2 text-sm text-slate-400"><LoaderCircle class="size-4 animate-spin" />Comprobando, el resultado no se presupone...</div>
            </section>

            <section class="mt-6 rounded-2xl border border-slate-800 bg-slate-900 p-5 sm:p-6">
                <div class="mb-5 flex items-center gap-3"><CircleAlert class="text-amber-300" /><div><h2 class="font-semibold">Historial de conexión</h2><p class="text-sm text-slate-400">Se guardan códigos y latencia, nunca tokens ni cuerpos de respuesta.</p></div></div>
                <div v-if="checks.length" class="overflow-x-auto">
                    <table class="w-full min-w-[760px] text-left text-sm">
                        <thead class="text-xs uppercase text-slate-500"><tr><th class="pb-3 pr-4">Fecha</th><th class="pb-3 pr-4">Componente</th><th class="pb-3 pr-4">Estado</th><th class="pb-3 pr-4">HTTP / ms</th><th class="pb-3 pr-4">Intentos</th><th class="pb-3 pr-4">Error</th><th class="pb-3">Detalle</th></tr></thead>
                        <tbody class="divide-y divide-slate-800">
                            <tr v-for="item in checks" :key="item.id" class="align-top"><td class="py-3 pr-4 text-slate-400">{{ formatDate(item.created_at) }}</td><td class="py-3 pr-4">{{ item.component }}</td><td class="py-3 pr-4">{{ label(item.status) }}</td><td class="py-3 pr-4 text-slate-400">{{ item.http_status ?? '—' }} / {{ item.duration_ms ?? '—' }}<small v-if="item.bridge_http_status && item.bridge_http_status !== item.http_status" class="block text-slate-500">Puente: {{ item.bridge_http_status }}</small></td><td class="py-3 pr-4">{{ item.attempts }}</td><td class="py-3 pr-4 font-mono text-rose-300">{{ item.error_code || '—' }}</td><td class="py-3 text-slate-400">{{ item.error_description || item.recommendation || '—' }}<p v-if="item.recommendation && item.error_description" class="mt-1 text-cyan-200">{{ item.recommendation }}</p></td></tr>
                        </tbody>
                    </table>
                </div>
                <p v-else class="text-sm text-slate-500">Aún no hay comprobaciones registradas.</p>
            </section>
        </div>
    </main>
</template>

<style scoped>
.field { display: flex; flex-direction: column; gap: .5rem; color: #cbd5e1; font-size: .875rem; font-weight: 500; }
.control { border: 1px solid #334155; border-radius: .5rem; background: #020617; padding: .625rem .75rem; color: #f1f5f9; outline: none; }
.control:focus { border-color: #06b6d4; box-shadow: 0 0 0 2px rgb(6 182 212 / 20%); }
.field small { color: #94a3b8; font-size: .75rem; font-weight: 400; }
.field small:has(+ small) { color: #fda4af; }
.action { border: 1px solid #334155; border-radius: .5rem; padding: .5rem .75rem; font-size: .875rem; }
.action:hover { border-color: #0e7490; background: #1e293b; }
.action:disabled { cursor: wait; opacity: .5; }
</style>
