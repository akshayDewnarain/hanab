<template>
    <div>
        <div class="flex items-start gap-3">
            <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-primary-light text-primary" aria-hidden="true">
                <Icon class="size-[18px]" :icon="headerIcon || 'material-symbols:edit-square-outline-rounded'" />
            </span>
            <div class="min-w-0 flex-1">
                <h2 class="text-[15px] font-semibold text-list-text">{{ t(options.label) }}</h2>
                <p v-if="descriptionKey" class="mt-0.5 text-sm leading-5 text-list-text-muted">
                    {{ t(descriptionKey) }}
                </p>
            </div>
        </div>

        <div v-if="headerTrailingFields.length" class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-end">
            <div v-for="field in headerTrailingFields" :key="field.options.name" class="min-w-0">
                <component
                    :is="field.getComponent()"
                    :activity-id="activityId"
                    :error="resolveFieldError(field.options.name)"
                    :form-data="formData"
                    :get-field-value="getFieldValue"
                    :model-value="coerceModel(field.options.name, formData?.[field.options.name])"
                    :options="mergedFieldOptions(field)"
                    :set-field-value="setFieldValue"
                    @blur="() => resolveMarkTouched(field.options.name)"
                    @update:modelValue="onFieldUpdate(field.options.name, $event)"
                />
            </div>
        </div>

        <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
            <div
                v-for="field in gridFields"
                :key="field.options.name"
                :class="fieldCellClass(field)"
            >
                <component
                    :is="field.getComponent()"
                    :activity-id="activityId"
                    :error="resolveFieldError(field.options.name)"
                    :form-data="formData"
                    :get-field-value="getFieldValue"
                    :model-value="coerceModel(field.options.name, formData?.[field.options.name])"
                    :options="mergedFieldOptions(field)"
                    :set-field-value="setFieldValue"
                    @blur="() => resolveMarkTouched(field.options.name)"
                    @update:modelValue="onFieldUpdate(field.options.name, $event)"
                />
            </div>
        </div>

        <p v-if="error" class="mt-2 text-xs text-error">{{ error }}</p>
    </div>
</template>

<script lang="ts" setup>
    import { computed, defineComponent, inject } from 'vue';
    import { Icon } from '@iconify/vue';
    import { useI18n } from 'vue-i18n';
    import type BaseInputField from '@/modules/models/support/inputs/BaseInputField';
    import type { BaseInputFieldOptions } from '@/modules/types/support/inputs/BaseInputFieldOptions.ts';
    import {
        formBuilderGetFieldErrorKey,
        formBuilderMarkFieldTouchedKey,
    } from '@/composables/forms/formBuilderFieldContext';

    defineComponent({ name: 'UserDetailFieldsSection' });

    const props = defineProps<{
        options: BaseInputFieldOptions;
        descriptionKey?: string;
        headerIcon?: string;
        embeddedFields?: BaseInputField[];
        error?: string;
        modelValue?: unknown;
        formData?: Record<string, unknown>;
        setFieldValue?: (name: string, value: unknown) => void;
        getFieldValue?: (name: string) => unknown;
        activityId?: number;
        /** Kept so existing schematics stay valid. Fields no longer sit in a nested box. */
        elevateInputSurfaces?: boolean;
        /** Field names rendered in the section header row (e.g. active toggle beside the title). */
        headerTrailingFieldNames?: string[];
    }>();

    const { t } = useI18n();

    const injectedGetFieldError = inject(formBuilderGetFieldErrorKey);
    const injectedMarkTouched = inject(formBuilderMarkFieldTouchedKey);

    function resolveFieldError(name: string): string | undefined {
        return injectedGetFieldError?.(name);
    }

    function resolveMarkTouched(name: string): void {
        injectedMarkTouched?.(name);
    }

    const fieldsResolved = computed(() => props.embeddedFields ?? []);

    const headerTrailingNameSet = computed(() => new Set(props.headerTrailingFieldNames ?? []));

    const headerTrailingFields = computed((): BaseInputField[] => {
        const order = props.headerTrailingFieldNames ?? [];
        const map = new Map(fieldsResolved.value.map((f) => [f.options.name, f]));
        return order.map((n) => map.get(n)).filter((f): f is BaseInputField => f != null);
    });

    const gridFields = computed(() =>
        fieldsResolved.value.filter((f) => !headerTrailingNameSet.value.has(f.options.name)),
    );

    function isWide(field: BaseInputField): boolean {
        const name = field.options.name;
        return (
            name === 'address'
            || name === 'description'
            || name === 'is_active'
            || name === 'employee_number'
            || name === 'last_name'
            || name === 'introduction'
            || 'toggleTone' in field.options
        );
    }

    function fieldCellClass(field: BaseInputField): string {
        const wide = isWide(field);
        const toggle = 'toggleTone' in field.options || field.options.name === 'is_active' || field.options.name === 'active';
        return [wide ? 'md:col-span-2' : '', toggle ? 'border-t border-list-border pt-4' : ''].filter(Boolean).join(' ');
    }

    function mergedFieldOptions(field: BaseInputField): BaseInputFieldOptions {
        return {
            ...field.options,
            readonly: Boolean(props.options.readonly) || Boolean(field.options.readonly),
        } as BaseInputFieldOptions;
    }

    function coerceModel(name: string, raw: unknown): unknown {
        if (name === 'active' || name === 'is_active') {
            if (raw === true || raw === 1 || raw === '1') return true;
            if (raw === false || raw === 0 || raw === '0') return false;
            if (raw === undefined || raw === null) return false;
            return Boolean(raw);
        }
        if (raw !== undefined && raw !== null) return raw;
        if (name === 'role_id') return null;
        return '';
    }

    function onFieldUpdate(name: string, value: unknown): void {
        props.setFieldValue?.(name, value);
    }
</script>
