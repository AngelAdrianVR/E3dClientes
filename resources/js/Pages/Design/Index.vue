<script setup>
import { computed, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { ElNotification } from 'element-plus';
import axios from 'axios';
import AppLayout from '@/Layouts/AppLayout.vue';
import StatusBadge from '@/Components/MyComponents/StatusBadge.vue';
import SignatureModal from '@/Components/MyComponents/SignatureModal.vue';
import { formatDate, formatDateTime } from '@/utils/format';

const props = defineProps({
    designs: { type: Array, default: () => [] },
    summary: { type: Object, default: () => ({ pending: 0, accepted: 0, rejected: 0 }) },
});

const filter = ref('all');
const search = ref('');

const filtered = computed(() => {
    const term = search.value.trim().toLowerCase();

    return props.designs.filter((design) => {
        const key = design.status.key;
        const matchesFilter = filter.value === 'all' || key === filter.value;
        const matchesSearch = !term
            || (design.product_name ?? '').toLowerCase().includes(term)
            || (design.order?.title ?? '').toLowerCase().includes(term)
            || (design.order?.category ?? '').toLowerCase().includes(term);

        return matchesFilter && matchesSearch;
    });
});

const filters = computed(() => [
    { key: 'all', label: 'Todos', count: props.designs.length },
    { key: 'pending', label: 'Por autorizar', count: props.summary.pending },
    { key: 'accepted', label: 'Autorizados', count: props.summary.accepted },
    { key: 'rejected', label: 'Rechazados', count: props.summary.rejected },
]);

const acceptModal = ref(false);
const activeDesign = ref(null);
const processing = ref(false);
const modalError = ref(null);

const rejectModal = ref(false);
const rejectDesign = ref(null);
const rejectionReason = ref('');
const rejectProcessing = ref(false);
const rejectError = ref(null);

const openAccept = (design) => {
    activeDesign.value = design;
    modalError.value = null;
    acceptModal.value = true;
};

const openReject = (design) => {
    rejectDesign.value = design;
    rejectionReason.value = '';
    rejectError.value = null;
    rejectModal.value = true;
};

const submitAccept = async ({ file, signatureId }) => {
    if (!activeDesign.value) {
        return;
    }

    processing.value = true;
    modalError.value = null;

    const formData = new FormData();
    formData.append('_method', 'put');

    if (file) {
        formData.append('signature', file);
    }

    if (signatureId) {
        formData.append('signature_id', signatureId);
    }

    try {
        await axios.post(route('designs.acepted', activeDesign.value.id), formData, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });

        ElNotification({ title: 'Diseño autorizado', message: activeDesign.value.product_name, type: 'success' });
        acceptModal.value = false;
        activeDesign.value = null;
        router.reload({ preserveScroll: true });
    } catch (error) {
        modalError.value = error.response?.data?.message
            || Object.values(error.response?.data?.errors ?? {})?.[0]?.[0]
            || 'No se pudo autorizar el diseño.';
    } finally {
        processing.value = false;
    }
};

const submitReject = async () => {
    if (!rejectDesign.value) {
        return;
    }

    rejectProcessing.value = true;
    rejectError.value = null;

    try {
        await axios.put(route('designs.reject', rejectDesign.value.id), {
            rejection_reason: rejectionReason.value,
        });

        ElNotification({ title: 'Diseño rechazado', message: rejectDesign.value.product_name, type: 'info' });
        rejectModal.value = false;
        rejectDesign.value = null;
        router.reload({ preserveScroll: true });
    } catch (error) {
        rejectError.value = error.response?.data?.message
            || Object.values(error.response?.data?.errors ?? {})?.[0]?.[0]
            || 'Indica un motivo de al menos 5 caracteres.';
    } finally {
        rejectProcessing.value = false;
    }
};
</script>

<template>
    <AppLayout title="Autorización de diseños">
        <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
            <div class="flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-[0.28em] text-[#0355b5] dark:text-sky-400">Formatos de autorización</p>
                    <h1 class="mt-2 text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white sm:text-3xl">
                        Diseños por autorizar
                    </h1>
                    <p class="mt-2 max-w-xl text-sm leading-relaxed text-slate-500 dark:text-slate-400">
                        Revisa colores, materiales y medidas antes de firmar. Una vez autorizado, el diseño pasa a producción.
                    </p>
                </div>

                <div class="grid grid-cols-3 gap-2 sm:gap-3">
                    <div class="rounded-2xl border border-amber-200/70 bg-amber-50 px-4 py-3 dark:border-amber-400/20 dark:bg-amber-400/10">
                        <p class="text-2xl font-black text-amber-600 dark:text-amber-300">{{ summary.pending }}</p>
                        <p class="text-[10px] font-bold uppercase tracking-wide text-amber-700/60 dark:text-amber-200/50">Pendientes</p>
                    </div>
                    <div class="rounded-2xl border border-emerald-200/70 bg-emerald-50 px-4 py-3 dark:border-emerald-400/20 dark:bg-emerald-400/10">
                        <p class="text-2xl font-black text-emerald-600 dark:text-emerald-300">{{ summary.accepted }}</p>
                        <p class="text-[10px] font-bold uppercase tracking-wide text-emerald-700/60 dark:text-emerald-200/50">Autorizados</p>
                    </div>
                    <div class="rounded-2xl border border-rose-200/70 bg-rose-50 px-4 py-3 dark:border-rose-400/20 dark:bg-rose-400/10">
                        <p class="text-2xl font-black text-rose-600 dark:text-rose-300">{{ summary.rejected }}</p>
                        <p class="text-[10px] font-bold uppercase tracking-wide text-rose-700/60 dark:text-rose-200/50">Rechazados</p>
                    </div>
                </div>
            </div>

            <div class="mt-7 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex flex-wrap gap-1.5 rounded-2xl bg-white p-1.5 shadow-sm ring-1 ring-slate-200/70 dark:bg-white/[0.04] dark:ring-white/[0.06]">
                    <button
                        v-for="item in filters"
                        :key="item.key"
                        type="button"
                        class="rounded-xl px-3.5 py-2 text-[11px] font-bold transition"
                        :class="filter === item.key
                            ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-900'
                            : 'text-slate-500 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-white/10'"
                        @click="filter = item.key"
                    >
                        {{ item.label }}
                        <span class="ml-1 opacity-60">{{ item.count }}</span>
                    </button>
                </div>

                <label class="relative block w-full sm:w-72">
                    <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-xs text-slate-400"></i>
                    <input
                        v-model="search"
                        type="search"
                        placeholder="Buscar diseño u orden…"
                        class="h-11 w-full rounded-2xl border border-slate-200 bg-white pl-10 pr-4 text-xs font-medium text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-[#0355b5]/40 focus:ring-4 focus:ring-[#0355b5]/10 dark:border-white/10 dark:bg-white/[0.04] dark:text-white"
                    />
                </label>
            </div>

            <div v-if="filtered.length" class="mt-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <article
                    v-for="design in filtered"
                    :key="design.id"
                    class="group flex flex-col overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-sm transition hover:-translate-y-0.5 hover:border-slate-300 hover:shadow-xl hover:shadow-slate-900/[0.06] dark:border-white/[0.07] dark:bg-white/[0.03] dark:hover:border-white/15"
                >
                    <div class="relative h-44 overflow-hidden bg-gradient-to-br from-slate-100 to-slate-50 dark:from-white/[0.06] dark:to-transparent">
                        <img
                            v-if="design.images.length"
                            :src="design.images[0].url"
                            :alt="design.product_name"
                            class="h-full w-full object-contain p-4 transition duration-500 group-hover:scale-[1.03]"
                            loading="lazy"
                        />
                        <div v-else class="grid h-full place-items-center text-slate-300">
                            <i class="fa-regular fa-image text-4xl"></i>
                        </div>
                        <div class="absolute left-3 top-3">
                            <StatusBadge :status="design.status" size="sm" />
                        </div>
                        <span class="absolute right-3 top-3 rounded-full bg-white/80 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wide text-slate-500 backdrop-blur dark:bg-black/40 dark:text-slate-300">
                            v{{ design.version }}
                        </span>
                    </div>

                    <div class="flex flex-1 flex-col p-5">
                        <div class="flex-1">
                            <p class="text-[9px] font-bold uppercase tracking-[0.2em] text-slate-400">
                                {{ design.order?.title || 'Orden de diseño' }}
                                <span v-if="design.order?.category"> · {{ design.order.category }}</span>
                            </p>
                            <Link :href="route('designs.show', design.id)" class="mt-1.5 block text-sm font-extrabold leading-snug text-slate-900 transition hover:text-[#0355b5] dark:text-white dark:hover:text-sky-400">
                                {{ design.product_name }}
                            </Link>
                            <p class="mt-1.5 line-clamp-2 text-[11px] leading-relaxed text-slate-400">
                                {{ design.order?.specifications || design.specifications || 'Sin especificaciones adicionales.' }}
                            </p>

                            <div class="mt-3 flex flex-wrap gap-1.5">
                                <span v-if="design.material" class="rounded-lg bg-slate-100 px-2 py-0.5 text-[9px] font-semibold text-slate-500 dark:bg-white/[0.06] dark:text-slate-300">{{ design.material }}</span>
                                <span v-if="design.dimensions" class="rounded-lg bg-slate-100 px-2 py-0.5 text-[9px] font-semibold text-slate-500 dark:bg-white/[0.06] dark:text-slate-300">{{ design.dimensions }}</span>
                                <span v-if="design.minimum_volume" class="rounded-lg bg-slate-100 px-2 py-0.5 text-[9px] font-semibold text-slate-500 dark:bg-white/[0.06] dark:text-slate-300">Min. {{ design.minimum_volume }} pzas</span>
                            </div>
                        </div>

                        <p class="mt-4 text-[10px] text-slate-400">
                            <i class="fa-regular fa-calendar mr-1"></i>{{ formatDate(design.created_at) }}
                            <span v-if="design.responded_at"> · respondido {{ formatDateTime(design.responded_at) }}</span>
                        </p>

                        <div class="mt-4 flex items-center gap-2">
                            <Link
                                :href="route('designs.show', design.id)"
                                class="flex-1 rounded-xl border border-slate-200 px-3 py-2 text-center text-[11px] font-bold text-slate-600 transition hover:border-slate-300 hover:text-slate-900 dark:border-white/10 dark:text-slate-300 dark:hover:text-white"
                            >
                                Revisar formato
                            </Link>

                            <template v-if="design.can_respond">
                                <button
                                    type="button"
                                    class="grid h-9 w-9 place-items-center rounded-xl bg-emerald-600 text-white transition hover:bg-emerald-700"
                                    aria-label="Autorizar diseño"
                                    @click="openAccept(design)"
                                >
                                    <i class="fa-solid fa-check text-xs"></i>
                                </button>
                                <button
                                    type="button"
                                    class="grid h-9 w-9 place-items-center rounded-xl border border-rose-200 bg-rose-50 text-rose-600 transition hover:bg-rose-100 dark:border-rose-400/20 dark:bg-rose-400/10 dark:text-rose-300"
                                    aria-label="Rechazar diseño"
                                    @click="openReject(design)"
                                >
                                    <i class="fa-solid fa-xmark text-xs"></i>
                                </button>
                            </template>
                        </div>
                    </div>
                </article>
            </div>

            <div v-else class="mt-10 rounded-3xl border border-dashed border-slate-300 bg-white/60 px-6 py-16 text-center dark:border-white/10 dark:bg-white/[0.02]">
                <div class="mx-auto grid h-16 w-16 place-items-center rounded-2xl bg-slate-100 text-2xl text-slate-300 dark:bg-white/[0.05]">
                    <i class="fa-regular fa-folder-open"></i>
                </div>
                <h3 class="mt-4 text-sm font-bold text-slate-700 dark:text-white">No hay formatos en esta categoría</h3>
                <p class="mx-auto mt-1 max-w-sm text-xs leading-relaxed text-slate-400">
                    Cuando el equipo de diseño genere un formato de autorización aparecerá aquí.
                </p>
            </div>
        </div>

        <SignatureModal
            :show="acceptModal"
            title="Autorizar diseño"
            :description="activeDesign ? `Confirma que revisaste ${activeDesign.product_name}.` : ''"
            :processing="processing"
            :error="modalError"
            @close="acceptModal = false"
            @confirm="submitAccept"
        />

        <Teleport to="body">
            <transition
                enter-active-class="transition duration-200 ease-out"
                enter-from-class="opacity-0"
                leave-active-class="transition duration-150 ease-in"
                leave-to-class="opacity-0"
            >
                <div v-if="rejectModal" class="fixed inset-0 z-[70] flex items-center justify-center p-4">
                    <div class="absolute inset-0 bg-slate-950/60 backdrop-blur-sm" @click="rejectModal = false"></div>
                    <div class="relative w-full max-w-lg rounded-3xl bg-white p-6 shadow-2xl dark:bg-[#101626]">
                        <h2 class="text-base font-extrabold text-slate-900 dark:text-white">Rechazar diseño</h2>
                        <p class="mt-1 text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                            Tu retroalimentación nos permite ajustar el diseño a tus necesidades.
                        </p>

                        <div v-if="rejectError" class="mt-4 rounded-xl bg-rose-50 px-4 py-2.5 text-xs font-medium text-rose-600 dark:bg-rose-400/10 dark:text-rose-300">
                            {{ rejectError }}
                        </div>

                        <textarea
                            v-model="rejectionReason"
                            rows="4"
                            maxlength="500"
                            class="mt-4 w-full rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-xs leading-relaxed text-slate-700 outline-none transition focus:border-rose-300 focus:ring-4 focus:ring-rose-500/10 dark:border-white/10 dark:bg-white/[0.04] dark:text-white"
                            placeholder="Ej. El color no es el correcto, el logotipo debe ser más grande…"
                        ></textarea>

                        <div class="mt-4 flex justify-end gap-2">
                            <button type="button" class="rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-600 dark:border-white/10 dark:text-slate-300" @click="rejectModal = false">
                                Cancelar
                            </button>
                            <button
                                type="button"
                                class="inline-flex items-center gap-2 rounded-xl bg-rose-600 px-5 py-2.5 text-xs font-bold text-white transition hover:bg-rose-700 disabled:opacity-60"
                                :disabled="rejectProcessing || rejectionReason.trim().length < 5"
                                @click="submitReject"
                            >
                                <i v-if="rejectProcessing" class="fa-solid fa-circle-notch fa-spin"></i>
                                Enviar rechazo
                            </button>
                        </div>
                    </div>
                </div>
            </transition>
        </Teleport>
    </AppLayout>
</template>
