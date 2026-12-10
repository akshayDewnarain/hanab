<template>
    <div class="flex flex-col gap-3 rounded-xl bg-[color-mix(in_srgb,var(--color-header-fade,#f6f9fe)_78%,white)] px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-[8rem] flex-1">
            <p class="m-0 text-sm font-semibold text-list-text">{{ t('FORM_PREVIEW') }}</p>
            <p class="m-0 mt-0.5 text-xs leading-5 text-list-text-muted">{{ t(captionKey) }}</p>
        </div>
        <div
            class="flex min-w-0 max-w-full items-center gap-2.5 rounded-xl border px-3 py-2 shadow-[0_8px_20px_-16px_rgba(15,23,42,0.45)] transition-colors duration-200 motion-reduce:transition-none sm:max-w-[16rem]"
            :style="cardStyle"
        >
            <span class="grid size-9 shrink-0 place-items-center rounded-full text-xs font-semibold" :style="markStyle" aria-hidden="true">
                {{ initial }}
            </span>
            <span class="min-w-0">
                <span class="block truncate text-sm font-semibold">{{ title }}</span>
                <span v-if="detail" class="block truncate text-xs opacity-80">{{ detail }}</span>
            </span>
        </div>
    </div>
</template>

<script lang="ts" setup>
    import { computed } from 'vue';
    import { useI18n } from 'vue-i18n';

    const props = withDefaults(
        defineProps<{
            formData?: Record<string, unknown>;
            options?: unknown;
            modelValue?: unknown;
            error?: string;
            captionKey: string;
            nameField?: string;
            codeField?: string;
            descriptionField?: string;
            backgroundField?: string;
            textField?: string;
            borderField?: string;
            emptyKey?: string;
        }>(),
        {
            formData: () => ({}),
            nameField: 'name',
            codeField: 'code',
            descriptionField: 'description',
            backgroundField: 'label_background_color',
            textField: 'label_text_color',
            borderField: 'label_border_color',
            emptyKey: 'FORM_PREVIEW_EMPTY',
        },
    );

    const { t } = useI18n();
    const HEX = /^#(?:[0-9A-Fa-f]{3}|[0-9A-Fa-f]{6})$/;

    function text(field: string): string {
        const value = props.formData?.[field];
        return typeof value === 'string' ? value.trim() : '';
    }

    function color(field: string, fallback: string): string {
        const value = text(field);
        return HEX.test(value) ? value : fallback;
    }

    const title = computed(() => text(props.nameField) || t(props.emptyKey));
    const detail = computed(() => text(props.descriptionField) || text(props.codeField));
    const initial = computed(() => {
        const source = text(props.codeField) || text(props.nameField) || t(props.emptyKey);
        return source.slice(0, 1).toUpperCase();
    });
    const cardStyle = computed(() => ({
        backgroundColor: color(props.backgroundField, '#f8fafc'),
        color: color(props.textField, '#1e293b'),
        borderColor: color(props.borderField, '#e2e8f0'),
    }));
    const markStyle = computed(() => ({
        backgroundColor: color(props.textField, '#00416e'),
        color: color(props.backgroundField, '#ffffff'),
    }));
</script>
