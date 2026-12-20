<template>
    <nav :aria-label="label" class="rounded-2xl border border-list-border bg-list-surface px-3 py-3 sm:px-4">
        <p class="m-0 text-sm font-semibold text-list-text sm:hidden">
            {{ compactLabel }}
        </p>
        <ol class="m-0 hidden list-none items-center gap-2 p-0 sm:flex">
            <li v-for="(item, index) in steps" :key="item.id" class="flex min-w-0 flex-1 items-center gap-2">
                <button
                    type="button"
                    class="flex min-w-0 items-center gap-2 rounded-lg px-1 py-1 text-left focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                    :class="item.id <= maxReached ? 'cursor-pointer' : 'cursor-default'"
                    :disabled="item.id > maxReached"
                    :aria-current="item.id === current ? 'step' : undefined"
                    @click="select(item.id)"
                >
                    <span
                        class="grid size-8 shrink-0 place-items-center rounded-full text-sm font-semibold"
                        :class="indicatorClass(item.id)"
                    >
                        <Icon v-if="item.id < current" icon="material-symbols:check-rounded" class="size-4" aria-hidden="true" />
                        <span v-else>{{ item.id }}</span>
                    </span>
                    <span class="min-w-0 text-sm leading-5" :class="titleClass(item.id)">{{ item.label }}</span>
                </button>
                <span
                    v-if="index < steps.length - 1"
                    class="h-px min-w-4 flex-1"
                    :class="item.id < current ? 'bg-primary' : 'bg-list-border'"
                    aria-hidden="true"
                />
            </li>
        </ol>
        <p class="sr-only">{{ currentStatus }}</p>
    </nav>
</template>

<script lang="ts" setup>
    import { computed } from 'vue';
    import { Icon } from '@iconify/vue';

    defineOptions({ name: 'wizard-stepper' });

    const props = defineProps<{
        steps: { id: number; label: string }[];
        current: number;
        maxReached: number;
        label: string;
        compactLabel: string;
        currentStatus: string;
    }>();

    const emit = defineEmits<{
        select: [step: number];
    }>();

    const current = computed(() => props.current);

    function indicatorClass(id: number): string {
        if (id < props.current) return 'bg-primary-light text-primary';
        if (id === props.current) return 'bg-primary text-on-brand';
        return 'border border-list-border bg-list-surface text-list-text-muted';
    }

    function titleClass(id: number): string {
        if (id === props.current) return 'font-semibold text-list-text';
        if (id < props.current) return 'font-medium text-primary';
        return 'font-medium text-list-text-muted';
    }

    function select(step: number): void {
        if (step <= props.maxReached) emit('select', step);
    }
</script>
