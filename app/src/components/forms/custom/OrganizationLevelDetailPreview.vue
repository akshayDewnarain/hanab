<template>
    <div>
        <div class="flex items-start gap-3">
            <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-primary-light text-primary" aria-hidden="true">
                <Icon class="size-[18px]" icon="material-symbols:preview-outline" />
            </span>
            <div class="min-w-0 flex-1">
                <h2 class="text-[15px] font-semibold text-list-text">{{ t('LEVEL_DETAIL_PREVIEW_TITLE') }}</h2>
                <p class="mt-0.5 text-sm leading-5 text-list-text-muted">{{ t('LEVEL_DETAIL_PREVIEW_DESCRIPTION') }}</p>
            </div>
        </div>
        <div class="mt-4 rounded-xl border border-list-border bg-[color-mix(in_srgb,var(--color-primary)_5%,var(--color-list-canvas))] px-4 py-8">
            <div
                class="mx-auto w-full max-w-xs overflow-hidden rounded-xl border border-list-border bg-list-surface shadow-[0_12px_28px_-18px_rgba(15,23,42,0.45)] transition-[border-color] duration-200 motion-reduce:transition-none"
                :style="{ borderTopColor: color, borderTopWidth: '4px' }"
            >
                <div class="px-4 py-4">
                    <p class="text-[11px] font-semibold tracking-wide text-list-text-muted uppercase">{{ t('ORGANIZATION_LEVEL') }}</p>
                    <p class="mt-1 text-base font-semibold text-list-text">{{ name }}</p>
                </div>
            </div>
        </div>
        <p class="mt-3 text-xs leading-5 text-list-text-muted">{{ t('LEVEL_DETAIL_PREVIEW_NOTE') }}</p>
    </div>
</template>

<script lang="ts" setup>
    import { computed } from 'vue';
    import { Icon } from '@iconify/vue';
    import { useI18n } from 'vue-i18n';
    import type { BaseInputFieldOptions } from '@/modules/types/support/inputs/BaseInputFieldOptions.ts';

    const props = defineProps<{
        options: BaseInputFieldOptions;
        formData?: Record<string, unknown>;
    }>();

    const { t } = useI18n();
    const HEX = /^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/;
    const name = computed(() => {
        const value = typeof props.formData?.name === 'string' ? props.formData.name.trim() : '';
        return value || t('LEVEL_DETAIL_PREVIEW_PLACEHOLDER');
    });
    const color = computed(() => {
        const value = typeof props.formData?.color === 'string' ? props.formData.color.trim() : '';
        return HEX.test(value) ? value : '#8B95A4';
    });
</script>
