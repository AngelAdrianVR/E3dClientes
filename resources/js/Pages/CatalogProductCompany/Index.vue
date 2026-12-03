<script setup>
import { computed, ref } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import { ElNotification } from 'element-plus';
import AppLayout from '@/Layouts/AppLayout.vue';
import { formatMoney } from '@/utils/format';

const props = defineProps({
    products: { type: Array, default: () => [] },
    suggested_products: { type: Array, default: () => [] },
});

const search = ref('');
const selectedProduct = ref(null);
const modalOpen = ref(false);
const quantity = ref(100);

const form = useForm({
    notes: '',
    items: [],
});

const filteredProducts = computed(() => {
    const term = search.value.trim().toLowerCase();

    if (!term) {
        return props.products;
    }

    return props.products.filter((product) =>
        product.name.toLowerCase().includes(term)
        || (product.code ?? '').toLowerCase().includes(term)
        || (product.brand ?? '').toLowerCase().includes(term)
    );
});

const openQuote = (product) => {
    selectedProduct.value = product;
    quantity.value = product.min_quantity && product.min_quantity > 0 ? product.min_quantity : 100;
    form.notes = '';
    form.clearErrors();
    modalOpen.value = true;
};

const closeQuote = () => {
    if (form.processing) {
        return;
    }

    modalOpen.value = false;
    selectedProduct.value = null;
};

const submitQuote = () => {
    form.items = [{ product_id: selectedProduct.value.id, quantity: quantity.value }];

    form.post(route('quotes.store'), {
        preserveScroll: true,
        onSuccess: () => {
            modalOpen.value = false;
            ElNotification({ title: 'Solicitud enviada', message: 'Tu asesor revisará la cotización y te contactará.', type: 'success' });
            form.reset();
        },
        onError: () => {
            ElNotification({ title: 'Revisa la cantidad', message: 'La cantidad debe ser mayor a cero.', type: 'error' });
        },
    });
};

const productTotal = computed(() => {
    if (!selectedProduct.value?.price) {
        return null;
    }

    return selectedProduct.value.price * (Number(quantity.value) || 0);
});
</script>

<template>
    <AppLayout title="Mis productos">
        <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
            <div class="flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-[0.28em] text-[#d0355b]">Catálogo asignado</p>
                    <h1 class="mt-2 text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white sm:text-3xl">
                        Mis productos
                    </h1>
                    <p class="mt-2 max-w-xl text-sm leading-relaxed text-slate-500 dark:text-slate-400">
                        Estos son los productos con el precio negociado para tu sucursal. Solicita una cotización en segundos.
                    </p>
                </div>

                <label class="relative block w-full lg:w-80">
                    <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-xs text-slate-400"></i>
                    <input
                        v-model="search"
                        type="search"
                        placeholder="Buscar por nombre, código o marca…"
                        class="h-11 w-full rounded-2xl border border-slate-200 bg-white pl-10 pr-4 text-xs font-medium text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-[#0355b5]/40 focus:ring-4 focus:ring-[#0355b5]/10 dark:border-white/10 dark:bg-white/[0.04] dark:text-white"
                    />
                </label>
            </div>

            <!-- recomendados -->
            <section v-if="suggested_products.length" class="mt-6 overflow-hidden rounded-3xl border border-amber-200/60 bg-gradient-to-br from-amber-50 via-white to-white p-5 shadow-sm dark:border-amber-400/10 dark:from-amber-400/[0.06] dark:via-white/[0.02] dark:to-transparent">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="grid h-8 w-8 place-items-center rounded-lg bg-amber-400 text-white shadow-md shadow-amber-400/30">
                            <i class="fa-solid fa-star text-[11px]"></i>
                        </span>
                        <div>
                            <h2 class="text-xs font-extrabold text-slate-900 dark:text-white">Recomendados para ti</h2>
                            <p class="text-[10px] text-slate-400">Seleccionados según tus compras frecuentes</p>
                        </div>
                    </div>
                    <span class="text-[10px] font-bold text-amber-600 dark:text-amber-300">{{ suggested_products.length }}</span>
                </div>

                <div class="mt-4 flex gap-3 overflow-x-auto pb-2">
                    <article
                        v-for="product in suggested_products"
                        :key="`sug-${product.id}`"
                        class="w-44 shrink-0 overflow-hidden rounded-2xl border border-slate-200/80 bg-white transition hover:-translate-y-0.5 hover:shadow-md dark:border-white/10 dark:bg-white/[0.03]"
                    >
                        <Link :href="route('catalog-product-company.show', product.id)" class="block h-24 bg-slate-50 p-2 dark:bg-white/[0.04]">
                            <img v-if="product.main_image" :src="product.main_image" :alt="product.name" class="h-full w-full object-contain" loading="lazy" />
                            <div v-else class="grid h-full place-items-center text-slate-200 dark:text-white/20">
                                <i class="fa-regular fa-image text-xl"></i>
                            </div>
                        </Link>
                        <div class="p-2.5">
                            <p class="truncate text-[10px] font-bold text-slate-700 dark:text-slate-200">{{ product.name }}</p>
                            <div class="mt-1 flex items-center justify-between">
                                <p class="text-[10px] font-black text-slate-900 dark:text-white">
                                    {{ product.price ? formatMoney(product.price, product.currency) : 'Cotizar' }}
                                </p>
                                <button
                                    type="button"
                                    class="grid h-6 w-6 place-items-center rounded-lg bg-[#d90537] text-[9px] text-white transition hover:bg-[#b5042f]"
                                    aria-label="Solicitar cotización"
                                    @click="openQuote(product)"
                                >
                                    <i class="fa-solid fa-plus"></i>
                                </button>
                            </div>
                        </div>
                    </article>
                </div>
            </section>

            <!-- productos -->
            <section class="mt-7">
                <div class="flex items-center justify-between">
                    <h2 class="text-xs font-bold uppercase tracking-[0.16em] text-slate-400">
                        Catálogo · {{ filteredProducts.length }} producto(s)
                    </h2>
                </div>

                <div v-if="filteredProducts.length" class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    <article
                        v-for="product in filteredProducts"
                        :key="product.id"
                        class="group flex flex-col overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-sm transition hover:-translate-y-0.5 hover:border-slate-300 hover:shadow-xl hover:shadow-slate-900/[0.06] dark:border-white/[0.07] dark:bg-white/[0.03] dark:hover:border-white/15"
                    >
                        <Link :href="route('catalog-product-company.show', product.id)" class="relative block h-44 overflow-hidden bg-slate-50 p-4 dark:bg-white/[0.04]">
                            <img
                                v-if="product.main_image"
                                :src="product.main_image"
                                :alt="product.name"
                                class="h-full w-full object-contain transition duration-500 group-hover:scale-[1.04]"
                                loading="lazy"
                            />
                            <div v-else class="grid h-full place-items-center text-slate-200 dark:text-white/20">
                                <i class="fa-regular fa-image text-4xl"></i>
                            </div>
                            <span v-if="product.brand" class="absolute left-3 top-3 rounded-full bg-white/85 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wide text-slate-500 backdrop-blur dark:bg-black/40 dark:text-slate-300">
                                {{ product.brand }}
                            </span>
                        </Link>

                        <div class="flex flex-1 flex-col p-4">
                            <p class="text-[9px] font-bold uppercase tracking-[0.18em] text-slate-400">{{ product.code }}</p>
                            <Link
                                :href="route('catalog-product-company.show', product.id)"
                                class="mt-1 line-clamp-2 text-xs font-extrabold leading-snug text-slate-900 transition hover:text-[#0355b5] dark:text-white dark:hover:text-sky-400"
                            >
                                {{ product.name }}
                            </Link>

                            <div class="mt-auto flex items-end justify-between pt-4">
                                <div>
                                    <p class="text-[9px] uppercase tracking-wide text-slate-400">
                                        {{ product.price_source === 'quote' ? 'Última cotización' : 'Precio unitario' }}
                                    </p>
                                    <p class="text-sm font-black text-slate-900 dark:text-white">
                                        {{ product.price ? formatMoney(product.price, product.currency) : 'Por cotizar' }}
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 px-3 py-2 text-[10px] font-bold text-white transition hover:bg-[#d90537] dark:bg-white dark:text-slate-900 dark:hover:bg-[#ff5c7c] dark:hover:text-white"
                                    @click="openQuote(product)"
                                >
                                    <i class="fa-solid fa-file-signature"></i>
                                    Cotizar
                                </button>
                            </div>
                        </div>
                    </article>
                </div>

                <div v-else class="mt-6 rounded-3xl border border-dashed border-slate-300 bg-white/60 px-6 py-16 text-center dark:border-white/10 dark:bg-white/[0.02]">
                    <div class="mx-auto grid h-16 w-16 place-items-center rounded-2xl bg-slate-100 text-2xl text-slate-300 dark:bg-white/[0.05]">
                        <i class="fa-solid fa-box-open"></i>
                    </div>
                    <h3 class="mt-4 text-sm font-bold text-slate-700 dark:text-white">No encontramos productos</h3>
                    <p class="mx-auto mt-1 max-w-sm text-xs leading-relaxed text-slate-400">
                        Ajusta la búsqueda o solicita a tu asesor que asigne productos a tu catálogo.
                    </p>
                </div>
            </section>
        </div>

        <Teleport to="body">
            <transition
                enter-active-class="transition duration-200 ease-out"
                enter-from-class="opacity-0"
                leave-active-class="transition duration-150 ease-in"
                leave-to-class="opacity-0"
            >
                <div v-if="modalOpen && selectedProduct" class="fixed inset-0 z-[70] flex items-center justify-center p-4">
                    <div class="absolute inset-0 bg-slate-950/60 backdrop-blur-sm" @click="closeQuote"></div>
                    <div class="relative w-full max-w-lg overflow-hidden rounded-3xl bg-white shadow-2xl dark:bg-[#101626]">
                        <div class="flex items-center gap-3 border-b border-slate-100 p-5 dark:border-white/[0.06]">
                            <div class="h-14 w-14 shrink-0 overflow-hidden rounded-xl border border-slate-200 bg-slate-50 dark:border-white/10 dark:bg-white/[0.04]">
                                <img v-if="selectedProduct.main_image" :src="selectedProduct.main_image" :alt="selectedProduct.name" class="h-full w-full object-contain p-1" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-[9px] font-bold uppercase tracking-[0.2em] text-slate-400">Solicitar cotización</p>
                                <h2 class="truncate text-sm font-extrabold text-slate-900 dark:text-white">{{ selectedProduct.name }}</h2>
                                <p class="text-[10px] text-slate-400">{{ selectedProduct.code }} · {{ selectedProduct.measure_unit }}</p>
                            </div>
                            <button type="button" class="text-slate-400 hover:text-slate-700 dark:hover:text-white" @click="closeQuote">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>

                        <div class="space-y-4 p-5">
                            <div class="grid grid-cols-2 gap-3">
                                <div class="rounded-xl bg-slate-50 p-3 dark:bg-white/[0.04]">
                                    <p class="text-[9px] uppercase tracking-wide text-slate-400">Precio unitario</p>
                                    <p class="mt-1 text-sm font-black text-slate-900 dark:text-white">
                                        {{ selectedProduct.price ? formatMoney(selectedProduct.price, selectedProduct.currency) : 'Por cotizar' }}
                                    </p>
                                </div>
                                <label class="rounded-xl border border-slate-200 p-3 dark:border-white/10">
                                    <span class="text-[9px] uppercase tracking-wide text-slate-400">Cantidad</span>
                                    <input
                                        v-model.number="quantity"
                                        type="number"
                                        min="1"
                                        :max="selectedProduct.max_quantity ?? null"
                                        class="mt-1 w-full border-0 bg-transparent p-0 text-sm font-black text-slate-900 outline-none focus:ring-0 dark:text-white"
                                    />
                                </label>
                            </div>

                            <div v-if="productTotal" class="flex items-center justify-between rounded-xl bg-emerald-50 px-4 py-2.5 text-xs dark:bg-emerald-400/10">
                                <span class="text-emerald-700 dark:text-emerald-300">Total estimado</span>
                                <b class="text-emerald-800 dark:text-emerald-200">{{ formatMoney(productTotal, selectedProduct.currency) }}</b>
                            </div>

                            <div>
                                <label class="mb-1.5 block text-[10px] font-bold uppercase tracking-[0.16em] text-slate-400">Notas adicionales</label>
                                <textarea
                                    v-model="form.notes"
                                    rows="3"
                                    maxlength="500"
                                    class="w-full rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-xs leading-relaxed text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-[#0355b5]/40 focus:ring-4 focus:ring-[#0355b5]/10 dark:border-white/10 dark:bg-white/[0.04] dark:text-white"
                                    placeholder="Personalización, fechas requeridas o dudas…"
                                ></textarea>
                            </div>

                            <p v-if="Object.keys(form.errors).length" class="text-[11px] font-medium text-rose-500">
                                {{ Object.values(form.errors)[0] }}
                            </p>
                        </div>

                        <div class="flex justify-end gap-2 border-t border-slate-100 p-5 dark:border-white/[0.06]">
                            <button type="button" class="rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-600 dark:border-white/10 dark:text-slate-300" @click="closeQuote">
                                Cancelar
                            </button>
                            <button
                                type="button"
                                class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-[#d90537] to-[#ab0128] px-5 py-2.5 text-xs font-bold text-white shadow-lg shadow-[#d90537]/20 transition hover:brightness-110 disabled:opacity-60"
                                :disabled="form.processing || quantity < 1"
                                @click="submitQuote"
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
