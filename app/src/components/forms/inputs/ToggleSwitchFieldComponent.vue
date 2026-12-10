<template>
    <div class="flex items-start gap-3">
        <ToggleSwitch
            :id="options.name"
            v-model="value"
            class="mt-0.5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
            :disabled="options.disabled || options.readonly"
            :tone="options.toggleTone ?? 'neutral'"
        />
        <div class="min-w-0">
            <label :for="options.name" class="flex items-center gap-1.5 text-sm font-semibold text-list-text">
                <span>{{ t(options.label) }}</span>
                <span v-if="options.required" class="font-bold text-error">*</span>
            </label>
            <p v-if="options.hintKey" class="mt-0.5 text-sm leading-5 text-list-text-muted">{{ t(options.hintKey) }}</p>
            <Collapse :duration="500" :max-height="'50px'" :show="!!error">
                <div v-if="error" class="mt-1 text-xs text-error">
                    {{ t(error) }}
                </div>
            </Collapse>
        </div>
    </div>
</template>

<script lang="ts" setup>
    import { computed, defineComponent } from 'vue';
    import type { ToggleFieldOptions } from '@/modules/types/support/inputs/ToggleFieldOptions.ts';
    import Collapse from '@/components/transitions/Collapse.vue';
    import ToggleSwitch from '@/components/inputs/ToggleSwitch.vue';
    import { useI18n } from 'vue-i18n';

    defineComponent({
        name: 'ToggleSwitchFieldComponent',
    });

    const props = defineProps<{
        options: ToggleFieldOptions;
        error?: string;
        modelValue: boolean;
    }>();

    const { t } = useI18n();
    const emit = defineEmits<{
        (e: 'update:modelValue', v: boolean): void;
        (e: 'blur'): void;
    }>();

    const value = computed({
        get: () => props.modelValue,
        set: (v: boolean) => emit('update:modelValue', v),
    });
</script>
