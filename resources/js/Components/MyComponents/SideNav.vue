<script setup>
import { computed, onMounted, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';

const props = defineProps({
    mobile: { type: Boolean, default: false },
});

const emit = defineEmits(['navigate']);
const page = usePage();
const user = computed(() => page.props.auth?.user);

const small = ref(localStorage.getItem('is_sidenav_small') === 'true');
const collapsed = computed(() => !props.mobile && small.value);

const navItems = [
    { label: 'Panel de inicio', icon: 'fa-solid fa-chart-pie', route: 'dashboard', pattern: 'dashboard' },
    { label: 'Mis productos', icon: 'fa-solid fa-box-open', route: 'catalog-product-company.index', pattern: 'catalog-product-company.*' },
    { label: 'Cotizaciones', icon: 'fa-solid fa-file-invoice-dollar', route: 'quotes.index', pattern: 'quotes.*' },
    { label: 'Autorización de diseños', icon: 'fa-solid fa-pen-nib', route: 'designs.index', pattern: 'designs.*' },
];

const isActive = (pattern) => route().current(pattern);

const go = (name) => {
    emit('navigate');
    router.get(route(name));
};

const toggleSize = () => {
    small.value = !small.value;
    localStorage.setItem('is_sidenav_small', String(small.value));
};

const logout = () => {
    router.post(route('logout'));
};

onMounted(() => {
    small.value = localStorage.getItem('is_sidenav_small') === 'true';
});
</script>

<template>
    <div
        class="relative flex h-full flex-col bg-[#0b1020] text-slate-300 transition-[width] duration-200"
        :class="collapsed ? 'w-[84px]' : 'w-[268px]'"
    >
        <div class="pointer-events-none absolute inset-0 overflow-hidden">
            <div class="absolute -left-20 top-[-5rem] h-52 w-52 rounded-full bg-[#d90537]/20 blur-[80px]"></div>
            <div class="absolute -right-24 bottom-[-6rem] h-56 w-56 rounded-full bg-[#0355b5]/20 blur-[80px]"></div>
        </div>

        <button
            v-if="!mobile"
            type="button"
            class="absolute -right-3 top-20 z-20 grid h-6 w-6 place-items-center rounded-full bg-[#d90537] text-[9px] text-white shadow-lg shadow-[#d90537]/40 transition hover:scale-110"
            :aria-label="collapsed ? 'Expandir menú' : 'Contraer menú'"
            @click="toggleSize"
        >
            <i :class="collapsed ? 'fa-solid fa-angle-right' : 'fa-solid fa-angle-left'"></i>
        </button>

        <div class="relative flex h-[74px] items-center gap-3 border-b border-white/[0.06] px-5">
            <Link :href="route('dashboard')" class="grid h-10 w-10 shrink-0 place-items-center rounded-2xl bg-white/[0.06] ring-1 ring-white/10">
                <img class="h-6 w-auto" src="@/../../public/images/isoLogoEmblems.png" alt="Emblems 3D">
            </Link>
            <div v-if="!collapsed" class="min-w-0">
                <p class="truncate text-sm font-extrabold tracking-wide text-white">EMBLEMS <span class="text-[#ff5c7c]">3D</span></p>
                <p class="truncate text-[9px] uppercase tracking-[0.26em] text-white/35">Clientes</p>
            </div>
        </div>

        <nav class="relative flex-1 overflow-y-auto px-3 py-5">
            <p v-if="!collapsed" class="mb-2 px-3 text-[9px] font-bold uppercase tracking-[0.26em] text-white/25">
                Navegación
            </p>

            <button
                v-for="item in navItems"
                :key="item.route"
                type="button"
                class="group mb-1 flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-xs font-semibold transition"
                :class="isActive(item.pattern)
                    ? 'bg-white/[0.08] text-white ring-1 ring-white/[0.07]'
                    : 'text-white/45 hover:bg-white/[0.05] hover:text-white/80'"
                :title="collapsed ? item.label : null"
                @click="go(item.route)"
            >
                <span
                    class="grid h-8 w-8 shrink-0 place-items-center rounded-lg text-[13px] transition"
                    :class="isActive(item.pattern)
                        ? 'bg-gradient-to-br from-[#d90537] to-[#8c0324] text-white shadow-md shadow-[#d90537]/30'
                        : 'bg-white/[0.04] text-white/40 group-hover:text-white/70'"
                >
                    <i :class="item.icon"></i>
                </span>
                <span v-if="!collapsed" class="truncate">{{ item.label }}</span>
                <span
                    v-if="!collapsed && isActive(item.pattern)"
                    class="ml-auto h-1.5 w-1.5 rounded-full bg-[#ff5c7c]"
                ></span>
            </button>

            <div v-if="!collapsed" class="mt-8 rounded-2xl border border-white/[0.07] bg-white/[0.03] p-4">
                <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-white/30">Soporte</p>
                <p class="mt-2 text-[11px] leading-relaxed text-white/45">
                    ¿Dudas con tu pedido? Contacta a tu asesor comercial.
                </p>
                <a
                    href="mailto:asistente.director@emblemas3d.com"
                    class="mt-3 inline-flex items-center gap-2 text-[11px] font-semibold text-[#7db3ff] hover:text-white"
                >
                    <i class="fa-regular fa-envelope"></i>
                    Escribir a soporte
                </a>
            </div>
        </nav>

        <div class="relative border-t border-white/[0.06] p-3">
            <div class="flex items-center gap-3 rounded-xl px-2 py-2">
                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-gradient-to-br from-[#d90537] to-[#8c0324] text-[11px] font-black text-white">
                    {{ user?.initials ?? 'CL' }}
                </span>
                <div v-if="!collapsed" class="min-w-0 flex-1">
                    <p class="truncate text-[11px] font-bold text-white/80">{{ user?.name ?? 'Cliente' }}</p>
                    <p class="truncate text-[9px] text-white/35">Cliente {{ user?.client_number ?? user?.id }}</p>
                </div>
                <button
                    v-if="!collapsed"
                    type="button"
                    class="grid h-8 w-8 place-items-center rounded-lg text-white/35 transition hover:bg-white/10 hover:text-white"
                    aria-label="Cerrar sesión"
                    @click="logout"
                >
                    <i class="fa-solid fa-arrow-right-from-bracket text-xs"></i>
                </button>
            </div>
        </div>
    </div>
</template>