<script setup>
import { onMounted, ref } from 'vue';

const emit = defineEmits(['change']);
const canvas = ref(null);
const hasInk = ref(false);
let ctx = null;
let drawing = false;
let lastPoint = null;

const setupCanvas = () => {
    const element = canvas.value;

    if (!element) {
        return;
    }

    element.width = 1000;
    element.height = 340;
    ctx = element.getContext('2d');
    ctx.lineCap = 'round';
    ctx.lineJoin = 'round';
    ctx.lineWidth = 3.2;
    ctx.strokeStyle = '#111827';
};

const pointFromEvent = (event) => {
    const rect = canvas.value.getBoundingClientRect();

    return {
        x: (event.clientX - rect.left) * (canvas.value.width / rect.width),
        y: (event.clientY - rect.top) * (canvas.value.height / rect.height),
    };
};

const start = (event) => {
    event.preventDefault();
    canvas.value.setPointerCapture?.(event.pointerId);
    drawing = true;
    lastPoint = pointFromEvent(event);
    ctx.beginPath();
    ctx.moveTo(lastPoint.x, lastPoint.y);
};

const move = (event) => {
    if (!drawing) {
        return;
    }

    event.preventDefault();
    const point = pointFromEvent(event);

    ctx.lineTo(point.x, point.y);
    ctx.stroke();
    lastPoint = point;

    if (!hasInk.value) {
        hasInk.value = true;
    }
};

const end = () => {
    if (!drawing) {
        return;
    }

    drawing = false;
    ctx.closePath();
    emitFile();
};

const emitFile = () => {
    if (!hasInk.value) {
        emit('change', null);
        return;
    }

    canvas.value.toBlob((blob) => {
        if (!blob) {
            emit('change', null);
            return;
        }

        emit('change', new File([blob], 'firma.png', { type: 'image/png' }));
    }, 'image/png');
};

const clear = () => {
    ctx.clearRect(0, 0, canvas.value.width, canvas.value.height);
    hasInk.value = false;
    emit('change', null);
};

defineExpose({ clear, hasInk });

onMounted(setupCanvas);
</script>

<template>
    <div class="space-y-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-2 dark:border-white/10 dark:bg-white">
            <canvas
                ref="canvas"
                class="h-auto w-full touch-none rounded-xl"
                style="aspect-ratio: 1000 / 340; max-height: 220px;"
                @pointerdown="start"
                @pointermove="move"
                @pointerup="end"
                @pointerleave="end"
                @pointercancel="end"
            ></canvas>
        </div>

        <div class="flex items-center justify-between">
            <p class="text-[11px] text-slate-400">
                <i class="fa-solid fa-hand-pointer mr-1"></i>
                Dibuja tu firma con el mouse o el dedo.
            </p>
            <button
                type="button"
                class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-[11px] font-semibold text-slate-500 transition hover:bg-slate-100 hover:text-slate-800 dark:text-slate-400 dark:hover:bg-white/10 dark:hover:text-white"
                @click="clear"
            >
                <i class="fa-solid fa-eraser"></i>
                Limpiar
            </button>
        </div>
    </div>
</template>
