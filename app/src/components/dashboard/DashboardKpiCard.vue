<template>
    <component
        :is="interactive ? 'button' : 'article'"
        :type="interactive ? 'button' : undefined"
        class="flex min-h-[8.5rem] w-full flex-col rounded-2xl border border-list-border bg-list-surface p-4 text-left shadow-[0_10px_28px_-22px_rgba(15,23,42,0.55)]"
        :class="interactive ? 'cursor-pointer transition-[transform,box-shadow] duration-200 hover:-translate-y-px hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary motion-reduce:transition-none motion-reduce:hover:translate-y-0' : ''"
        @click="interactive ? emit('select') : undefined"
    >
        <span class="flex items-start gap-3">
            <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-primary-light text-primary" aria-hidden="true">
                <slot name="icon" />
            </span>
            <span class="min-w-0">
                <span class="block text-3xl font-semibold tabular-nums leading-none text-list-text">{{ value }}</span>
                <span class="mt-1 block text-sm font-medium text-list-text-muted">{{ label }}</span>
            </span>
        </span>
        <span v-if="change" class="mt-4 flex items-center gap-2">
            <span class="inline-flex items-center gap-0.5 rounded-full px-1.5 py-0.5 text-xs font-semibold tabular-nums" :class="pillClass">
                <Icon class="size-3.5" :icon="icon" aria-hidden="true" />
                {{ deltaLabel }}
            </span>
            <span class="text-xs text-list-text-muted">{{ caption }}</span>
        </span>
        <span v-else-if="hint" class="mt-4 text-xs leading-5 text-list-text-muted">{{ hint }}</span>
    </component>
</template>

<script lang="ts" setup>
    import { computed } from 'vue';
    import { Icon } from '@iconify/vue';
    import { useI18n } from 'vue-i18n';

    defineOptions({ name: 'DashboardKpiCard' });

    const props = defineProps<{
        label: string;
        value: string | number;
        hint?: string;
        /** Counts for this period and the previous one. Omit when there is no comparison. */
        change?: { current: number; previous: number } | null;
        interactive?: boolean;
    }>();

    const emit = defineEmits<{ select: [] }>();

    const { t, locale } = useI18n();

    const delta = computed(() => (props.change ? props.change.current - props.change.previous : 0));

    const tone = computed(() => {
        if (delta.value > 0) return 'positive';
        if (delta.value < 0) return 'negative';
        return 'neutral';
    });

    const pillClass = computed(() => {
        if (tone.value === 'positive') return 'bg-success-light text-success';
        if (tone.value === 'negative') return 'bg-[color-mix(in_srgb,var(--color-error)_12%,var(--color-list-surface))] text-error';
        return 'bg-list-canvas text-list-text-muted';
    });

    const icon = computed(() => {
        if (tone.value === 'positive') return 'material-symbols:arrow-upward-rounded';
        if (tone.value === 'negative') return 'material-symbols:arrow-downward-rounded';
        return 'material-symbols:arrow-right-alt-rounded';
    });

    const deltaLabel = computed(() => {
        const formatted = new Intl.NumberFormat(locale.value === 'nl' ? 'nl-NL' : 'en-GB', { signDisplay: 'exceptZero' }).format(delta.value);
        return formatted;
    });

    const caption = computed(() => {
        if (!props.change || delta.value === 0) return t('DASHBOARD_PERIOD_UNCHANGED');
        const previous = props.change.previous;
        if (previous <= 0) return t('DASHBOARD_PERIOD_COMPARE');
        const percent = (delta.value / previous) * 100;
        const formatted = new Intl.NumberFormat(locale.value === 'nl' ? 'nl-NL' : 'en-GB', {
            signDisplay: 'exceptZero',
            maximumFractionDigits: 1,
        }).format(percent);
        return t('DASHBOARD_PERIOD_PERCENT', { percent: `${formatted}%` });
    });
</script>
