<template>
    <span
        class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-semibold"
        :class="positive ? 'bg-success-light text-success' : 'bg-[color-mix(in_srgb,var(--color-error)_12%,var(--color-list-surface))] text-error'"
    >
        <Icon class="size-3.5" :icon="positive ? 'material-symbols:check-circle-outline-rounded' : 'material-symbols:cancel-outline-rounded'" aria-hidden="true" />
        {{ label }}
    </span>
</template>

<script lang="ts" setup>
    import { Icon } from '@iconify/vue';
    import { computed } from 'vue';
    import { useI18n } from 'vue-i18n';

    defineOptions({ name: 'BooleanComponent' });

    const props = defineProps<{
        value: boolean | number | string | null;
        options?: Record<string, string>;
    }>();

    const { t } = useI18n();
    const positive = computed(() => props.value === true || props.value === 1 || props.value === '1' || props.value === 'true');
    const label = computed(() => {
        if (props.options?.tone === 'status') return positive.value ? t('GENERAL_ACTIVE') : t('GENERAL_INACTIVE');
        return positive.value ? t('GENERAL_YES') : t('GENERAL_NO');
    });
</script>
