<script setup>
import { computed, ref } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import { ElNotification } from 'element-plus';
import AppLayout from '@/Layouts/AppLayout.vue';
import { formatMoney } from '@/utils/format';

const props = defineProps({
    product: { type: Object, required: true },
});

const activeImage = ref(props.product.main_image);
const modalOpen = ref(false);
const quantity = ref(props.product.min_quantity && props.product.min_quantity > 0 ? props.product.min_quantity : 100);

const form = useForm({
    notes: '',
    items: [],
});

const dimensions = computed(() => [
    { label: 'Largo', value: props.product.dimensions?.large },
    { label: 'Alto', value: props.product.dimensions?.height },
    { label: 'Ancho', value: props.product.dimensions?.width },
    { label: 'Diámetro', value: props.product.dimensions?.diameter },
].filter((item) => item.value));

const total = computed(() => (props.product.price ? props.product.price * (Number(quantity.value) || 0) : null));

const openModal = () => {
    form.clearErrors();
    modalOpen.value = true;
};

const submit = () => {
    form.items = [{ product_id: props.product.id, quantity: quantity.value }];

    form.post(route('quotes.store'), {
        preserveScroll: true,
        onSuccess: () => {
            modalOpen.value = false;
            ElNotification({ title: 'Solicitud enviada', message: 'Tu asesor revisará la cotización.', type: 'success' });
            form.reset();
        },
    });
};
</script>

<template>
    <AppLayout :title="product.name">
        <div class="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
            <div class="flex items-center gap-3">
                <Link
                    :href="route('catalog-product-company.index')"
                    class="grid h-10 w-10 place-items-center rounded-xl border border-slate-200 text-slate-500 transition hover:text-slate-900 dark:border-white/10 dark:text-slate-400 dark:hover:text-white"
                    aria-label="Volver"
                >
                    <i class="fa-solid fa-arrow-left"></i>
                </Link>
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-[0.24em] text-slate-400">Detalle del producto</p>
                    <p class="text-xs text-slate-400">{{ product.code }}</p>
                </div>
            </div>

            <div class="mt-5 grid gap-6 lg:grid-cols-2">
                <!-- galería -->
                <section>
                    <div class="overflow-hidden rounded-3xl border border-slate-200 bg-slate-50 p-6 dark:border-white/10 dark:bg-white/[0.03]">
                        <img v-if="activeImage" :src="activeImage" :alt="product.name" class="h-[360px] w-full object-contain" />
                        <div v-else class="grid h-[360px] place-items-center text-slate-200 dark:text-white/20">
                            <div class="text-center">
                                <i class="fa-regular fa-image text-5xl"></i>
                                <p class="mt-2 text-xs font-semibold">Sin imagen disponible</p>
                            </div>
                        </div>
                    </div>

                    <div v-if="product.images.length > 1" class="mt-3 flex gap-2 overflow-x-auto pb-1">
                        <button
                            v-for="image in product.images"
                            :key="image.id"
                            type="button"
                            class="h-16 w-16 shrink-0 overflow-hidden rounded-xl border-2 bg-white p-1 transition"
                            :class="activeImage === image.url ? 'border-[#0355b5]' : 'border-slate-200 hover:border-slate-300 dark:border-white/10'"
                            @click="activeImage = image.url"
                        >
                            <img :src="image.url" :alt="image.name" class="h-full w-full object-contain" />
                        </button>
                    </div>
                </section>

                <!-- info -->
                <section class="flex flex-col">
                    <div class="flex flex-wrap items-center gap-2">
                        <span v-if="product.brand" class="rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:bg-white/10 dark:text-slate-300">{{ product.brand }}</span>
                        <span v-if="product.family" class="rounded-full bg-sky-50 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-sky-600 dark:bg-sky-400/10 dark:text-sky-300">{{ product.family }}</span>
                    </div>

                    <h1 class="mt-3 text-2xl font-extrabold leading-tight tracking-tight text-slate-900 dark:text-white">{{ product.name }}</h1>

                    <p v-if="product.description" class="mt-3 text-sm leading-relaxed text-slate-500 dark:text-slate-400">
                        {{ product.description }}
                    </p>

                    <div class="mt-5 rounded-2xl bg-slate-900 p-5 text-white dark:bg-white/[0.06]">
                        <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-white/40">
                            {{ product.price_source === 'quote' ? 'Última cotización' : 'Precio unitario' }}
                        </p>
                        <p class="mt-1 text-3xl font-black tracking-tight">
                            {{ product.price ? formatMoney(product.price, product.currency) : 'Por cotizar' }}
                        </p>
                        <p class="mt-1 text-[10px] text-white/30">
                            {{ product.price_source === 'quote' ? 'Precio de referencia · solicita tu cotización actualizada' : 'Antes de IVA · Precio preferente de tu sucursal' }}
                        </p>
                    </div>

                    <div v-if="dimensions.length" class="mt-4 flex flex-wrap gap-2">
                        <span v-for="dimension in dimensions" :key="dimension.label" class="rounded-lg bg-slate-100 px-3 py-1.5 text-[10px] font-semibold text-slate-600 dark:bg-white/[0.06] dark:text-slate-300">
                            {{ dimension.label }}: {{ dimension.value }} {{ product.measure_unit }}
                        </span>
                    </div>

                    <dl class="mt-5 grid grid-cols-2 gap-x-4 gap-y-3 text-[11px]">
                        <div>
                            <dt class="text-slate-400">Unidad de medida</dt>
                            <dd class="mt-0.5 font-semibold text-slate-800 dark:text-slate-100">{{ product.measure_unit || '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-400">Material</dt>
                            <dd class="mt-0.5 font-semibold text-slate-800 dark:text-slate-100">{{ product.material || '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-400">Cantidad mínima</dt>
                            <dd class="mt-0.5 font-semibold text-slate-800 dark:text-slate-100">{{ product.min_quantity ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-400">Cantidad máxima</dt>
                            <dd class="mt-0.5 font-semibold text-slate-800 dark:text-slate-100">{{ product.max_quantity ?? 'Sin límite' }}</dd>
                        </div>
                    </dl>

                    <div class="mt-auto flex flex-wrap gap-2 pt-6">
                        <button
                            type="button"
                            class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-[#d90537] to-[#ab0128] px-5 py-3 text-xs font-bold text-white shadow-lg shadow-[#d90537]/20 transition hover:brightness-110"
                            @click="openModal"
                        >
                            <i class="fa-solid fa-file-signature"></i>
                            Solicitar cotización
                        </button>
                        <Link
                            :href="route('catalog-product-company.index')"
                            class="inline-flex items-center gap-2 rounded-xl border border-slate-200 px-4 py-3 text-xs font-bold text-slate-600 transition hover:bg-slate-50 dark:border-white/10 dark:text-slate-300 dark:hover:bg-white/5"
                        >
                            Seguir explorando
                        </Link>
                    </div>
                </section>
            </div>
        </div>

        <Teleport to="body">
            <transition
                enter-active-class="transition duration-200 ease-out"
                enter-from-class="opacity-0"
                leave-active-class="transition duration-150 ease-in"
                leave-to-class="opacity-0"
            >
                <div v-if="modalOpen" class="fixed inset-0 z-[70] flex items-center justify-center p-4">
                    <div class="absolute inset-0 bg-slate-950/60 backdrop-blur-sm" @click="modalOpen = false"></div>
                    <div class="relative w-full max-w-lg overflow-hidden rounded-3xl bg-white shadow-2xl dark:bg-[#101626]">
                        <div class="border-b border-slate-100 p-5 dark:border-white/[0.06]">
                            <p class="text-[9px] font-bold uppercase tracking-[0.2em] text-slate-400">Solicitar cotización</p>
                            <h2 class="mt-1 text-sm font-extrabold text-slate-900 dark:text-white">{{ product.name }}</h2>
                        </div>
                        <div class="space-y-4 p-5">
                            <div class="grid grid-cols-2 gap-3">
                                <div class="rounded-xl bg-slate-50 p-3 dark:bg-white/[0.04]">
                                    <p class="text-[9px] uppercase tracking-wide text-slate-400">Precio</p>
                                    <p class="mt-1 text-sm font-black text-slate-900 dark:text-white">{{ product.price ? formatMoney(product.price, product.currency) : 'Por cotizar' }}</p>
                                </div>
                                <label class="rounded-xl border border-slate-200 p-3 dark:border-white/10">
                                    <span class="text-[9px] uppercase tracking-wide text-slate-400">Cantidad</span>
                                    <input
                                        v-model.number="quantity"
                                        type="number"
                                        min="1"
                                        :max="product.max_quantity ?? null"
                                        class="mt-1 w-full border-0 bg-transparent p-0 text-sm font-black text-slate-900 outline-none focus:ring-0 dark:text-white"
                                    />
                                </label>
                            </div>

                            <div v-if="total" class="flex items-center justify-between rounded-xl bg-emerald-50 px-4 py-2.5 text-xs dark:bg-emerald-400/10">
                                <span class="text-emerald-700 dark:text-emerald-300">Total estimado</span>
                                <b class="text-emerald-800 dark:text-emerald-200">{{ formatMoney(total, product.currency) }}</b>
                            </div>

                            <textarea
                                v-model="form.notes"
                                rows="3"
                                maxlength="500"
                                class="w-full rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-xs leading-relaxed text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-[#0355b5]/40 focus:ring-4 focus:ring-[#0355b5]/10 dark:border-white/10 dark:bg-white/[0.04] dark:text-white"
                                placeholder="Personalización, fechas requeridas o dudas…"
                            ></textarea>

                            <p v-if="Object.keys(form.errors).length" class="text-[11px] font-medium text-rose-500">
                                {{ Object.values(form.errors)[0] }}
                            </p>
                        </div>
                        <div class="flex justify-end gap-2 border-t border-slate-100 p-5 dark:border-white/[0.06]">
                            <button type="button" class="rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-600 dark:border-white/10 dark:text-slate-300" @click="modalOpen = false">
                                Cancelar
                            </button>
                            <button
                                type="button"
                                class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-[#d90537] to-[#ab0128] px-5 py-2.5 text-xs font-bold text-white shadow-lg shadow-[#d90537]/20 transition hover:brightness-110 disabled:opacity-60"
                                :disabled="form.processing || quantity < 1"
                                @click="submit"
                            >
                                <i v-if="form.processing" class="fa-solid fa-circle-notch fa-spin"></i>
                                <i v-else class="fa-solid fa-paper-plane"></i>
                                Enviar solicitud
                            </button>
                        </div>
                    </div>
                </div>
            </transition>
        </Teleport>
    </AppLayout>
</template>
