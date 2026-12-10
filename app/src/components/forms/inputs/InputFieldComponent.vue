<template>
    <div class="flex flex-col gap-1">
        <label :for="options.name" class="text-sm font-medium text-list-text">
            {{ t(options.label) }}
            <span v-if="options.required" class="font-bold text-error">*</span>
        </label>

        <input
            :id="options.name"
            v-model="value"
            :aria-describedby="error ? `${options.name}-error` : undefined"
            :aria-invalid="error ? true : undefined"
            :autocomplete="options.autocomplete"
            :disabled="options.disabled"
            :name="options.name"
            :placeholder="t(options.placeholder ?? 'GENERAL_PLACEHOLDER')"
            :readonly="options.readonly"
            :type="'text'"
            class="input-base h-10"
            :class="error ? '!border-error' : ''"
            @blur="$emit('blur')"
        />
        <Collapse :duration="500" :max-height="'50px'" :show="!!error">
            <div v-if="error" :id="`${options.name}-error`" class="ml-0.5 text-xs text-error">
                {{ t(error) }}
            </div>
        </Collapse>
    </div>
</template>

<script lang="ts" setup>
    import { computed, defineComponent } from 'vue';
    import type { InputFieldOptions } from '@/modules/types/support/inputs/InputFieldOptions.ts';
    import Collapse from '@/components/transitions/Collapse.vue';
    import { useI18n } from 'vue-i18n';

    defineComponent({
        name: 'FieldInput',
    });

    const props = defineProps<{
        options: InputFieldOptions;
        error?: string;
        modelValue: string | null;
    }>();

    const { t } = useI18n();

    const emit = defineEmits<{
        (e: 'update:modelValue', v: string | null): void;
        (e: 'blur'): void;
    }>();

    const value = computed({
        get: () => props.modelValue,
        set: (v: string | null) => emit('update:modelValue', v),
    });
</script>
