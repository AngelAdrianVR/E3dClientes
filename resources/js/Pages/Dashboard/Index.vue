<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import StatusBadge from '@/Components/MyComponents/StatusBadge.vue';
import { formatDate, formatDateTime, formatMoney } from '@/utils/format';

const props = defineProps({
    summary: { type: Object, default: () => ({}) },
    recent_quotes: { type: Array, default: () => [] },
    recent_authorizations: { type: Array, default: () => [] },
    sales_in_progress: { type: Array, default: () => [] },
    suggested_products: { type: Array, default: () => [] },
    client: { type: Object, default: () => ({}) },
});

const kpis = computed(() => [
    {
        label: 'Cotizaciones por responder',
        value: props.summary.pending_quotes ?? 0,
        icon: 'fa-solid fa-file-signature',
        href: route('quotes.index'),
        tone: 'from-[#d90537] to-[#8c0324]',
        hint: 'Requieren tu autorización',
    },
    {
        label: 'Diseños por autorizar',
        value: props.summary.pending_designs ?? 0,
        icon: 'fa-solid fa-pen-nib',
        href: route('designs.index'),
        tone: 'from-[#0355b5] to-[#022f66]',
        hint: 'Revisa antes de producir',
    },
    {
        label: 'Cotizaciones aceptadas',
        value: props.summary.accepted_quotes ?? 0,
        icon: 'fa-solid fa-circle-check',
        href: route('quotes.index'),
        tone: 'from-emerald-500 to-emerald-700',
        hint: 'Historial de autorizadas',
    },
    {
        label: 'Productos con precio',
        value: props.summary.total_products ?? 0,
        icon: 'fa-solid fa-box-open',
        href: route('catalog-product-company.index'),
        tone: 'from-slate-700 to-slate-900',
        hint: 'Catálogo asignado',
    },
]);

const greeting = computed(() => {
    const hour = new Date().getHours();

    if (hour < 12) {
        return 'Buenos días';
    }

    if (hour < 19) {
        return 'Buenas tardes';
    }

    return 'Buenas noches';
});

const pendingItems = computed(() => (props.summary.pending_quotes ?? 0) + (props.summary.pending_designs ?? 0));
</script>

<template>
    <AppLayout title="Panel de inicio">
        <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
            <!-- bienvenida -->
            <section class="relative overflow-hidden rounded-3xl bg-[#0b1020] p-6 text-white shadow-xl shadow-slate-950/20 sm:p-8">
                <div class="pointer-events-none absolute inset-0">
                    <div class="absolute -right-20 -top-24 h-72 w-72 rounded-full bg-[#d90537]/30 blur-[90px]"></div>
                    <div class="absolute -bottom-28 left-1/3 h-64 w-64 rounded-full bg-[#0355b5]/30 blur-[90px]"></div>
                    <div class="absolute inset-0 bg-[linear-gradient(rgba(255,255,255,.04)_1px,transparent_1px),linear-gradient(90deg,rgba(255,255,255,.04)_1px,transparent_1px)] bg-[size:44px_44px] [mask-image:radial-gradient(ellipse_at_center,black,transparent_75%)]"></div>
                </div>

                <div class="relative flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-[0.3em] text-white/40">{{ greeting }}</p>
                        <h1 class="mt-2 text-2xl font-extrabold leading-tight tracking-tight sm:text-3xl">
                            {{ client.name || 'Bienvenido' }}
                        </h1>
                        <p class="mt-1 text-[11px] text-white/40">
                            Cliente {{ client.client_number ?? client.id ?? '—' }} · Portal de clientes Emblems 3D
                        </p>

                        <div class="mt-5 flex flex-wrap gap-2">
                            <Link
                                :href="route('quotes.index')"
                                class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-[11px] font-bold text-slate-900 transition hover:bg-white/90"
                            >
                                <i class="fa-solid fa-file-signature text-[#d90537]"></i>
                                Revisar cotizaciones
                            </Link>
                            <Link
                                :href="route('designs.index')"
                                class="inline-flex items-center gap-2 rounded-xl border border-white/15 bg-white/[0.06] px-4 py-2.5 text-[11px] font-bold text-white transition hover:bg-white/[0.12]"
                            >
                                <i class="fa-solid fa-pen-nib"></i>
                                Autorizar diseños
                            </Link>
                            <Link
                                :href="route('catalog-product-company.index')"
                                class="inline-flex items-center gap-2 rounded-xl border border-white/15 bg-white/[0.06] px-4 py-2.5 text-[11px] font-bold text-white transition hover:bg-white/[0.12]"
                            >
                                <i class="fa-solid fa-box-open"></i>
                                Ver catálogo
                            </Link>
                        </div>
                    </div>

                    <div class="flex items-center gap-4 rounded-2xl border border-white/10 bg-white/[0.05] px-5 py-4 backdrop-blur">
                        <div class="grid h-12 w-12 place-items-center rounded-xl bg-white/10">
                            <i class="fa-solid fa-bolt text-lg text-[#ffb454]"></i>
                        </div>
                        <div>
                            <p class="text-2xl font-black">{{ pendingItems }}</p>
                            <p class="text-[10px] uppercase tracking-[0.18em] text-white/40">Pendientes de tu parte</p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- KPIs -->
            <section class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <Link
                    v-for="kpi in kpis"
                    :key="kpi.label"
                    :href="kpi.href"
                    class="group relative overflow-hidden rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-slate-300 hover:shadow-lg dark:border-white/[0.07] dark:bg-white/[0.03] dark:hover:border-white/15"
                >
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-slate-400">{{ kpi.label }}</p>
                            <p class="mt-2 text-3xl font-black tracking-tight text-slate-900 dark:text-white">{{ kpi.value }}</p>
                            <p class="mt-1 text-[10px] text-slate-400">{{ kpi.hint }}</p>
                        </div>
                        <span class="grid h-11 w-11 place-items-center rounded-xl bg-gradient-to-br text-white shadow-lg" :class="kpi.tone">
                            <i :class="kpi.icon"></i>
                        </span>
                    </div>
                    <i class="fa-solid fa-arrow-right absolute bottom-4 right-4 text-[10px] text-slate-300 transition group-hover:translate-x-1 group-hover:text-slate-500"></i>
                </Link>
            </section>

            <div class="mt-5 grid gap-5 xl:grid-cols-5">
                <!-- producción -->
                <section class="xl:col-span-3">
                    <div class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-sm dark:border-white/[0.07] dark:bg-white/[0.03]">
                        <header class="flex items-center justify-between border-b border-slate-100 px-5 py-4 dark:border-white/[0.06]">
                            <div class="flex items-center gap-3">
                                <span class="grid h-9 w-9 place-items-center rounded-xl bg-slate-900 text-white dark:bg-white/10">
                                    <i class="fa-solid fa-industry text-xs"></i>
                                </span>
                                <div>
                                    <h2 class="text-xs font-extrabold text-slate-900 dark:text-white">Producción en proceso</h2>
                                    <p class="text-[10px] text-slate-400">Avance de tus órdenes autorizadas</p>
                                </div>
                            </div>
                            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[9px] font-bold text-slate-500 dark:bg-white/10 dark:text-slate-300">
                                {{ sales_in_progress.length }}
                            </span>
                        </header>

                        <div v-if="sales_in_progress.length" class="divide-y divide-slate-100 dark:divide-white/[0.05]">
                            <div v-for="sale in sales_in_progress" :key="sale.id" class="px-5 py-4">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <p class="text-xs font-bold text-slate-800 dark:text-slate-100">{{ sale.folio }}</p>
                                        <p class="mt-0.5 truncate text-[10px] text-slate-400">
                                            {{ sale.products.join(' · ') || sale.status }}
                                        </p>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="rounded-full bg-sky-50 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wide text-sky-600 dark:bg-sky-400/10 dark:text-sky-300">
                                            {{ sale.status }}
                                        </span>
                                        <Link
                                            v-if="sale.quote_id"
                                            :href="route('quotes.show', sale.quote_id)"
                                            class="grid h-7 w-7 place-items-center rounded-lg border border-slate-200 text-[9px] text-slate-400 transition hover:text-slate-800 dark:border-white/10 dark:hover:text-white"
                                            aria-label="Ver cotización"
                                        >
                                            <i class="fa-solid fa-arrow-up-right-from-square"></i>
                                        </Link>
                                    </div>
                                </div>

                                <div class="mt-3 flex items-center gap-3">
                                    <div class="h-2 flex-1 overflow-hidden rounded-full bg-slate-100 dark:bg-white/10">
                                        <div
                                            class="h-full rounded-full bg-gradient-to-r from-[#0355b5] to-[#02bba6] transition-all duration-700"
                                            :style="{ width: Math.max(sale.progress, 3) + '%' }"
                                        ></div>
                                    </div>
                                    <span class="w-10 text-right text-[11px] font-black text-slate-700 dark:text-slate-200">{{ sale.progress }}%</span>
                                </div>
                                <p class="mt-1.5 text-[9px] text-slate-400">
                                    Actualizado {{ formatDateTime(sale.updated_at) }}
                                </p>
                            </div>
                        </div>

                        <div v-else class="px-6 py-12 text-center">
                            <i class="fa-solid fa-industry text-3xl text-slate-200 dark:text-white/20"></i>
                            <p class="mt-3 text-xs font-semibold text-slate-500 dark:text-slate-300">No hay órdenes en producción</p>
                            <p class="mt-1 text-[10px] text-slate-400">Cuando autorices una cotización verás aquí el avance.</p>
                        </div>
                    </div>

                    <!-- productos recomendados -->
                    <div class="mt-5 overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-sm dark:border-white/[0.07] dark:bg-white/[0.03]">
                        <header class="flex items-center justify-between border-b border-slate-100 px-5 py-4 dark:border-white/[0.06]">
                            <div class="flex items-center gap-3">
                                <span class="grid h-9 w-9 place-items-center rounded-xl bg-amber-50 text-amber-500 dark:bg-amber-400/10">
                                    <i class="fa-solid fa-star text-xs"></i>
                                </span>
                                <div>
                                    <h2 class="text-xs font-extrabold text-slate-900 dark:text-white">Recomendados para ti</h2>
                                    <p class="text-[10px] text-slate-400">Basado en tus productos frecuentes</p>
                                </div>
                            </div>
                            <Link :href="route('catalog-product-company.index')" class="text-[10px] font-bold text-[#0355b5] hover:underline dark:text-sky-400">
                                Ver todo
                            </Link>
                        </header>

                        <div v-if="suggested_products.length" class="grid grid-cols-2 gap-3 p-4 sm:grid-cols-4">
                            <Link
                                v-for="product in suggested_products"
                                :key="product.id"
                                :href="route('catalog-product-company.show', product.id)"
                                class="group overflow-hidden rounded-2xl border border-slate-200/80 transition hover:-translate-y-0.5 hover:shadow-md dark:border-white/10"
                            >
                                <div class="h-24 bg-slate-50 p-2 dark:bg-white/[0.04]">
                                    <img v-if="product.main_image" :src="product.main_image" :alt="product.name" class="h-full w-full object-contain transition duration-500 group-hover:scale-105" loading="lazy" />
                                    <div v-else class="grid h-full place-items-center text-slate-200 dark:text-white/20">
                                        <i class="fa-regular fa-image text-xl"></i>
                                    </div>
                                </div>
                                <div class="p-2.5">
                                    <p class="truncate text-[10px] font-bold text-slate-700 dark:text-slate-200">{{ product.name }}</p>
                                    <p class="mt-0.5 text-[10px] font-black text-slate-900 dark:text-white">
                                        {{ product.price ? formatMoney(product.price, product.currency) : 'Cotizar' }}
                                    </p>
                                </div>
                            </Link>
                        </div>
                        <p v-else class="px-5 py-8 text-center text-[11px] text-slate-400">
                            Aún no hay productos recomendados.
                        </p>
                    </div>
                </section>

                <!-- recientes -->
                <section class="space-y-5 xl:col-span-2">
                    <div class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-sm dark:border-white/[0.07] dark:bg-white/[0.03]">
                        <header class="flex items-center justify-between border-b border-slate-100 px-5 py-4 dark:border-white/[0.06]">
                            <div class="flex items-center gap-3">
                                <span class="grid h-9 w-9 place-items-center rounded-xl bg-rose-50 text-[#d90537] dark:bg-rose-400/10">
                                    <i class="fa-solid fa-file-invoice-dollar text-xs"></i>
                                </span>
                                <h2 class="text-xs font-extrabold text-slate-900 dark:text-white">Cotizaciones recientes</h2>
                            </div>
                            <Link :href="route('quotes.index')" class="text-[10px] font-bold text-[#0355b5] hover:underline dark:text-sky-400">Ver todas</Link>
                        </header>

                        <div v-if="recent_quotes.length" class="divide-y divide-slate-100 dark:divide-white/[0.05]">
                            <Link
                                v-for="quote in recent_quotes"
                                :key="quote.id"
                                :href="route('quotes.show', quote.id)"
                                class="flex items-center justify-between gap-3 px-5 py-3.5 transition hover:bg-slate-50 dark:hover:bg-white/[0.03]"
                            >
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <p class="text-[11px] font-bold text-slate-800 dark:text-slate-100">{{ quote.folio }}</p>
                                        <StatusBadge :status="quote.status" size="sm" />
                                    </div>
                                    <p class="mt-0.5 truncate text-[10px] text-slate-400">{{ quote.products_count }} producto(s) · {{ formatMoney(quote.totals.total, quote.currency) }}</p>
                                </div>
                                <i class="fa-solid fa-chevron-right text-[9px] text-slate-300"></i>
                            </Link>
                        </div>
                        <p v-else class="px-5 py-8 text-center text-[11px] text-slate-400">Sin cotizaciones por ahora.</p>
                    </div>

                    <div class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-sm dark:border-white/[0.07] dark:bg-white/[0.03]">
                        <header class="flex items-center justify-between border-b border-slate-100 px-5 py-4 dark:border-white/[0.06]">
                            <div class="flex items-center gap-3">
                                <span class="grid h-9 w-9 place-items-center rounded-xl bg-sky-50 text-[#0355b5] dark:bg-sky-400/10">
                                    <i class="fa-solid fa-pen-nib text-xs"></i>
                                </span>
                                <h2 class="text-xs font-extrabold text-slate-900 dark:text-white">Diseños recientes</h2>
                            </div>
                            <Link :href="route('designs.index')" class="text-[10px] font-bold text-[#0355b5] hover:underline dark:text-sky-400">Ver todos</Link>
                        </header>

                        <div v-if="recent_authorizations.length" class="divide-y divide-slate-100 dark:divide-white/[0.05]">
                            <Link
                                v-for="design in recent_authorizations"
                                :key="design.id"
                                :href="route('designs.show', design.id)"
                                class="flex items-center gap-3 px-5 py-3.5 transition hover:bg-slate-50 dark:hover:bg-white/[0.03]"
                            >
                                <div class="h-10 w-10 shrink-0 overflow-hidden rounded-xl border border-slate-200 bg-slate-50 dark:border-white/10 dark:bg-white/[0.04]">
                                    <img v-if="design.images.length" :src="design.images[0].url" :alt="design.product_name" class="h-full w-full object-contain p-1" loading="lazy" />
                                    <div v-else class="grid h-full place-items-center text-slate-200 dark:text-white/20">
                                        <i class="fa-regular fa-image text-xs"></i>
                                    </div>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-[11px] font-bold text-slate-800 dark:text-slate-100">{{ design.product_name }}</p>
                                    <p class="mt-0.5 text-[10px] text-slate-400">{{ design.order?.title }} · v{{ design.version }}</p>
                                </div>
                                <StatusBadge :status="design.status" size="sm" />
                            </Link>
                        </div>
                        <p v-else class="px-5 py-8 text-center text-[11px] text-slate-400">Sin formatos de diseño.</p>
                    </div>
                </section>
            </div>
        </div>
    </AppLayout>
</template>
