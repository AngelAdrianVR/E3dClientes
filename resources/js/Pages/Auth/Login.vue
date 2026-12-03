<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { onMounted, ref } from 'vue';

defineProps({
    canResetPassword: Boolean,
    status: String,
});

const form = useForm({
    id: '',
    password: '',
    remember: false,
});

const showPassword = ref(false);
const isBooting = ref(true);

onMounted(() => {
    window.setTimeout(() => {
        isBooting.value = false;
    }, 550);
});

const submit = () => {
    form.transform((data) => ({
        ...data,
        remember: form.remember ? 'on' : '',
    })).post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <Head title="Iniciar sesión" />

    <main class="relative min-h-screen overflow-hidden bg-[#070b14] font-[Manrope]">
        <!-- fondo -->
        <div class="pointer-events-none absolute inset-0">
            <div class="absolute -left-40 top-[-10rem] h-[28rem] w-[28rem] rounded-full bg-[#d90537]/25 blur-[120px]"></div>
            <div class="absolute -right-32 bottom-[-12rem] h-[32rem] w-[32rem] rounded-full bg-[#0355b5]/25 blur-[120px]"></div>
            <div class="absolute inset-0 bg-[linear-gradient(rgba(255,255,255,.035)_1px,transparent_1px),linear-gradient(90deg,rgba(255,255,255,.035)_1px,transparent_1px)] bg-[size:56px_56px] [mask-image:radial-gradient(ellipse_at_center,black,transparent_78%)]"></div>
        </div>

        <!-- estado de carga inicial -->
        <transition name="boot-fade">
            <div v-if="isBooting" class="absolute inset-0 z-30 flex flex-col items-center justify-center gap-5 bg-[#070b14]">
                <figure class="boot-logo">
                    <img class="h-16 w-auto" src="@/../../public/images/isoLogoEmblems.png" alt="Emblems 3D">
                </figure>
                <div class="h-10 w-10 rounded-full border-[3px] border-white/15 border-t-[#d90537] animate-spin"></div>
                <p class="text-[10px] uppercase tracking-[0.35em] text-white/45">Cargando portal</p>
            </div>
        </transition>

        <div class="relative z-10 mx-auto flex min-h-screen w-full max-w-7xl flex-col lg:flex-row">
            <!-- marca -->
            <section class="relative flex flex-1 flex-col justify-between px-8 pb-6 pt-8 lg:px-14 lg:py-14">
                <div class="flex items-center gap-3">
                    <div class="grid h-11 w-11 place-items-center rounded-2xl bg-white/10 ring-1 ring-white/15 backdrop-blur">
                        <img class="h-7 w-auto" src="@/../../public/images/isoLogoEmblems.png" alt="Emblems 3D">
                    </div>
                    <div>
                        <p class="text-sm font-extrabold tracking-wide text-white">EMBLEMS <span class="text-[#d90537]">3D</span></p>
                        <p class="text-[10px] uppercase tracking-[0.3em] text-white/40">Portal de clientes</p>
                    </div>
                </div>

                <div class="mt-8 max-w-xl lg:mt-0">
                    <span class="inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/5 px-4 py-1.5 text-[11px] font-semibold uppercase tracking-[0.22em] text-white/60">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
                        Acceso seguro
                    </span>

                    <h1 class="mt-6 text-[2.1rem] font-extrabold leading-[1.12] tracking-tight text-white sm:text-5xl">
                        Todo tu proyecto,
                        <span class="bg-gradient-to-r from-[#ff5c7c] via-[#ff8b6b] to-[#ffc46b] bg-clip-text text-transparent">en un solo lugar.</span>
                    </h1>

                    <p class="mt-5 max-w-md text-sm leading-relaxed text-white/55 sm:text-base">
                        Revisa y autoriza cotizaciones, aprueba formatos de diseño y da seguimiento a tu producción
                        desde cualquier dispositivo.
                    </p>

                    <div class="mt-10 hidden gap-4 lg:grid lg:grid-cols-3">
                        <div class="rounded-2xl border border-white/10 bg-white/[0.04] p-4 backdrop-blur">
                            <i class="fa-solid fa-file-invoice-dollar text-[#ff6b88]"></i>
                            <p class="mt-3 text-xs font-semibold text-white">Cotizaciones</p>
                            <p class="mt-1 text-[11px] leading-relaxed text-white/40">Acepta o rechaza en línea.</p>
                        </div>
                        <div class="rounded-2xl border border-white/10 bg-white/[0.04] p-4 backdrop-blur">
                            <i class="fa-solid fa-pen-nib text-[#7db3ff]"></i>
                            <p class="mt-3 text-xs font-semibold text-white">Diseños</p>
                            <p class="mt-1 text-[11px] leading-relaxed text-white/40">Firma digital y aprobación.</p>
                        </div>
                        <div class="rounded-2xl border border-white/10 bg-white/[0.04] p-4 backdrop-blur">
                            <i class="fa-solid fa-industry text-[#67e8c3]"></i>
                            <p class="mt-3 text-xs font-semibold text-white">Producción</p>
                            <p class="mt-1 text-[11px] leading-relaxed text-white/40">Avance en tiempo real.</p>
                        </div>
                    </div>
                </div>

                <p class="mt-12 hidden text-[11px] text-white/25 lg:block">
                    © {{ new Date().getFullYear() }} Emblems 3D. Todos los derechos reservados.
                </p>
            </section>

            <!-- formulario -->
            <section class="flex w-full items-center justify-center px-4 pb-12 lg:w-[46%] lg:pb-0">
                <div
                    class="w-full max-w-[420px] rounded-[28px] border border-white/10 bg-white/[0.055] p-7 shadow-[0_35px_100px_-25px_rgba(0,0,0,.85)] backdrop-blur-xl sm:p-9 login-card"
                    :class="{ 'login-card-visible': !isBooting }"
                >
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-[0.3em] text-white/35">Bienvenido</p>
                            <h2 class="mt-2 text-2xl font-extrabold tracking-tight text-white">Iniciar sesión</h2>
                        </div>
                        <div class="grid h-12 w-12 place-items-center rounded-2xl bg-gradient-to-br from-[#d90537] to-[#8c0324] shadow-lg shadow-[#d90537]/25">
                            <i class="fa-solid fa-fingerprint text-lg text-white"></i>
                        </div>
                    </div>

                    <p class="mt-3 text-sm leading-relaxed text-white/45">
                        Ingresa con el número de cliente o ID asignado por tu asesor.
                    </p>

                    <div
                        v-if="status"
                        class="mt-5 rounded-xl border border-emerald-400/20 bg-emerald-400/10 px-4 py-3 text-xs font-medium text-emerald-200"
                    >
                        {{ status }}
                    </div>

                    <div
                        v-if="form.errors.id || form.errors.password"
                        class="mt-5 rounded-xl border border-rose-400/20 bg-rose-400/10 px-4 py-3 text-xs font-medium text-rose-200"
                    >
                        <p class="flex items-start gap-2">
                            <i class="fa-solid fa-circle-exclamation mt-0.5"></i>
                            <span>{{ form.errors.id || form.errors.password }}</span>
                        </p>
                    </div>

                    <form class="mt-7 space-y-4" @submit.prevent="submit">
                        <div>
                            <label for="client_id" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.16em] text-white/45">
                                Número de cliente
                            </label>
                            <div class="group relative">
                                <i class="fa-regular fa-user absolute left-4 top-1/2 -translate-y-1/2 text-sm text-white/30 transition group-focus-within:text-[#ff6b88]"></i>
                                <input
                                    id="client_id"
                                    v-model="form.id"
                                    type="text"
                                    inputmode="text"
                                    autocomplete="username"
                                    autofocus
                                    required
                                    placeholder="Ej. C001 o 1563"
                                    class="h-12 w-full rounded-xl border border-white/10 bg-white/[0.04] pl-11 pr-4 text-sm font-medium text-white outline-none transition placeholder:text-white/25 focus:border-[#d90537]/60 focus:bg-white/[0.07] focus:ring-4 focus:ring-[#d90537]/10"
                                />
                            </div>
                        </div>

                        <div>
                            <label for="password" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.16em] text-white/45">
                                Contraseña
                            </label>
                            <div class="group relative">
                                <i class="fa-solid fa-lock absolute left-4 top-1/2 -translate-y-1/2 text-sm text-white/30 transition group-focus-within:text-[#ff6b88]"></i>
                                <input
                                    id="password"
                                    v-model="form.password"
                                    :type="showPassword ? 'text' : 'password'"
                                    autocomplete="current-password"
                                    required
                                    placeholder="Tu contraseña"
                                    class="h-12 w-full rounded-xl border border-white/10 bg-white/[0.04] pl-11 pr-12 text-sm font-medium text-white outline-none transition placeholder:text-white/25 focus:border-[#d90537]/60 focus:bg-white/[0.07] focus:ring-4 focus:ring-[#d90537]/10"
                                />
                                <button
                                    type="button"
                                    class="absolute right-4 top-1/2 -translate-y-1/2 text-sm text-white/30 transition hover:text-white/70"
                                    :aria-label="showPassword ? 'Ocultar contraseña' : 'Mostrar contraseña'"
                                    @click="showPassword = !showPassword"
                                >
                                    <i :class="showPassword ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye'"></i>
                                </button>
                            </div>
                        </div>

                        <label class="flex cursor-pointer items-center gap-2.5 pt-1 text-xs text-white/45">
                            <input
                                v-model="form.remember"
                                type="checkbox"
                                class="h-4 w-4 rounded border-white/20 bg-white/5 text-[#d90537] focus:ring-[#d90537]/40"
                            />
                            Mantener mi sesión iniciada
                        </label>

                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="group relative flex h-12 w-full items-center justify-center gap-2 overflow-hidden rounded-xl bg-gradient-to-r from-[#e00a3c] to-[#ab0128] text-sm font-bold text-white shadow-lg shadow-[#d90537]/25 transition hover:brightness-110 disabled:cursor-not-allowed disabled:opacity-70"
                        >
                            <span class="absolute inset-0 translate-y-full bg-white/10 transition-transform duration-300 group-hover:translate-y-0"></span>
                            <template v-if="form.processing">
                                <i class="fa-solid fa-circle-notch fa-spin"></i>
                                Verificando…
                            </template>
                            <template v-else>
                                Entrar al portal
                                <i class="fa-solid fa-arrow-right-long transition-transform group-hover:translate-x-1"></i>
                            </template>
                        </button>
                    </form>

                    <div class="mt-6 flex items-start gap-2.5 rounded-xl border border-white/[0.07] bg-white/[0.03] px-4 py-3">
                        <i class="fa-regular fa-circle-question mt-0.5 text-xs text-white/35"></i>
                        <p class="text-[11px] leading-relaxed text-white/40">
                            ¿No recuerdas tu acceso? Solicita apoyo a tu asesor comercial o escríbenos a
                            <a class="text-white/70 hover:text-white" href="mailto:asistente.director@emblemas3d.com">asistente.director@emblemas3d.com</a>.
                        </p>
                    </div>

                    <p class="mt-6 text-center text-[10px] uppercase tracking-[0.24em] text-white/20 lg:hidden">
                        Emblems 3D · Portal de clientes
                    </p>
                </div>
            </section>
        </div>
    </main>
</template>

<style scoped>
.login-card {
    opacity: 0;
    transform: translateY(16px) scale(.985);
    transition: opacity .55s ease, transform .55s cubic-bezier(.2, .9, .3, 1.1);
}
.login-card-visible {
    opacity: 1;
    transform: translateY(0) scale(1);
}
.boot-logo {
    animation: boot-pop .8s cubic-bezier(.2, .9, .3, 1.25) both;
}
.boot-fade-leave-active {
    transition: opacity .4s ease, visibility .4s ease;
}
.boot-fade-leave-to {
    opacity: 0;
    visibility: hidden;
}
@keyframes boot-pop {
    from { opacity: 0; transform: scale(.86) translateY(8px); }
    to { opacity: 1; transform: scale(1) translateY(0); }
}
</style>