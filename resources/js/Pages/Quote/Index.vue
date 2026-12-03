<script setup>
import { computed, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { ElNotification } from 'element-plus';
import axios from 'axios';
import AppLayout from '@/Layouts/AppLayout.vue';
import StatusBadge from '@/Components/MyComponents/StatusBadge.vue';
import SignatureModal from '@/Components/MyComponents/SignatureModal.vue';
import { formatDateTime, formatMoney, relativeTime } from '@/utils/format';

const props = defineProps({
    quotes: { type: Array, default: () => [] },
    summary: { type: Object, default: () => ({ pending: 0, accepted: 0, rejected: 0 }) },
});

const filter = ref('all');
const search = ref('');

const filteredQuotes = computed(() => {
    const term = search.value.trim().toLowerCase();

    return props.quotes.filter((quote) => {
        const matchesFilter = filter.value === 'all' || quote.status_key === filter.value;
        const matchesSearch = !term
            || quote.folio.toLowerCase().includes(term)
            || (quote.receiver ?? '').toLowerCase().includes(term)
            || quote.products.some((item) => (item.name ?? '').toLowerCase().includes(term));

        return matchesFilter && matchesSearch;
    });
});

const filters = computed(() => [
    { key: 'all', label: 'Todas', count: props.quotes.length },
    { key: 'pending', label: 'Por responder', count: props.summary.pending },
    { key: 'accepted', label: 'Aceptadas', count: props.summary.accepted },
    { key: 'rejected', label: 'Rechazadas', count: props.summary.rejected },
]);

const acceptModal = ref(false);
const activeQuote = ref(null);
const processing = ref(false);
const modalError = ref(null);

const rejectModal = ref(false);
const rejectQuote = ref(null);
const rejectionReason = ref('');
const rejectProcessing = ref(false);
const rejectError = ref(null);

const acceptedTotal = (quote) => formatMoney(quote.totals.approved_total, quote.currency);

const openAccept = (quote) => {
    activeQuote.value = quote;
    modalError.value = null;
    acceptModal.value = true;
};

const openReject = (quote) => {
    rejectQuote.value = quote;
    rejectionReason.value = '';
    rejectError.value = null;
    rejectModal.value = true;
};

const closeAccept = () => {
    if (processing.value) {
        return;
    }

    acceptModal.value = false;
    activeQuote.value = null;
};

const submitAccept = async ({ file, signatureId, approvedIds }) => {
    if (!activeQuote.value) {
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

    approvedIds.forEach((id) => formData.append('approved_products[]', id));

    try {
        await axios.post(route('quotes.acepted', activeQuote.value.id), formData, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });

        ElNotification({ title: 'Cotización aceptada', message: `${activeQuote.value.folio} quedó autorizada.`, type: 'success' });
        acceptModal.value = false;
        activeQuote.value = null;
        router.reload({ preserveScroll: true });
    } catch (error) {
        modalError.value = error.response?.data?.message
            || Object.values(error.response?.data?.errors ?? {})?.[0]?.[0]
            || 'No se pudo autorizar la cotización. Intenta de nuevo.';
    } finally {
        processing.value = false;
    }
};

const closeReject = () => {
    if (rejectProcessing.value) {
        return;
    }

    rejectModal.value = false;
    rejectQuote.value = null;
};

const submitReject = async () => {
    if (!rejectQuote.value) {
        return;
    }

    rejectProcessing.value = true;
    rejectError.value = null;

    try {
        await axios.put(route('quotes.reject', rejectQuote.value.id), {
            rejection_reason: rejectionReason.value,
        });

        ElNotification({ title: 'Cotización rechazada', message: rejectQuote.value.folio, type: 'info' });
        rejectModal.value = false;
        rejectQuote.value = null;
        router.reload({ preserveScroll: true });
    } catch (error) {
        rejectError.value = error.response?.data?.message
            || Object.values(error.response?.data?.errors ?? {})?.[0]?.[0]
            || 'Indica un motivo de rechazo de al menos 5 caracteres.';
    } finally {
        rejectProcessing.value = false;
    }
};
</script>

<template>
    <AppLayout title="Cotizaciones">
        <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
            <div class="flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-[0.28em] text-[#d90537]">Documentos comerciales</p>
                    <h1 class="mt-2 text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white sm:text-3xl">
                        Tus cotizaciones
                    </h1>
                    <p class="mt-2 max-w-xl text-sm leading-relaxed text-slate-500 dark:text-slate-400">
                        Revisa cada propuesta, selecciona los productos que necesitas y autoriza con tu firma digital.
                    </p>
                </div>

                <div class="grid grid-cols-3 gap-2 sm:gap-3">
                    <div class="rounded-2xl border border-amber-200/70 bg-amber-50 px-4 py-3 dark:border-amber-400/20 dark:bg-amber-400/10">
                        <p class="text-2xl font-black text-amber-600 dark:text-amber-300">{{ summary.pending }}</p>
                        <p class="text-[10px] font-bold uppercase tracking-wide text-amber-700/60 dark:text-amber-200/50">Pendientes</p>
                    </div>
                    <div class="rounded-2xl border border-emerald-200/70 bg-emerald-50 px-4 py-3 dark:border-emerald-400/20 dark:bg-emerald-400/10">
                        <p class="text-2xl font-black text-emerald-600 dark:text-emerald-300">{{ summary.accepted }}</p>
                        <p class="text-[10px] font-bold uppercase tracking-wide text-emerald-700/60 dark:text-emerald-200/50">Aceptadas</p>
                    </div>
                    <div class="rounded-2xl border border-rose-200/70 bg-rose-50 px-4 py-3 dark:border-rose-400/20 dark:bg-rose-400/10">
                        <p class="text-2xl font-black text-rose-600 dark:text-rose-300">{{ summary.rejected }}</p>
                        <p class="text-[10px] font-bold uppercase tracking-wide text-rose-700/60 dark:text-rose-200/50">Rechazadas</p>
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
                        placeholder="Buscar folio o producto…"
                        class="h-11 w-full rounded-2xl border border-slate-200 bg-white pl-10 pr-4 text-xs font-medium text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-[#0355b5]/40 focus:ring-4 focus:ring-[#0355b5]/10 dark:border-white/10 dark:bg-white/[0.04] dark:text-white"
                    />
                </label>
            </div>

            <div v-if="filteredQuotes.length" class="mt-5 grid gap-4">
                <article
                    v-for="quote in filteredQuotes"
                    :key="quote.id"
                    class="group relative overflow-hidden rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-slate-300 hover:shadow-xl hover:shadow-slate-900/[0.06] dark:border-white/[0.07] dark:bg-white/[0.03] dark:hover:border-white/15"
                >
                    <div class="pointer-events-none absolute -right-10 -top-12 h-36 w-36 rounded-full bg-gradient-to-br from-[#d90537]/10 to-[#0355b5]/10 blur-2xl"></div>

                    <div class="relative flex flex-col gap-5 lg:flex-row lg:items-center">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <Link
                                    :href="route('quotes.show', quote.id)"
                                    class="text-sm font-black tracking-tight text-slate-900 hover:text-[#d90537] dark:text-white dark:hover:text-[#ff5c7c]"
                                >
                                    {{ quote.folio }}
                                </Link>
                                <StatusBadge :status="quote.status" size="sm" />
                                <span v-if="quote.has_early_payment_discount" class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[9px] font-bold uppercase text-emerald-600 dark:bg-emerald-400/10 dark:text-emerald-300">
                                    <i class="fa-solid fa-fire-flame-curved"></i>
                                    {{ quote.discount_percent }}% pronto pago
                                </span>
                            </div>

                            <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-[11px] text-slate-400">
                                <span><i class="fa-regular fa-calendar mr-1"></i>{{ formatDateTime(quote.authorized_at) }}</span>
                                <span v-if="quote.receiver"><i class="fa-regular fa-user mr-1"></i>{{ quote.receiver }}</span>
                                <span><i class="fa-solid fa-box mr-1"></i>{{ quote.products_count }} producto(s)</span>
                                <span v-if="quote.responded_at"><i class="fa-solid fa-reply mr-1"></i>Respondida {{ relativeTime(quote.responded_at) }}</span>
                            </div>

                            <div class="mt-3 flex flex-wrap gap-1.5">
                                <span
                                    v-for="product in quote.products.slice(0, 3)"
                                    :key="product.id"
                                    class="max-w-[220px] truncate rounded-lg bg-slate-100 px-2.5 py-1 text-[10px] font-semibold text-slate-600 dark:bg-white/[0.06] dark:text-slate-300"
                                >
                                    {{ product.name }}
                                </span>
                                <span v-if="quote.products.length > 3" class="rounded-lg bg-slate-100 px-2.5 py-1 text-[10px] font-semibold text-slate-400 dark:bg-white/[0.06]">
                                    +{{ quote.products.length - 3 }} más
                                </span>
                            </div>
                        </div>

                        <div class="flex items-center gap-4 border-t border-slate-100 pt-4 dark:border-white/[0.06] lg:border-0 lg:pt-0">
                            <div class="text-right">
                                <p class="text-[9px] font-bold uppercase tracking-[0.18em] text-slate-400">
                                    {{ quote.is_accepted ? 'Total autorizado' : 'Total' }}
                                </p>
                                <p class="text-lg font-black tracking-tight text-slate-900 dark:text-white">
                                    {{ acceptedTotal(quote) }}
                                </p>
                                <p class="text-[9px] text-slate-400">IVA no incluido</p>
                            </div>

                            <div class="flex flex-wrap items-center justify-end gap-2">
                                <Link
                                    :href="route('quotes.show', quote.id)"
                                    class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-[11px] font-bold text-slate-600 transition hover:border-slate-300 hover:text-slate-900 dark:border-white/10 dark:bg-white/[0.04] dark:text-slate-300 dark:hover:text-white"
                                >
                                    Revisar
                                    <i class="fa-solid fa-arrow-up-right-from-square text-[9px]"></i>
                                </Link>

                                <template v-if="quote.can_respond">
                                    <button
                                        type="button"
                                        class="inline-flex items-center gap-1.5 rounded-xl bg-gradient-to-r from-emerald-600 to-emerald-700 px-3 py-2 text-[11px] font-bold text-white shadow-md shadow-emerald-600/20 transition hover:brightness-110"
                                        @click="openAccept(quote)"
                                    >
                                        <i class="fa-solid fa-check"></i>
                                        Aceptar
                                    </button>
                                    <button
                                        type="button"
                                        class="inline-flex items-center gap-1.5 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-[11px] font-bold text-rose-600 transition hover:bg-rose-100 dark:border-rose-400/20 dark:bg-rose-400/10 dark:text-rose-300"
                                        @click="openReject(quote)"
                                    >
                                        <i class="fa-solid fa-xmark"></i>
                                        Rechazar
                                    </button>
                                </template>
                            </div>
                        </div>
                    </div>

                    <div v-if="quote.is_rejected && quote.rejection_reason" class="mt-4 rounded-xl bg-rose-50 px-4 py-2.5 text-[11px] text-rose-600 dark:bg-rose-400/10 dark:text-rose-300">
                        <b>Motivo:</b> {{ quote.rejection_reason }}
                    </div>
                </article>
            </div>

            <div v-else class="mt-10 rounded-3xl border border-dashed border-slate-300 bg-white/60 px-6 py-16 text-center dark:border-white/10 dark:bg-white/[0.02]">
                <div class="mx-auto grid h-16 w-16 place-items-center rounded-2xl bg-slate-100 text-2xl text-slate-300 dark:bg-white/[0.05]">
                    <i class="fa-regular fa-folder-open"></i>
                </div>
                <h3 class="mt-4 text-sm font-bold text-slate-700 dark:text-white">No hay cotizaciones en esta categoría</h3>
                <p class="mx-auto mt-1 max-w-sm text-xs leading-relaxed text-slate-400">
                    Cuando tu asesor genere una cotización aparecerá aquí para que puedas revisarla y autorizarla.
                </p>
            </div>
        </div>

        <SignatureModal
            :show="acceptModal"
            title="Autorizar cotización"
            :description="activeQuote ? `Selecciona los productos que deseas autorizar de ${activeQuote.folio}.` : ''"
            :products="activeQuote?.products ?? []"
            :initial-approved="activeQuote?.products?.map((item) => item.id) ?? []"
            :processing="processing"
            :error="modalError"
            :currency="activeQuote?.currency ?? 'MXN'"
            @close="closeAccept"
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
                    <div class="absolute inset-0 bg-slate-950/60 backdrop-blur-sm" @click="closeReject"></div>
                    <div class="relative w-full max-w-lg rounded-3xl bg-white p-6 shadow-2xl dark:bg-[#101626]">
                        <div class="flex items-start gap-3">
                            <div class="grid h-11 w-11 place-items-center rounded-2xl bg-rose-50 text-rose-500 dark:bg-rose-400/10">
                                <i class="fa-solid fa-circle-xmark"></i>
                            </div>
                            <div class="flex-1">
                                <h2 class="text-base font-extrabold text-slate-900 dark:text-white">Rechazar cotización</h2>
                                <p class="mt-1 text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                                    Cuéntanos por qué no deseas continuar. Tu asesor dará seguimiento a los ajustes.
                                </p>
                            </div>
                            <button type="button" class="text-slate-400 hover:text-slate-700 dark:hover:text-white" @click="closeReject">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>

                        <div v-if="rejectError" class="mt-4 rounded-xl bg-rose-50 px-4 py-2.5 text-xs font-medium text-rose-600 dark:bg-rose-400/10 dark:text-rose-300">
                            {{ rejectError }}
                        </div>

                        <textarea
                            v-model="rejectionReason"
                            rows="4"
                            maxlength="500"
                            placeholder="Ej. El precio no coincide con lo acordado, requiero otro material…"
                            class="mt-4 w-full rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-xs leading-relaxed text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-rose-300 focus:ring-4 focus:ring-rose-500/10 dark:border-white/10 dark:bg-white/[0.04] dark:text-white"
                        ></textarea>

                        <div class="mt-4 flex justify-end gap-2">
                            <button type="button" class="rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-600 dark:border-white/10 dark:text-slate-300" @click="closeReject">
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
