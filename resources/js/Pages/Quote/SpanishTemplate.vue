<script setup>
import { computed, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { ElNotification } from 'element-plus';
import axios from 'axios';
import AppLayout from '@/Layouts/AppLayout.vue';
import StatusBadge from '@/Components/MyComponents/StatusBadge.vue';
import SignatureModal from '@/Components/MyComponents/SignatureModal.vue';
import { formatDate, formatDateTime, formatMoney } from '@/utils/format';

const props = defineProps({
    quote: { type: Object, required: true },
});

const selectedIds = ref(props.quote.products.map((item) => item.id));
const signatureError = ref(false);
const acceptModal = ref(false);
const processing = ref(false);
const modalError = ref(null);

const rejectModal = ref(false);
const rejectionReason = ref('');
const rejectProcessing = ref(false);
const rejectError = ref(null);

const currency = computed(() => props.quote.currency ?? 'MXN');
const isPending = computed(() => props.quote.can_respond);
const showApprovedTotal = computed(() => props.quote.is_accepted);

const selectedProducts = computed(() => props.quote.products.filter((item) => selectedIds.value.includes(item.id)));

const selectedSubtotal = computed(() => selectedProducts.value.reduce((total, item) => total + item.line_total, 0));
const selectedTotal = computed(() => selectedSubtotal.value + props.quote.totals.freight + props.quote.totals.tooling);

const allSelected = computed(() => selectedIds.value.length === props.quote.products.length);

const toggleProduct = (id) => {
    if (!isPending.value) {
        return;
    }

    selectedIds.value = selectedIds.value.includes(id)
        ? selectedIds.value.filter((item) => item !== id)
        : [...selectedIds.value, id];
};

const toggleAll = () => {
    selectedIds.value = allSelected.value ? [] : props.quote.products.map((item) => item.id);
};

const openAccept = () => {
    if (!selectedIds.value.length) {
        ElNotification({ title: 'Selecciona productos', message: 'Debes elegir al menos un producto para autorizar.', type: 'warning' });
        return;
    }

    modalError.value = null;
    acceptModal.value = true;
};

const submitAccept = async ({ file, signatureId, approvedIds }) => {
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
        await axios.post(route('quotes.acepted', props.quote.id), formData, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });

        ElNotification({ title: 'Cotización aceptada', message: `${props.quote.folio} quedó autorizada.`, type: 'success' });
        acceptModal.value = false;
        router.reload({ preserveScroll: true });
    } catch (error) {
        modalError.value = error.response?.data?.message
            || Object.values(error.response?.data?.errors ?? {})?.[0]?.[0]
            || 'No se pudo autorizar la cotización.';
    } finally {
        processing.value = false;
    }
};

const submitReject = async () => {
    rejectProcessing.value = true;
    rejectError.value = null;

    try {
        await axios.put(route('quotes.reject', props.quote.id), {
            rejection_reason: rejectionReason.value,
        });

        ElNotification({ title: 'Cotización rechazada', message: props.quote.folio, type: 'info' });
        rejectModal.value = false;
        router.reload({ preserveScroll: true });
    } catch (error) {
        rejectError.value = error.response?.data?.message
            || Object.values(error.response?.data?.errors ?? {})?.[0]?.[0]
            || 'Indica un motivo de al menos 5 caracteres.';
    } finally {
        rejectProcessing.value = false;
    }
};

const print = () => window.print();
</script>

<template>
    <AppLayout :title="quote.folio">
        <div class="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
            <!-- barra de acciones -->
            <div class="no-print flex flex-col gap-3 rounded-3xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-white/[0.07] dark:bg-white/[0.03] sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3">
                    <Link
                        :href="route('quotes.index')"
                        class="grid h-10 w-10 place-items-center rounded-xl border border-slate-200 text-slate-500 transition hover:text-slate-900 dark:border-white/10 dark:text-slate-400 dark:hover:text-white"
                        aria-label="Volver"
                    >
                        <i class="fa-solid fa-arrow-left"></i>
                    </Link>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="text-sm font-black tracking-tight text-slate-900 dark:text-white">{{ quote.folio }}</p>
                            <StatusBadge :status="quote.status" size="sm" />
                        </div>
                        <p class="mt-0.5 text-[11px] text-slate-400">
                            {{ formatDateTime(quote.authorized_at) }} · {{ quote.products.length }} producto(s)
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        class="inline-flex items-center gap-2 rounded-xl border border-slate-200 px-3 py-2 text-[11px] font-bold text-slate-600 transition hover:bg-slate-50 dark:border-white/10 dark:text-slate-300 dark:hover:bg-white/5"
                        @click="print"
                    >
                        <i class="fa-solid fa-print"></i>
                        Imprimir / PDF
                    </button>

                    <template v-if="isPending">
                        <button
                            type="button"
                            class="inline-flex items-center gap-2 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-[11px] font-bold text-rose-600 transition hover:bg-rose-100 dark:border-rose-400/20 dark:bg-rose-400/10 dark:text-rose-300"
                            @click="rejectModal = true"
                        >
                            <i class="fa-solid fa-xmark"></i>
                            Rechazar
                        </button>
                        <button
                            type="button"
                            class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-emerald-600 to-emerald-700 px-4 py-2 text-[11px] font-bold text-white shadow-md shadow-emerald-600/20 transition hover:brightness-110"
                            @click="openAccept"
                        >
                            <i class="fa-solid fa-signature"></i>
                            Firmar y aceptar
                        </button>
                    </template>

                    <span v-else-if="quote.is_accepted" class="inline-flex items-center gap-2 rounded-xl bg-emerald-50 px-3 py-2 text-[11px] font-bold text-emerald-600 dark:bg-emerald-400/10 dark:text-emerald-300">
                        <i class="fa-solid fa-circle-check"></i>
                        Autorizada {{ quote.responded_at ? formatDate(quote.responded_at) : '' }}
                    </span>
                    <span v-else class="inline-flex items-center gap-2 rounded-xl bg-rose-50 px-3 py-2 text-[11px] font-bold text-rose-600 dark:bg-rose-400/10 dark:text-rose-300">
                        <i class="fa-solid fa-circle-xmark"></i>
                        Rechazada
                    </span>
                </div>
            </div>

            <div v-if="quote.is_rejected && quote.rejection_reason" class="no-print mt-4 rounded-2xl border border-rose-200 bg-rose-50 px-5 py-3 text-xs text-rose-700 dark:border-rose-400/20 dark:bg-rose-400/10 dark:text-rose-300">
                <b>Motivo del rechazo:</b> {{ quote.rejection_reason }}
            </div>

            <!-- aviso pronto pago -->
            <div
                v-if="quote.has_early_payment_discount"
                class="no-print mt-4 flex flex-col gap-3 rounded-2xl border border-emerald-200 bg-gradient-to-r from-emerald-50 to-teal-50 px-5 py-4 dark:border-emerald-400/20 dark:from-emerald-400/10 dark:to-teal-400/5 sm:flex-row sm:items-center sm:justify-between"
            >
                <div class="flex items-center gap-3">
                    <div class="grid h-10 w-10 place-items-center rounded-xl bg-emerald-500 text-white shadow-lg shadow-emerald-500/25">
                        <i class="fa-solid fa-fire-flame-curved"></i>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-emerald-800 dark:text-emerald-200">
                            {{ quote.early_paid_at ? 'Descuento por pronto pago aplicado' : `Ahorra ${quote.discount_percent}% pagando por adelantado` }}
                        </p>
                        <p class="text-[11px] text-emerald-700/60 dark:text-emerald-200/50">
                            Beneficio exclusivo sobre esta cotización.
                        </p>
                    </div>
                </div>
                <span class="text-2xl font-black text-emerald-600 dark:text-emerald-300">-{{ quote.discount_percent }}%</span>
            </div>

            <!-- documento -->
            <article class="quote-paper mt-5 overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-xl shadow-slate-900/[0.04] dark:border-white/[0.07] dark:bg-[#0f1422]">
                <div class="h-1.5 w-full bg-gradient-to-r from-[#d90537] via-[#ff6b88] to-[#0355b5]"></div>

                <div class="p-6 sm:p-9">
                    <header class="flex flex-col gap-6 border-b border-slate-100 pb-7 dark:border-white/[0.06] sm:flex-row sm:items-start sm:justify-between">
                        <div class="flex items-center gap-4">
                            <img src="@/../../public/images/logo.png" alt="Emblems 3D" class="h-12 w-auto" />
                        </div>
                        <div class="text-left sm:text-right">
                            <p class="text-[10px] font-bold uppercase tracking-[0.26em] text-slate-400">Cotización</p>
                            <p class="mt-1 text-xl font-black tracking-tight text-slate-900 dark:text-white">{{ quote.folio }}</p>
                            <p class="mt-1 text-[11px] text-slate-400">Guadalajara, Jalisco · {{ formatDate(quote.created_at) }}</p>
                            <p v-if="quote.version > 1" class="text-[11px] text-slate-400">Versión {{ quote.version }}</p>
                        </div>
                    </header>

                    <section class="mt-6 grid gap-5 sm:grid-cols-2">
                        <div class="rounded-2xl bg-slate-50 p-5 dark:bg-white/[0.03]">
                            <p class="text-[9px] font-bold uppercase tracking-[0.2em] text-slate-400">Cliente</p>
                            <p class="mt-1.5 text-sm font-extrabold text-slate-900 dark:text-white">{{ quote.branch?.name ?? '—' }}</p>
                            <p v-if="quote.branch?.client_number" class="text-[11px] text-slate-400">Cliente {{ quote.branch.client_number }}</p>
                            <p class="mt-3 text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">
                                <span class="font-semibold">Atención:</span> {{ quote.receiver || '—' }}
                                <span v-if="quote.department"> · {{ quote.department }}</span>
                            </p>
                        </div>

                        <div class="rounded-2xl bg-slate-50 p-5 dark:bg-white/[0.03]">
                            <p class="text-[9px] font-bold uppercase tracking-[0.2em] text-slate-400">Asesor comercial</p>
                            <p class="mt-1.5 text-sm font-extrabold text-slate-900 dark:text-white">{{ quote.seller?.name ?? 'Emblems 3D' }}</p>
                            <p v-if="quote.seller?.email" class="text-[11px] text-slate-400">{{ quote.seller.email }}</p>
                            <p class="mt-3 text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">
                                Por medio de la presente reciba un cordial saludo y la cotización solicitada, con base en las condiciones del producto a aplicar.
                            </p>
                        </div>
                    </section>

                    <!-- tabla -->
                    <section class="mt-7">
                        <div class="mb-2 flex items-center justify-between">
                            <p class="text-[10px] font-bold uppercase tracking-[0.22em] text-slate-400">Detalle de productos</p>
                            <button
                                v-if="isPending"
                                type="button"
                                class="text-[11px] font-bold text-[#0355b5] hover:underline dark:text-sky-400"
                                @click="toggleAll"
                            >
                                {{ allSelected ? 'Quitar todos' : 'Seleccionar todos' }}
                            </button>
                        </div>

                        <div class="overflow-x-auto rounded-2xl border border-slate-200 dark:border-white/[0.08]">
                            <table class="min-w-full text-left text-[11px]">
                                <thead class="bg-slate-50 text-[9px] uppercase tracking-wider text-slate-400 dark:bg-white/[0.04]">
                                    <tr>
                                        <th v-if="isPending" class="w-10 px-3 py-3"></th>
                                        <th class="px-3 py-3 font-bold">Concepto</th>
                                        <th class="px-3 py-3 font-bold">Notas</th>
                                        <th class="px-3 py-3 text-right font-bold">P. unitario</th>
                                        <th class="px-3 py-3 text-right font-bold">Cantidad</th>
                                        <th class="px-3 py-3 text-right font-bold">Total</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-white/[0.05]">
                                    <tr
                                        v-for="item in quote.products"
                                        :key="item.id"
                                        class="transition"
                                        :class="selectedIds.includes(item.id) ? 'bg-emerald-50/40 dark:bg-emerald-400/[0.04]' : ''"
                                    >
                                        <td v-if="isPending" class="px-3 py-3">
                                            <input
                                                type="checkbox"
                                                class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                                :checked="selectedIds.includes(item.id)"
                                                @change="toggleProduct(item.id)"
                                            />
                                        </td>
                                        <td class="px-3 py-3">
                                            <p class="font-bold text-slate-800 dark:text-slate-100">{{ item.name }}</p>
                                            <p class="mt-0.5 text-[10px] text-slate-400">
                                                {{ item.code }}
                                                <span v-if="item.measure_unit"> · {{ item.measure_unit }}</span>
                                            </p>
                                            <span
                                                v-if="!isPending"
                                                class="mt-1 inline-flex rounded-full px-2 py-0.5 text-[9px] font-bold uppercase"
                                                :class="item.approval_status === 'Aprobado'
                                                    ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-400/10 dark:text-emerald-300'
                                                    : 'bg-slate-100 text-slate-500 dark:bg-white/10 dark:text-slate-300'"
                                            >
                                                {{ item.approval_status }}
                                            </span>
                                        </td>
                                        <td class="max-w-[220px] px-3 py-3 text-[10px] text-slate-500 dark:text-slate-400">{{ item.notes || '—' }}</td>
                                        <td class="whitespace-nowrap px-3 py-3 text-right font-semibold text-slate-700 dark:text-slate-200">{{ formatMoney(item.price, currency) }}</td>
                                        <td class="whitespace-nowrap px-3 py-3 text-right text-slate-600 dark:text-slate-300">{{ item.quantity }}</td>
                                        <td class="whitespace-nowrap px-3 py-3 text-right font-bold text-slate-900 dark:text-white">{{ formatMoney(item.line_total, currency) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <!-- totales -->
                    <section class="mt-6 grid gap-5 sm:grid-cols-2">
                        <div class="space-y-3">
                            <div v-if="quote.notes" class="rounded-2xl border border-slate-200 p-4 text-[11px] leading-relaxed text-slate-600 dark:border-white/10 dark:text-slate-300">
                                <p class="mb-1 text-[9px] font-bold uppercase tracking-[0.2em] text-slate-400">Notas</p>
                                {{ quote.notes }}
                            </div>

                            <div class="rounded-2xl border border-slate-200 p-4 text-[10px] leading-relaxed text-slate-500 dark:border-white/10 dark:text-slate-400">
                                <p class="mb-2 text-[9px] font-bold uppercase tracking-[0.2em] text-slate-400">Condiciones</p>
                                <ul class="space-y-1.5">
                                    <li><i class="fa-solid fa-check mr-1.5 text-emerald-500"></i>Precios antes de IVA.</li>
                                    <li><i class="fa-solid fa-check mr-1.5 text-emerald-500"></i>{{ quote.validity || 'Cotización válida por 21 días.' }}</li>
                                    <li><i class="fa-solid fa-check mr-1.5 text-emerald-500"></i>Entrega de primera producción: <b>{{ quote.first_production_days || 'por confirmar' }}</b>.</li>
                                    <li><i class="fa-solid fa-check mr-1.5 text-emerald-500"></i>Flete: <b>{{ quote.freight_option }}</b>.</li>
                                    <li v-if="quote.payment_terms_notice"><i class="fa-solid fa-check mr-1.5 text-emerald-500"></i>{{ quote.payment_terms_notice }}</li>
                                </ul>
                            </div>
                        </div>

                        <div class="rounded-2xl bg-slate-900 p-5 text-white dark:bg-white/[0.05]">
                            <dl class="space-y-2.5 text-[11px]">
                                <div class="flex items-center justify-between">
                                    <dt class="text-white/50">Subtotal seleccionado</dt>
                                    <dd class="font-semibold">{{ formatMoney(isPending ? selectedSubtotal : (showApprovedTotal ? quote.totals.approved_subtotal : quote.totals.subtotal), currency) }}</dd>
                                </div>
                                <div v-if="quote.totals.freight > 0" class="flex items-center justify-between">
                                    <dt class="text-white/50">Flete</dt>
                                    <dd class="font-semibold">
                                        <span :class="{ 'line-through opacity-40': quote.freight_cost_stroked }">{{ formatMoney(quote.totals.freight, currency) }}</span>
                                    </dd>
                                </div>
                                <div v-if="quote.totals.tooling > 0" class="flex items-center justify-between">
                                    <dt class="text-white/50">Herramental</dt>
                                    <dd class="font-semibold">
                                        <span :class="{ 'line-through opacity-40': quote.tooling_cost_stroked }">{{ formatMoney(quote.totals.tooling, currency) }}</span>
                                    </dd>
                                </div>
                                <div class="border-t border-white/10 pt-3">
                                    <div class="flex items-end justify-between">
                                        <dt class="text-[10px] font-bold uppercase tracking-[0.16em] text-white/50">Total sin IVA</dt>
                                        <dd class="text-2xl font-black">{{ formatMoney(isPending ? selectedTotal : (showApprovedTotal ? quote.totals.approved_total : quote.totals.total), currency) }}</dd>
                                    </div>
                                    <p class="mt-1 text-right text-[9px] text-white/30">IVA no incluido</p>
                                </div>
                            </dl>
                        </div>
                    </section>

                    <!-- imágenes -->
                    <section v-if="quote.products.some((item) => item.image && item.show_image)" class="mt-7">
                        <p class="mb-2 text-[10px] font-bold uppercase tracking-[0.22em] text-slate-400">Referencias visuales</p>
                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                            <figure
                                v-for="item in quote.products.filter((product) => product.image && product.show_image)"
                                :key="`img-${item.id}`"
                                class="overflow-hidden rounded-2xl border border-slate-200 bg-slate-50 dark:border-white/10 dark:bg-white/[0.03]"
                            >
                                <a :href="item.image" target="_blank" rel="noopener">
                                    <img :src="item.image" :alt="item.name" class="h-32 w-full object-contain p-2" loading="lazy" />
                                </a>
                                <figcaption class="truncate border-t border-slate-200 px-3 py-1.5 text-[9px] font-semibold text-slate-500 dark:border-white/10 dark:text-slate-400">
                                    {{ item.name }}
                                </figcaption>
                            </figure>
                        </div>
                    </section>

                    <!-- firma -->
                    <section class="mt-9 flex flex-col gap-6 border-t border-slate-100 pt-6 dark:border-white/[0.06] sm:flex-row sm:items-end sm:justify-between">
                        <div class="max-w-md text-[10px] leading-relaxed text-slate-500 dark:text-slate-400">
                            <p>
                                Sin más por el momento, quedamos a sus órdenes para cualquier duda o comentario.
                            </p>
                            <p class="mt-2">
                                Folio: <span class="font-bold text-slate-700 dark:text-slate-200">{{ quote.folio }}</span>
                            </p>
                        </div>

                        <div class="relative min-w-[260px] text-center">
                            <div class="flex h-24 items-end justify-center border-b border-slate-300 dark:border-white/20">
                                <img v-if="quote.signature_url && !signatureError" :src="quote.signature_url" alt="Firma del cliente" class="max-h-20 object-contain" @error="signatureError = true" />
                                <span v-else class="pb-2 text-[10px] text-slate-300">Pendiente de firma</span>
                            </div>
                            <p class="mt-2 text-[9px] uppercase tracking-[0.2em] text-slate-400">Firma de autorización</p>
                            <p v-if="quote.responded_at" class="text-[9px] text-slate-400">{{ formatDateTime(quote.responded_at) }}</p>
                        </div>
                    </section>

                    <footer class="mt-8 border-t border-slate-100 pt-5 text-[9px] leading-relaxed text-slate-400 dark:border-white/[0.06]">
                        <div class="grid gap-4 sm:grid-cols-3">
                            <p class="font-bold text-slate-500 dark:text-slate-300">Especialistas en emblemas de alta calidad.</p>
                            <div class="space-y-0.5">
                                <p><i class="fa-solid fa-mobile-screen mr-1.5"></i>333 46 46 485</p>
                                <p><i class="fa-solid fa-phone mr-1.5"></i>(33) 38 33 82 09</p>
                            </div>
                            <div class="space-y-0.5">
                                <p><i class="fa-solid fa-globe mr-1.5"></i>www.emblemas3d.com</p>
                                <p><i class="fa-regular fa-envelope mr-1.5"></i>j.sherman@emblemas3d.com</p>
                            </div>
                        </div>
                        <div class="mt-4 grid gap-2 rounded-xl bg-slate-50 p-3 text-[9px] text-slate-500 dark:bg-white/[0.03] dark:text-slate-400 sm:grid-cols-2">
                            <p><b class="text-slate-700 dark:text-slate-200">BANORTE M.N.</b> · Cuenta 1180403344 · CLABE 072 320 011804033446</p>
                            <p><b class="text-slate-700 dark:text-slate-200">BANORTE USD</b> · Cuenta 1181103856 · CLABE 072 320 011811038560</p>
                        </div>
                        <p class="mt-3">
                            No se aceptan pagos en efectivo. Todos los cheques deben usar el nombre de EMBLEMS 3D USA SA DE CV.
                        </p>
                    </footer>
                </div>
            </article>
        </div>

        <SignatureModal
            :show="acceptModal"
            title="Firmar cotización"
            :description="`Autoriza los productos seleccionados de ${quote.folio}.`"
            :products="quote.products"
            :initial-approved="selectedIds"
            :processing="processing"
            :error="modalError"
            :currency="currency"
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
                        <h2 class="text-base font-extrabold text-slate-900 dark:text-white">Rechazar cotización</h2>
                        <p class="mt-1 text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                            Indica el motivo para que tu asesor pueda ajustar la propuesta.
                        </p>

                        <div v-if="rejectError" class="mt-4 rounded-xl bg-rose-50 px-4 py-2.5 text-xs font-medium text-rose-600 dark:bg-rose-400/10 dark:text-rose-300">
                            {{ rejectError }}
                        </div>

                        <textarea
                            v-model="rejectionReason"
                            rows="4"
                            maxlength="500"
                            class="mt-4 w-full rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-xs leading-relaxed text-slate-700 outline-none transition focus:border-rose-300 focus:ring-4 focus:ring-rose-500/10 dark:border-white/10 dark:bg-white/[0.04] dark:text-white"
                            placeholder="Motivo del rechazo…"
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

<style scoped>
@media print {
    .no-print {
        display: none !important;
    }
    .quote-paper {
        border: none !important;
        box-shadow: none !important;
    }
    :global(body) {
        background: #fff !important;
    }
}
</style>
