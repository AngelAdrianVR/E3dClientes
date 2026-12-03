<script setup>
import { computed, ref, watch } from 'vue';
import axios from 'axios';
import SignatureCapture from '@/Components/MyComponents/SignatureCapture.vue';
import { formatMoney } from '@/utils/format';

const props = defineProps({
    show: { type: Boolean, default: false },
    title: { type: String, default: 'Firma de autorización' },
    description: {
        type: String,
        default: 'Revisa la información detenidamente. Al firmar confirmas tu autorización.',
    },
    products: { type: Array, default: () => [] },
    initialApproved: { type: Array, default: () => [] },
    processing: { type: Boolean, default: false },
    error: { type: String, default: null },
    currency: { type: String, default: 'MXN' },
});

const emit = defineEmits(['close', 'confirm']);

const mode = ref('draw');
const drawnFile = ref(null);
const uploadedFile = ref(null);
const uploadedPreview = ref(null);
const selectedSavedId = ref(null);
const savedSignatures = ref([]);
const loadingSaved = ref(false);
const saveForLater = ref(false);
const localError = ref(null);
const approved = ref([]);
const uploading = ref(false);

const effectiveFile = computed(() => drawnFile.value || uploadedFile.value);
const hasSignature = computed(() => Boolean(effectiveFile.value) || Boolean(selectedSavedId.value));

const allSelected = computed(() => props.products.length > 0 && approved.value.length === props.products.length);
const confirmLabel = computed(() => (props.processing ? 'Autorizando…' : 'Autorizar'));

const reset = () => {
    mode.value = 'draw';
    drawnFile.value = null;
    uploadedFile.value = null;

    if (uploadedPreview.value) {
        URL.revokeObjectURL(uploadedPreview.value);
    }

    uploadedPreview.value = null;
    selectedSavedId.value = null;
    localError.value = null;
    saveForLater.value = false;
    approved.value = props.initialApproved?.length
        ? [...props.initialApproved]
        : props.products.map((item) => item.id);
};

const fetchSignatures = async () => {
    loadingSaved.value = true;

    try {
        const { data } = await axios.get(route('signatures.get-signatures'));
        savedSignatures.value = data ?? [];
    } catch (error) {
        savedSignatures.value = [];
    } finally {
        loadingSaved.value = false;
    }
};

const onUpload = (event) => {
    const file = event.target.files?.[0];

    if (!file) {
        return;
    }

    if (uploadedPreview.value) {
        URL.revokeObjectURL(uploadedPreview.value);
    }

    uploadedFile.value = file;
    uploadedPreview.value = URL.createObjectURL(file);
    selectedSavedId.value = null;
};

const chooseSaved = (signature) => {
    selectedSavedId.value = signature.id;
    drawnFile.value = null;
    uploadedFile.value = null;
};

const removeSaved = async (signature) => {
    try {
        await axios.delete(route('signatures.delete-sign', signature.id));
        savedSignatures.value = savedSignatures.value.filter((item) => item.id !== signature.id);

        if (selectedSavedId.value === signature.id) {
            selectedSavedId.value = null;
        }
    } catch (error) {
        localError.value = 'No se pudo eliminar la firma guardada.';
    }
};

const toggleProduct = (id) => {
    approved.value = approved.value.includes(id)
        ? approved.value.filter((item) => item !== id)
        : [...approved.value, id];
};

const toggleAll = () => {
    approved.value = allSelected.value ? [] : props.products.map((item) => item.id);
};

const close = () => {
    if (props.processing) {
        return;
    }

    emit('close');
};

const confirm = async () => {
    localError.value = null;

    if (props.products.length > 0 && approved.value.length === 0) {
        localError.value = 'Selecciona al menos un producto para autorizar.';
        return;
    }

    if (!hasSignature.value) {
        localError.value = 'Agrega tu firma para continuar.';
        return;
    }

    let signatureId = selectedSavedId.value;

    if (effectiveFile.value && saveForLater.value) {
        uploading.value = true;

        try {
            const formData = new FormData();
            formData.append('firma', effectiveFile.value);
            const { data } = await axios.post(route('signatures.save-sign'), formData, {
                headers: { 'Content-Type': 'multipart/form-data' },
            });
            signatureId = data.id;
        } catch (error) {
            localError.value = 'No se pudo guardar tu firma. Intenta de nuevo.';
            uploading.value = false;
            return;
        }

        uploading.value = false;
    }

    emit('confirm', {
        file: signatureId ? null : effectiveFile.value,
        signatureId,
        approvedIds: approved.value,
    });
};

watch(() => props.show, (visible) => {
    if (visible) {
        reset();
        fetchSignatures();
    }
});
</script>

<template>
    <Teleport to="body">
        <transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0"
            leave-active-class="transition duration-150 ease-in"
            leave-to-class="opacity-0"
        >
            <div v-if="show" class="fixed inset-0 z-[70] flex items-end justify-center p-0 sm:items-center sm:p-6">
                <div class="absolute inset-0 bg-slate-950/65 backdrop-blur-sm" @click="close"></div>

                <transition
                    enter-active-class="transition duration-250 ease-out"
                    enter-from-class="opacity-0 translate-y-6 sm:scale-95"
                    leave-active-class="transition duration-150 ease-in"
                    leave-to-class="opacity-0 translate-y-4 sm:scale-95"
                >
                    <div
                        v-if="show"
                        class="relative flex max-h-[92vh] w-full max-w-2xl flex-col overflow-hidden rounded-t-[26px] bg-white shadow-2xl dark:bg-[#101626] sm:rounded-[26px]"
                    >
                        <header class="flex items-start gap-4 border-b border-slate-100 px-6 py-5 dark:border-white/[0.06]">
                            <div class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-gradient-to-br from-[#d90537] to-[#8c0324] text-white shadow-lg shadow-[#d90537]/25">
                                <i class="fa-solid fa-signature"></i>
                            </div>
                            <div class="min-w-0 flex-1">
                                <h2 class="text-base font-extrabold tracking-tight text-slate-900 dark:text-white">{{ title }}</h2>
                                <p class="mt-1 text-xs leading-relaxed text-slate-500 dark:text-slate-400">{{ description }}</p>
                            </div>
                            <button
                                type="button"
                                class="grid h-9 w-9 place-items-center rounded-xl text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-white/10 dark:hover:text-white"
                                aria-label="Cerrar"
                                @click="close"
                            >
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </header>

                        <div class="flex-1 space-y-5 overflow-y-auto px-6 py-5">
                            <div v-if="error || localError" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-700 dark:border-rose-400/20 dark:bg-rose-400/10 dark:text-rose-300">
                                <i class="fa-solid fa-circle-exclamation mr-1.5"></i>
                                {{ error || localError }}
                            </div>

                            <!-- selección de productos -->
                            <section v-if="products.length" class="rounded-2xl border border-slate-200 p-4 dark:border-white/10">
                                <div class="flex items-center justify-between gap-3">
                                    <div>
                                        <h3 class="text-xs font-bold text-slate-800 dark:text-white">Productos a autorizar</h3>
                                        <p class="mt-0.5 text-[11px] text-slate-400">Puedes autorizar solo los productos que necesitas.</p>
                                    </div>
                                    <button
                                        type="button"
                                        class="text-[11px] font-bold text-[#0355b5] hover:underline dark:text-sky-400"
                                        @click="toggleAll"
                                    >
                                        {{ allSelected ? 'Quitar todos' : 'Seleccionar todos' }}
                                    </button>
                                </div>

                                <div class="mt-3 max-h-44 space-y-1.5 overflow-y-auto pr-1">
                                    <label
                                        v-for="item in products"
                                        :key="item.id"
                                        class="flex cursor-pointer items-center gap-3 rounded-xl border px-3 py-2 transition"
                                        :class="approved.includes(item.id)
                                            ? 'border-emerald-200 bg-emerald-50/60 dark:border-emerald-400/20 dark:bg-emerald-400/5'
                                            : 'border-transparent hover:bg-slate-50 dark:hover:bg-white/5'"
                                    >
                                        <input
                                            type="checkbox"
                                            class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                            :checked="approved.includes(item.id)"
                                            @change="toggleProduct(item.id)"
                                        />
                                        <span class="min-w-0 flex-1">
                                            <span class="block truncate text-xs font-semibold text-slate-700 dark:text-slate-200">{{ item.name }}</span>
                                            <span class="block text-[10px] text-slate-400">
                                                {{ item.quantity }} × {{ formatMoney(item.price, currency) }}
                                            </span>
                                        </span>
                                        <span class="text-xs font-bold text-slate-700 dark:text-slate-200">
                                            {{ formatMoney(item.line_total, currency) }}
                                        </span>
                                    </label>
                                </div>
                            </section>

                            <!-- pestañas de firma -->
                            <div class="grid grid-cols-3 gap-1 rounded-xl bg-slate-100 p-1 dark:bg-white/[0.06]">
                                <button
                                    type="button"
                                    class="rounded-lg px-3 py-2 text-[11px] font-bold transition"
                                    :class="mode === 'draw' ? 'bg-white text-slate-900 shadow-sm dark:bg-white/10 dark:text-white' : 'text-slate-500 hover:text-slate-800 dark:text-slate-400'"
                                    @click="mode = 'draw'"
                                >
                                    <i class="fa-solid fa-pen mr-1.5"></i> Dibujar
                                </button>
                                <button
                                    type="button"
                                    class="rounded-lg px-3 py-2 text-[11px] font-bold transition"
                                    :class="mode === 'upload' ? 'bg-white text-slate-900 shadow-sm dark:bg-white/10 dark:text-white' : 'text-slate-500 hover:text-slate-800 dark:text-slate-400'"
                                    @click="mode = 'upload'"
                                >
                                    <i class="fa-solid fa-arrow-up-from-bracket mr-1.5"></i> Subir
                                </button>
                                <button
                                    type="button"
                                    class="rounded-lg px-3 py-2 text-[11px] font-bold transition"
                                    :class="mode === 'saved' ? 'bg-white text-slate-900 shadow-sm dark:bg-white/10 dark:text-white' : 'text-slate-500 hover:text-slate-800 dark:text-slate-400'"
                                    @click="mode = 'saved'"
                                >
                                    <i class="fa-solid fa-bookmark mr-1.5"></i> Guardadas
                                </button>
                            </div>

                            <div v-show="mode === 'draw'">
                                <SignatureCapture @change="drawnFile = $event" />
                            </div>

                            <div v-show="mode === 'upload'">
                                <label class="flex cursor-pointer flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed border-slate-200 bg-slate-50 px-4 py-8 text-center transition hover:border-[#d90537]/40 hover:bg-rose-50/40 dark:border-white/10 dark:bg-white/[0.03]">
                                    <i class="fa-regular fa-image text-2xl text-slate-300"></i>
                                    <span class="text-xs font-semibold text-slate-600 dark:text-slate-300">Selecciona una imagen de tu firma</span>
                                    <span class="text-[10px] text-slate-400">PNG o JPG · máximo 4 MB</span>
                                    <input type="file" accept="image/*" class="hidden" @change="onUpload" />
                                </label>

                                <div v-if="uploadedPreview" class="mt-3 rounded-xl border border-slate-200 bg-white p-2 dark:border-white/10">
                                    <img :src="uploadedPreview" alt="Firma seleccionada" class="mx-auto max-h-32 object-contain" />
                                </div>
                            </div>

                            <div v-show="mode === 'saved'" class="space-y-3">
                                <div v-if="loadingSaved" class="flex items-center justify-center gap-2 py-6 text-xs text-slate-400">
                                    <i class="fa-solid fa-circle-notch fa-spin"></i> Cargando firmas…
                                </div>

                                <p v-else-if="!savedSignatures.length" class="rounded-xl bg-slate-50 px-4 py-6 text-center text-xs text-slate-400 dark:bg-white/[0.03]">
                                    Aún no tienes firmas guardadas. Dibuja o sube una y marca “Guardar para futuras autorizaciones”.
                                </p>

                                <div v-else class="grid gap-2 sm:grid-cols-2">
                                    <div
                                        v-for="signature in savedSignatures"
                                        :key="signature.id"
                                        class="group relative cursor-pointer rounded-xl border p-2 transition"
                                        :class="selectedSavedId === signature.id
                                            ? 'border-emerald-400 bg-emerald-50 dark:border-emerald-400/40 dark:bg-emerald-400/10'
                                            : 'border-slate-200 hover:border-slate-300 dark:border-white/10 dark:hover:border-white/20'"
                                        @click="chooseSaved(signature)"
                                    >
                                        <img :src="signature.url" alt="Firma guardada" class="mx-auto h-16 object-contain" />
                                        <span
                                            v-if="selectedSavedId === signature.id"
                                            class="absolute right-2 top-2 grid h-5 w-5 place-items-center rounded-full bg-emerald-500 text-[9px] text-white"
                                        >
                                            <i class="fa-solid fa-check"></i>
                                        </span>
                                        <button
                                            type="button"
                                            class="absolute left-2 top-2 grid h-6 w-6 place-items-center rounded-full bg-white/90 text-[10px] text-rose-500 opacity-0 shadow transition group-hover:opacity-100"
                                            aria-label="Eliminar firma"
                                            @click.stop="removeSaved(signature)"
                                        >
                                            <i class="fa-solid fa-trash-can"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <label
                                v-if="effectiveFile"
                                class="flex cursor-pointer items-start gap-2 rounded-xl bg-slate-50 px-3 py-2.5 text-[11px] text-slate-500 dark:bg-white/[0.03] dark:text-slate-400"
                            >
                                <input v-model="saveForLater" type="checkbox" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-[#d90537] focus:ring-[#d90537]/40" />
                                Guardar esta firma para futuras autorizaciones
                            </label>
                        </div>

                        <footer class="flex items-center justify-end gap-2 border-t border-slate-100 px-6 py-4 dark:border-white/[0.06]">
                            <button
                                type="button"
                                class="rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50 dark:border-white/10 dark:text-slate-300 dark:hover:bg-white/5"
                                :disabled="processing"
                                @click="close"
                            >
                                Cancelar
                            </button>
                            <button
                                type="button"
                                class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-emerald-600 to-emerald-700 px-5 py-2.5 text-xs font-bold text-white shadow-lg shadow-emerald-600/20 transition hover:brightness-110 disabled:cursor-not-allowed disabled:opacity-60"
                                :disabled="processing || uploading"
                                @click="confirm"
                            >
                                <i v-if="processing || uploading" class="fa-solid fa-circle-notch fa-spin"></i>
                                <i v-else class="fa-solid fa-check"></i>
                                {{ confirmLabel }}
                            </button>
                        </footer>
                    </div>
                </transition>
            </div>
        </transition>
    </Teleport>
</template>
