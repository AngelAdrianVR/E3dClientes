<script setup>
import { computed } from 'vue';

const props = defineProps({
    status: {
        type: Object,
        default: () => ({ label: '', tone: 'neutral' }),
    },
    size: {
        type: String,
        default: 'md',
    },
});

const classes = computed(() => {
    const map = {
        success: 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-300',
        danger: 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-400/20 dark:bg-rose-400/10 dark:text-rose-300',
        warning: 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-400/20 dark:bg-amber-400/10 dark:text-amber-300',
        info: 'border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-400/20 dark:bg-sky-400/10 dark:text-sky-300',
        neutral: 'border-slate-200 bg-slate-100 text-slate-600 dark:border-white/10 dark:bg-white/5 dark:text-slate-300',
    };

    return map[props.status?.tone] ?? map.neutral;
});

const dotClasses = computed(() => {
    const map = {
        success: 'bg-emerald-500',
        danger: 'bg-rose-500',
        warning: 'bg-amber-500',
        info: 'bg-sky-500',
        neutral: 'bg-slate-400',
    };

    return map[props.status?.tone] ?? map.neutral;
});
</script>

<template>
    <span
        class="inline-flex items-center gap-1.5 rounded-full border font-bold uppercase tracking-wide"
        :class="[
            classes,
            size === 'sm' ? 'px-2 py-0.5 text-[9px]' : 'px-2.5 py-1 text-[10px]',
        ]"
    >
        <span class="h-1.5 w-1.5 rounded-full" :class="dotClasses"></span>
        {{ status?.label }}
    </span>
</template>
