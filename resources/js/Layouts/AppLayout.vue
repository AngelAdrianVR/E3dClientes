<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { ElNotification } from 'element-plus';
import SideNav from '@/Components/MyComponents/SideNav.vue';

defineProps({
    title: String,
});

const page = usePage();
const user = computed(() => page.props.auth?.user);
const flash = computed(() => page.props.flash ?? {});

const mobileOpen = ref(false);
const userMenuOpen = ref(false);
const userMenu = ref(null);
const isDarkMode = ref(localStorage.getItem('darkMode') === 'true');

const applyTheme = () => {
    document.documentElement.classList.toggle('dark', isDarkMode.value);
};

const toggleDarkMode = () => {
    isDarkMode.value = !isDarkMode.value;
    localStorage.setItem('darkMode', isDarkMode.value);
    applyTheme();
};

const logout = () => {
    router.post(route('logout'));
};

const closeOnOutsideClick = (event) => {
    if (userMenu.value && !userMenu.value.contains(event.target)) {
        userMenuOpen.value = false;
    }
};

watch(flash, (value) => {
    if (value?.success) {
        ElNotification({ title: 'Listo', message: value.success, type: 'success', duration: 4200 });
    }

    if (value?.error) {
        ElNotification({ title: 'Ocurrió un error', message: value.error, type: 'error', duration: 5000 });
    }
}, { deep: true, immediate: true });

watch(mobileOpen, (open) => {
    document.body.style.overflow = open ? 'hidden' : '';
});

onMounted(() => {
    applyTheme();
    document.addEventListener('click', closeOnOutsideClick);
});

onUnmounted(() => {
    document.removeEventListener('click', closeOnOutsideClick);
    document.body.style.overflow = '';
});
</script>

<template>
    <div class="min-h-screen bg-[#f4f6fb] text-slate-800 transition-colors dark:bg-[#080c15] dark:text-slate-100">
        <Head :title="title" />

        <div class="flex min-h-screen">
            <!-- sidebar escritorio -->
            <aside class="hidden shrink-0 lg:sticky lg:top-0 lg:block lg:h-screen print:hidden">
                <SideNav />
            </aside>

            <!-- drawer móvil -->
            <transition
                enter-active-class="transition duration-200 ease-out"
                enter-from-class="opacity-0"
                leave-active-class="transition duration-150 ease-in"
                leave-to-class="opacity-0"
            >
                <div v-if="mobileOpen" class="fixed inset-0 z-40 lg:hidden">
                    <div class="absolute inset-0 bg-slate-950/60 backdrop-blur-sm" @click="mobileOpen = false"></div>
                    <div class="drawer-panel absolute inset-y-0 left-0 w-[280px] overflow-y-auto bg-[#0b1020] shadow-2xl">
                        <SideNav mobile @navigate="mobileOpen = false" />
                    </div>
                </div>
            </transition>

            <div class="flex min-w-0 flex-1 flex-col">
                <!-- topbar -->
                <header class="sticky top-0 z-30 border-b border-slate-200/70 bg-white/80 backdrop-blur-xl dark:border-white/[0.06] dark:bg-[#0b1020]/80 print:hidden">
                    <div class="flex h-16 items-center gap-3 px-4 sm:px-6 lg:px-8">
                        <button
                            type="button"
                            class="grid h-10 w-10 place-items-center rounded-xl border border-slate-200 bg-white text-slate-500 transition hover:text-slate-900 dark:border-white/10 dark:bg-white/5 dark:text-slate-300 lg:hidden"
                            aria-label="Abrir menú"
                            @click.stop="mobileOpen = true"
                        >
                            <i class="fa-solid fa-bars-staggered"></i>
                        </button>

                        <div class="min-w-0">
                            <p class="truncate text-[10px] font-bold uppercase tracking-[0.22em] text-slate-400 dark:text-slate-500">
                                Portal de clientes
                            </p>
                            <h1 class="truncate text-base font-extrabold tracking-tight text-slate-900 dark:text-white sm:text-lg">
                                {{ title ?? 'Panel' }}
                            </h1>
                        </div>

                        <div class="ml-auto flex items-center gap-2 sm:gap-3">
                            <button
                                type="button"
                                class="grid h-10 w-10 place-items-center rounded-xl border border-slate-200 bg-white text-slate-500 transition hover:border-slate-300 hover:text-slate-900 dark:border-white/10 dark:bg-white/5 dark:text-slate-300 dark:hover:text-white"
                                :aria-label="isDarkMode ? 'Activar modo claro' : 'Activar modo oscuro'"
                                @click="toggleDarkMode"
                            >
                                <i :class="isDarkMode ? 'fa-regular fa-sun' : 'fa-regular fa-moon'"></i>
                            </button>

                            <div ref="userMenu" class="relative">
                                <button
                                    type="button"
                                    class="flex items-center gap-2.5 rounded-xl border border-slate-200 bg-white py-1.5 pl-1.5 pr-2.5 transition hover:border-slate-300 dark:border-white/10 dark:bg-white/5 dark:hover:border-white/20"
                                    @click.stop="userMenuOpen = !userMenuOpen"
                                >
                                    <span class="grid h-8 w-8 place-items-center rounded-lg bg-gradient-to-br from-[#d90537] to-[#8c0324] text-[11px] font-black text-white">
                                        {{ user?.initials ?? 'CL' }}
                                    </span>
                                    <span class="hidden text-left sm:block">
                                        <span class="block max-w-[160px] truncate text-xs font-bold text-slate-800 dark:text-white">{{ user?.name }}</span>
                                        <span class="block text-[10px] text-slate-400 dark:text-slate-500">
                                            Cliente {{ user?.client_number ?? user?.id }}
                                        </span>
                                    </span>
                                    <i class="fa-solid fa-chevron-down text-[9px] text-slate-400"></i>
                                </button>

                                <transition
                                    enter-active-class="transition duration-150 ease-out"
                                    enter-from-class="opacity-0 -translate-y-1"
                                    leave-active-class="transition duration-100 ease-in"
                                    leave-to-class="opacity-0 -translate-y-1"
                                >
                                    <div
                                        v-if="userMenuOpen"
                                        class="absolute right-0 mt-2 w-60 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl shadow-slate-900/10 dark:border-white/10 dark:bg-[#101626] dark:shadow-black/40"
                                    >
                                        <div class="border-b border-slate-100 px-4 py-3 dark:border-white/5">
                                            <p class="text-xs font-bold text-slate-800 dark:text-white">{{ user?.name }}</p>
                                            <p class="mt-0.5 text-[11px] text-slate-400">
                                                Cliente {{ user?.client_number ?? user?.id }}
                                            </p>
                                        </div>
                                        <Link
                                            :href="route('catalog-product-company.index')"
                                            class="flex items-center gap-3 px-4 py-2.5 text-xs font-medium text-slate-600 transition hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-white/5"
                                            @click="userMenuOpen = false"
                                        >
                                            <i class="fa-solid fa-box-open w-4 text-slate-400"></i>
                                            Mis productos
                                        </Link>
                                        <button
                                            type="button"
                                            class="flex w-full items-center gap-3 border-t border-slate-100 px-4 py-2.5 text-left text-xs font-semibold text-rose-600 transition hover:bg-rose-50 dark:border-white/5 dark:text-rose-400 dark:hover:bg-rose-500/10"
                                            @click="logout"
                                        >
                                            <i class="fa-solid fa-arrow-right-from-bracket w-4"></i>
                                            Cerrar sesión
                                        </button>
                                    </div>
                                </transition>
                            </div>
                        </div>
                    </div>
                </header>

                <main class="flex-1">
                    <div class="page-enter">
                        <slot />
                    </div>
                </main>

                <footer class="px-6 py-5 text-center text-[10px] uppercase tracking-[0.22em] text-slate-300 dark:text-slate-600 print:hidden">
                    Emblems 3D · Portal de clientes
                </footer>
            </div>
        </div>
    </div>
</template>

<style scoped>
.drawer-panel {
    animation: drawer-in .22s cubic-bezier(.2, .9, .3, 1) both;
}
.page-enter {
    animation: page-in .35s ease both;
}
@keyframes drawer-in {
    from { transform: translateX(-100%); }
    to { transform: translateX(0); }
}
@keyframes page-in {
    from { opacity: 0; transform: translateY(6px); }
    to { opacity: 1; transform: translateY(0); }
}
</style>