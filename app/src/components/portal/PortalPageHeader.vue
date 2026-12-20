<template>
    <header class="relative isolate rounded-2xl border border-list-border bg-[linear-gradient(110deg,var(--color-list-surface)_38%,var(--color-header-fade,#f6f9fe)_100%)] px-4 py-3 shadow-[0_10px_28px_-22px_rgba(15,23,42,0.55)] sm:px-5">
        <div class="pointer-events-none absolute inset-0 z-0 overflow-hidden rounded-2xl" aria-hidden="true">
            <svg class="h-full w-full" viewBox="0 0 800 150" preserveAspectRatio="none" focusable="false">
                <path d="M345 150 C470 92 565 17 800 -14 L800 150 Z" class="fill-[var(--color-header-wave,#dceaf9)] opacity-50" />
                <path d="M575 150 C642 85 725 49 800 38 L800 150 Z" class="fill-[var(--color-header-wave-deep,#c6ddf5)] opacity-[0.38]" />
            </svg>
        </div>
        <div class="relative z-[1] flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex min-w-0 items-center gap-3.5">
                <div class="grid size-11 shrink-0 place-items-center rounded-xl bg-primary-light text-primary" aria-hidden="true">
                    <Icon :icon="icon" class="size-6" />
                </div>
                <div class="min-w-0">
                    <p v-if="eyebrow" class="m-0 text-xs font-semibold tracking-wide text-primary">{{ eyebrow }}</p>
                    <h1 class="m-0 text-xl leading-tight font-semibold tracking-tight text-list-text sm:text-2xl">{{ title }}</h1>
                    <p v-if="subtitle" class="mt-0.5 max-w-2xl text-sm leading-5 text-list-text-muted">{{ subtitle }}</p>
                </div>
            </div>
            <div v-if="$slots.actions" class="relative z-[1] shrink-0">
                <slot name="actions" />
            </div>
        </div>
    </header>
</template>

<script lang="ts" setup>
    import { Icon } from '@iconify/vue';

    defineOptions({ name: 'portal-page-header' });

    withDefaults(defineProps<{
        title: string;
        subtitle?: string;
        eyebrow?: string;
        icon?: string;
    }>(), {
        subtitle: '',
        eyebrow: '',
        icon: 'material-symbols:apartment-rounded',
    });
</script>
