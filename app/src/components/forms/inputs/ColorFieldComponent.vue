<template>
    <div class="flex flex-col gap-1">
        <label :for="options.name" class="text-sm font-medium text-list-text">
            {{ t(options.label) }}
            <span v-if="options.required" class="font-bold text-error">*</span>
        </label>
        <div
            class="flex h-10 items-center gap-2 rounded-lg border bg-list-surface px-2 transition-[border-color,box-shadow] duration-150 focus-within:border-primary focus-within:ring-2 focus-within:ring-primary/20"
            :class="error ? 'border-error' : 'border-list-border'"
        >
            <label class="relative grid size-6 shrink-0 cursor-pointer overflow-hidden rounded-md border border-list-border">
                <span class="absolute inset-0 transition-colors duration-200 motion-reduce:transition-none" :style="{ background: safeColor }" />
                <input
                    class="absolute inset-0 cursor-pointer opacity-0"
                    type="color"
                    :aria-label="t(options.label)"
                    :value="safeColor"
                    @input="setColor(($event.target as HTMLInputElement).value)"
                />
            </label>
            <input
                :id="options.name"
                :value="modelValue ?? ''"
                type="text"
                maxlength="7"
                spellcheck="false"
                autocomplete="off"
                class="h-full min-w-0 flex-1 border-0 bg-transparent font-mono text-sm text-list-text uppercase outline-none"
                :placeholder="t(options.placeholder ?? 'ORGANIZATION_LEVEL_COLOR_PLACEHOLDER')"
                :aria-invalid="error ? true : undefined"
                @input="setColor(($event.target as HTMLInputElement).value)"
                @blur="$emit('blur')"
            />
        </div>
        <div
            v-if="options.showSample !== false"
            class="overflow-hidden rounded-xl border border-list-border bg-list-surface shadow-[0_8px_20px_-16px_rgba(15,23,42,0.45)] transition-[border-color] duration-200 motion-reduce:transition-none"
            :style="{ borderTopColor: safeColor, borderTopWidth: '4px' }"
        >
            <div class="flex items-center gap-2.5 px-3 py-2.5">
                <span
                    class="grid size-8 place-items-center rounded-full text-[11px] font-semibold text-white transition-colors duration-200 motion-reduce:transition-none"
                    :style="{ background: safeColor }"
                    aria-hidden="true"
                >
                    {{ initials }}
                </span>
                <span class="min-w-0">
                    <span class="block text-sm font-semibold text-list-text">{{ t('LEVEL_COLOR_SAMPLE') }}</span>
                    <span class="block font-mono text-xs text-list-text-muted uppercase">{{ safeColor }}</span>
                </span>
            </div>
        </div>
        <p v-if="error" class="text-xs text-error">{{ t(error) }}</p>
    </div>
</template>

<script setup lang="ts">
    import { computed } from 'vue';
    import { useI18n } from 'vue-i18n';
    import type { InputFieldOptions } from '@/modules/types/support/inputs/InputFieldOptions.ts';

    const props = defineProps<{
        options: InputFieldOptions;
        error?: string;
        modelValue: string | null;
    }>();

    const emit = defineEmits<{
        'update:modelValue': [value: string | null];
        blur: [];
    }>();

    const { t } = useI18n();
    const HEX = /^#[0-9A-Fa-f]{6}$/;
    const safeColor = computed(() => {
        const value = (props.modelValue ?? '').trim();
        return HEX.test(value) ? value : '#8B95A4';
    });
    const initials = computed(() => t('LEVEL_COLOR_SAMPLE').slice(0, 1).toUpperCase());

    function setColor(value: string): void {
        emit('update:modelValue', value.trim());
    }
</script>
