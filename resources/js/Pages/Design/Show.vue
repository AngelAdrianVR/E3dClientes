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
    design_authorization: { type: Object, required: true },
});

const design = computed(() => props.design_authorization);
const selectedImage = ref(design.value.images?.[0]?.url ?? null);
const signatureError = ref(false);

const acceptModal = ref(false);
const processing = ref(false);
const modalError = ref(null);

const rejectModal = ref(false);
const rejectionReason = ref('');
const rejectProcessing = ref(false);
const rejectError = ref(null);

const toolingTotal = computed(() => (design.value.printing_tooling_cost ?? 0) + (design.value.injection_tooling_cost ?? 0));

const submitAccept = async ({ file, signatureId }) => {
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
        await axios.post(route('designs.acepted', design.value.id), formData, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });

        ElNotification({ title: 'Diseño autorizado', message: design.value.product_name, type: 'success' });
        acceptModal.value = false;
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
    rejectProcessing.value = true;
    rejectError.value = null;

    try {
        await axios.put(route('designs.reject', design.value.id), {
            rejection_reason: rejectionReason.value,
        });

        ElNotification({ title: 'Diseño rechazado', message: design.value.product_name, type: 'info' });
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
    <AppLayout :title="`Diseño · ${design.product_name}`">
        <div class="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
            <div class="no-print flex flex-col gap-3 rounded-3xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-white/[0.07] dark:bg-white/[0.03] sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3">
                    <Link
                        :href="route('designs.index')"
                        class="grid h-10 w-10 place-items-center rounded-xl border border-slate-200 text-slate-500 transition hover:text-slate-900 dark:border-white/10 dark:text-slate-400 dark:hover:text-white"
                        aria-label="Volver"
                    >
                        <i class="fa-solid fa-arrow-left"></i>
                    </Link>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="text-sm font-black tracking-tight text-slate-900 dark:text-white">Formato de autorización</p>
                            <StatusBadge :status="design.status" size="sm" />
                            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[9px] font-bold uppercase text-slate-500 dark:bg-white/10 dark:text-slate-300">v{{ design.version }}</span>
                        </div>
                        <p class="mt-0.5 text-[11px] text-slate-400">{{ design.order?.title }} · {{ formatDate(design.created_at) }}</p>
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

                    <template v-if="design.can_respond">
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
                            @click="acceptModal = true"
                        >
                            <i class="fa-solid fa-signature"></i>
                            Firmar y autorizar
                        </button>
                    </template>

                    <span v-else-if="design.is_accepted" class="inline-flex items-center gap-2 rounded-xl bg-emerald-50 px-3 py-2 text-[11px] font-bold text-emerald-600 dark:bg-emerald-400/10 dark:text-emerald-300">
                        <i class="fa-solid fa-circle-check"></i>
                        Autorizado {{ design.responded_at ? formatDate(design.responded_at) : '' }}
                    </span>
                    <span v-else class="inline-flex items-center gap-2 rounded-xl bg-rose-50 px-3 py-2 text-[11px] font-bold text-rose-600 dark:bg-rose-400/10 dark:text-rose-300">
                        <i class="fa-solid fa-circle-xmark"></i>
                        Rechazado
                    </span>
                </div>
            </div>

            <div v-if="!design.is_pending && design.rejection_reason" class="no-print mt-4 rounded-2xl border border-rose-200 bg-rose-50 px-5 py-3 text-xs text-rose-700 dark:border-rose-400/20 dark:bg-rose-400/10 dark:text-rose-300">
                <b>Motivo del rechazo:</b> {{ design.rejection_reason }}
            </div>

            <article class="quote-paper mt-5 overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-xl shadow-slate-900/[0.04] dark:border-white/[0.07] dark:bg-[#0f1422]">
                <div class="h-1.5 w-full bg-gradient-to-r from-[#0355b5] via-[#5b9bf8] to-[#d90537]"></div>

                <div class="p-6 sm:p-9">
                    <header class="flex flex-col gap-5 border-b border-slate-100 pb-6 dark:border-white/[0.06] sm:flex-row sm:items-start sm:justify-between">
                        <img src="@/../../public/images/logo.png" alt="Emblems 3D" class="h-11 w-auto" />
                        <div class="text-left sm:text-right">
                            <p class="text-[10px] font-bold uppercase tracking-[0.3em] text-slate-400">Autorización de diseño</p>
                            <p class="mt-1 text-lg font-black tracking-tight text-slate-900 dark:text-white">Versión {{ design.version }}</p>
                            <p class="mt-1 text-[11px] text-slate-400">{{ formatDateTime(design.created_at) }}</p>
                        </div>
                    </header>

                    <div class="mt-6 grid gap-6 lg:grid-cols-2">
                        <!-- galería -->
                        <div>
                            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-slate-50 dark:border-white/10 dark:bg-white/[0.03]">
                                <img
                                    v-if="selectedImage"
                                    :src="selectedImage"
                                    :alt="design.product_name"
                                    class="h-[340px] w-full object-contain p-4"
                                />
                                <div v-else class="grid h-[340px] place-items-center text-slate-300">
                                    <div class="text-center">
                                        <i class="fa-regular fa-image text-5xl"></i>
                                        <p class="mt-2 text-[11px] font-semibold">Sin imagen de referencia</p>
                                    </div>
                                </div>
                            </div>

                            <div v-if="design.images.length > 1" class="mt-3 flex gap-2 overflow-x-auto pb-1">
                                <button
                                    v-for="image in design.images"
                                    :key="image.id"
                                    type="button"
                                    class="h-16 w-16 shrink-0 overflow-hidden rounded-xl border-2 bg-white p-1 transition"
                                    :class="selectedImage === image.url ? 'border-[#0355b5]' : 'border-slate-200 hover:border-slate-300 dark:border-white/10'"
                                    @click="selectedImage = image.url"
                                >
                                    <img :src="image.url" :alt="image.name" class="h-full w-full object-contain" />
                                </button>
                            </div>

                            <div v-if="design.documents.length" class="mt-4 rounded-2xl border border-slate-200 p-3 dark:border-white/10">
                                <p class="mb-2 text-[9px] font-bold uppercase tracking-[0.2em] text-slate-400">Archivos adjuntos</p>
                                <a
                                    v-for="document in design.documents"
                                    :key="document.id"
                                    :href="document.url"
                                    target="_blank"
                                    rel="noopener"
                                    class="flex items-center gap-2 rounded-lg px-2 py-1.5 text-[11px] font-semibold text-[#0355b5] transition hover:bg-slate-50 dark:text-sky-400 dark:hover:bg-white/5"
                                >
                                    <i class="fa-regular fa-file-lines"></i>
                                    <span class="truncate">{{ document.file_name }}</span>
                                </a>
                            </div>
                        </div>

                        <!-- especificaciones -->
                        <div>
                            <p class="text-[9px] font-bold uppercase tracking-[0.24em] text-slate-400">Diseño</p>
                            <h1 class="mt-1.5 text-xl font-black leading-tight tracking-tight text-slate-900 dark:text-white">
                                {{ design.product_name }}
                            </h1>
                            <p v-if="design.order?.category" class="mt-1 text-[11px] font-semibold text-[#0355b5] dark:text-sky-400">
                                {{ design.order.category }} · {{ design.product_type }}
                            </p>

                            <dl class="mt-5 grid grid-cols-2 gap-x-4 gap-y-3 text-[11px]">
                                <div>
                                    <dt class="text-slate-400">Material</dt>
                                    <dd class="mt-0.5 font-semibold text-slate-800 dark:text-slate-100">{{ design.material || '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-slate-400">Color</dt>
                                    <dd class="mt-0.5 font-semibold text-slate-800 dark:text-slate-100">{{ design.color || '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-slate-400">Pantone</dt>
                                    <dd class="mt-0.5 flex items-center gap-2 font-semibold text-slate-800 dark:text-slate-100">
                                        <span v-if="design.pantone_color" class="h-3 w-3 rounded-full border border-slate-200" :style="{ backgroundColor: design.pantone_color }"></span>
                                        {{ design.pantone || '—' }}
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-slate-400">Dimensiones</dt>
                                    <dd class="mt-0.5 font-semibold text-slate-800 dark:text-slate-100">{{ design.dimensions || '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-slate-400">Volumen mínimo</dt>
                                    <dd class="mt-0.5 font-semibold text-slate-800 dark:text-slate-100">{{ design.minimum_volume ? `${design.minimum_volume} pzas` : '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-slate-400">Tiempo de entrega</dt>
                                    <dd class="mt-0.5 font-semibold text-slate-800 dark:text-slate-100">{{ design.delivery_time || '—' }}</dd>
                                </div>
                            </dl>

                            <div v-if="design.production_methods.length" class="mt-4">
                                <p class="text-[9px] font-bold uppercase tracking-[0.2em] text-slate-400">Técnicas de producción</p>
                                <div class="mt-1.5 flex flex-wrap gap-1.5">
                                    <span
                                        v-for="method in design.production_methods"
                                        :key="method"
                                        class="rounded-lg bg-[#0355b5]/10 px-2 py-1 text-[10px] font-bold text-[#0355b5] dark:bg-sky-400/10 dark:text-sky-300"
                                    >
                                        {{ method }}
                                    </span>
                                </div>
                            </div>

                            <div class="mt-5 rounded-2xl bg-slate-50 p-4 dark:bg-white/[0.03]">
                                <p class="text-[9px] font-bold uppercase tracking-[0.2em] text-slate-400">Inversión</p>
                                <div class="mt-2 space-y-1.5 text-[11px]">
                                    <div v-if="design.unit_price" class="flex items-center justify-between">
                                        <span class="text-slate-500 dark:text-slate-400">Precio unitario</span>
                                        <b class="text-slate-900 dark:text-white">{{ formatMoney(design.unit_price) }}</b>
                                    </div>
                                    <div v-if="design.printing_tooling_cost" class="flex items-center justify-between">
                                        <span class="text-slate-500 dark:text-slate-400">Herramental impresión</span>
                                        <b class="text-slate-900 dark:text-white">{{ formatMoney(design.printing_tooling_cost) }}</b>
                                    </div>
                                    <div v-if="design.injection_tooling_cost" class="flex items-center justify-between">
                                        <span class="text-slate-500 dark:text-slate-400">Herramental inyección</span>
                                        <b class="text-slate-900 dark:text-white">{{ formatMoney(design.injection_tooling_cost) }}</b>
                                    </div>
                                    <div v-if="design.freight_cost" class="flex items-center justify-between">
                                        <span class="text-slate-500 dark:text-slate-400">Flete</span>
                                        <b class="text-slate-900 dark:text-white">{{ formatMoney(design.freight_cost) }}</b>
                                    </div>
                                    <div v-if="toolingTotal > 0" class="flex items-center justify-between border-t border-slate-200 pt-1.5 dark:border-white/10">
                                        <span class="font-bold text-slate-600 dark:text-slate-300">Total herramental</span>
                                        <b class="text-sm font-black text-slate-900 dark:text-white">{{ formatMoney(toolingTotal) }}</b>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <section class="mt-7 grid gap-4 sm:grid-cols-2">
                        <div class="rounded-2xl border border-slate-200 p-4 text-[11px] leading-relaxed text-slate-600 dark:border-white/10 dark:text-slate-300">
                            <p class="mb-1.5 text-[9px] font-bold uppercase tracking-[0.2em] text-slate-400">Especificaciones</p>
                            {{ design.order?.specifications || design.specifications || 'Sin especificaciones adicionales.' }}
                        </div>
                        <div class="rounded-2xl border border-slate-200 p-4 text-[11px] leading-relaxed text-slate-600 dark:border-white/10 dark:text-slate-300">
                            <p class="mb-1.5 text-[9px] font-bold uppercase tracking-[0.2em] text-slate-400">Datos del cliente</p>
                            <p class="font-bold text-slate-800 dark:text-white">{{ design.contact?.name || design.branch?.name || '—' }}</p>
                            <p v-if="design.contact?.charge">{{ design.contact.charge }}</p>
                            <p v-if="design.contact?.email">{{ design.contact.email }}</p>
                            <p v-if="design.contact?.phone">{{ design.contact.phone }}</p>
                            <p class="mt-1.5 text-[10px] text-slate-400">Asesor: {{ design.seller?.name || '—' }}</p>
                        </div>
                    </section>

                    <section class="mt-6 rounded-2xl border border-amber-200 bg-amber-50/70 p-4 text-[10px] leading-relaxed text-amber-800 dark:border-amber-400/20 dark:bg-amber-400/5 dark:text-amber-200/80">
                        <p class="font-bold uppercase tracking-wide">Importante</p>
                        <p class="mt-1.5">
                            Se solicita una revisión cuidadosa del diseño, los colores y el texto. Una vez autorizado, cualquier omisión será responsabilidad de la persona que firme.
                        </p>
                        <p class="mt-1">
                            * Los logotipos y marcas mostrados tienen un propósito ilustrativo; los tonos de grabados e impresiones pueden variar según el producto o lote.
                        </p>
                    </section>

                    <section class="mt-8 flex flex-col gap-5 border-t border-slate-100 pt-6 dark:border-white/[0.06] sm:flex-row sm:items-end sm:justify-between">
                        <div class="text-[10px] text-slate-500 dark:text-slate-400">
                            <p>Formato generado por Emblems 3D.</p>
                            <p v-if="design.order?.title" class="mt-1">Orden: <b class="text-slate-700 dark:text-slate-200">{{ design.order.title }}</b></p>
                        </div>

                        <div class="relative min-w-[260px] text-center">
                            <div class="flex h-24 items-end justify-center border-b border-slate-300 dark:border-white/20">
                                <img v-if="design.signature_url && !signatureError" :src="design.signature_url" alt="Firma del cliente" class="max-h-20 object-contain" @error="signatureError = true" />
                                <span v-else class="pb-2 text-[10px] text-slate-300">Pendiente de firma</span>
                            </div>
                            <p class="mt-2 text-[9px] uppercase tracking-[0.2em] text-slate-400">{{ design.authorizer_name || 'Firma de autorización' }}</p>
                            <p v-if="design.responded_at" class="text-[9px] text-slate-400">{{ formatDateTime(design.responded_at) }}</p>
                        </div>
                    </section>
                </div>
            </article>
        </div>

        <SignatureModal
            :show="acceptModal"
            title="Autorizar diseño"
            :description="`Confirma que revisaste colores, material y medidas de ${design.product_name}.`"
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
                            Indica los ajustes necesarios para que el equipo de diseño los revise.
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
