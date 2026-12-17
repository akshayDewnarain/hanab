<template>
    <form class="flex flex-col" @submit.prevent>
        <section v-for="group in groups" :key="group.id" class="border-b border-list-border px-5 py-4 last:border-b-0">
            <header v-if="group.title" class="mb-3 flex items-start gap-3">
                <span v-if="group.icon" class="grid size-9 shrink-0 place-items-center rounded-lg bg-primary-light text-primary">
                    <Icon class="size-4" :icon="group.icon" aria-hidden="true" />
                </span>
                <div class="min-w-0">
                    <h3 class="m-0 text-sm font-semibold text-list-text">{{ t(group.title) }}</h3>
                    <p v-if="group.description" class="m-0 mt-0.5 text-sm leading-5 text-list-text-muted">{{ t(group.description) }}</p>
                </div>
            </header>
            <div class="grid grid-cols-12 gap-3">
                <component
                    :is="field.getComponent()"
                    v-for="field in group.fields"
                    :key="field.options.name"
                    :class="getFieldClass(field)"
                    :error="validator?.getError(field.options.name)"
                    :modelValue="formData[field.options.name]"
                    :options="displayOptions(field)"
                    v-bind="extraProps(field)"
                    @blur="() => validator?.markTouched(field.options.name)"
                    @update:modelValue="(val: unknown) => handleInput(field, val)"
                />
            </div>
        </section>
    </form>
</template>

<script lang="ts" setup>
    import { computed, defineComponent, nextTick, onMounted, reactive, ref } from 'vue';
    import { useI18n } from 'vue-i18n';
    import { Icon } from '@iconify/vue';
    import type { EntityModalProps } from '@/modules/types/support/modals/EntityModalProps.ts';
    import type Model from '@/modules/models/support/Model.ts';
    import type { ModelConstructor } from '@/modules/types/support/models/ModelConstructor.ts';
    import BaseInputField from '@/modules/models/support/inputs/BaseInputField.ts';
    import { useFormValidator } from '@/composables/forms/useFormValidator';
    import { FieldWidth } from '@/modules/enums/support/inputs/FieldWidth.ts';
    import { useModalComponent } from '@/composables/modals/useModalComponent';
    import { useModalService } from '@/composables/useModalService';
    import { useToastService } from '@/composables/useToastService';
    import ConfirmationModal from '@/components/modals/content-modals/ConfirmationModal.vue';
    import { ModalType } from '@/modules/enums/support/modals/ModalType.ts';
    import { ModalResultType } from '@/modules/enums/support/modals/ModalResultType.ts';
    import { ModalVariant } from '@/modules/enums/support/modals/ModalVariant.ts';
    import { ModalActionType } from '@/modules/enums/support/modals/ModalActionType.ts';
    import { ModalActionTarget } from '@/modules/enums/support/modals/ModalActionTarget.ts';
    import { fieldServiceErrorKey } from '@/modules/field-service/validation';

    defineComponent({
        name: 'EntityModal',
    });

    const props = defineProps<{
        props: EntityModalProps;
    }>();

    const { t } = useI18n();
    const modelInstance = new props.props.model();
    const fields = ref<BaseInputField[]>([]);
    const formData = reactive<Record<string, unknown>>({});
    const validator = ref<ReturnType<typeof useFormValidator>>();
    const toastService = useToastService();
    const modalService = useModalService();
    let initialSnapshot = '';

    const { notifyAccepted, notifyDismissed } = useModalComponent({
        name: `MODAL_ENTITY_${props.props.entity}`,
    });

    type SectionGroup = {
        id: string;
        title: string;
        description: string;
        icon: string;
        fields: BaseInputField[];
    };

    const groups = computed<SectionGroup[]>(() => {
        const result: SectionGroup[] = [];
        let current: SectionGroup = { id: 'default', title: '', description: '', icon: '', fields: [] };
        for (const field of fields.value) {
            const section = field.options.section;
            if (section && section.id !== current.id) {
                if (current.fields.length) result.push(current);
                current = {
                    id: section.id,
                    title: section.title,
                    description: section.description ?? '',
                    icon: section.icon ?? '',
                    fields: [],
                };
            }
            current.fields.push(field);
        }
        if (current.fields.length) result.push(current);
        return result;
    });

    function getData(): Record<string, unknown> {
        const record = { ...formData };
        for (const field of fields.value) {
            if (field.isExcludedFromForm()) delete record[field.options.name];
        }
        return {
            model: props.props.model,
            record,
        };
    }

    function isValidForAccept(): boolean {
        if (!validator.value) return false;
        const valid = validator.value.validateAll();
        if (!valid) {
            toastService.warning('ERROR_FORM_VALIDATION_NOT_PASSED');
            void nextTick(() => {
                document.querySelector<HTMLElement>('[role="dialog"] [aria-invalid="true"]')?.scrollIntoView({ block: 'center' });
                document.querySelector<HTMLElement>('[role="dialog"] [aria-invalid="true"]')?.focus();
            });
        }
        return valid;
    }

    function applyServerErrors(error: unknown): boolean {
        const data = (error as { response?: { status?: number; data?: { errors?: Record<string, string[]> } } }).response;
        if (!validator.value || data?.status === 401 || data?.status === 403) return false;
        const errors = data?.data?.errors;
        if (!errors) return false;
        const next: Record<string, string> = {};
        for (const [field, messages] of Object.entries(errors)) {
            const message = messages?.[0];
            next[field] = fieldServiceErrorKey(field, message) ?? message ?? 'WORK_ORDER_SAVE_FAILED';
        }
        const applied = validator.value.setServerErrors(next);
        if (applied.length) {
            void nextTick(() => {
                document.querySelector<HTMLElement>('[role="dialog"] .text-error')?.scrollIntoView({ block: 'center' });
            });
        }
        return applied.length > 0;
    }

    function isDirty(): boolean {
        return JSON.stringify(formData) !== initialSnapshot;
    }

    async function allowDismiss(): Promise<boolean> {
        if (!isDirty()) return true;
        const result = await modalService.open({
            title: 'FORM_DISCARD_TITLE',
            type: ModalType.SLIDE_IN_TOP_CENTER,
            component: ConfirmationModal,
            props: {
                message: 'FORM_DISCARD_BODY',
                variant: ModalVariant.WARNING,
            },
            actions: [
                {
                    type: ModalResultType.DISMISS,
                    name: 'GENERAL_CANCEL',
                    variant: ModalActionType.DISMISS,
                    target: ModalActionTarget.CANCEL,
                },
                {
                    type: ModalResultType.ACCEPT,
                    name: 'FORM_DISCARD_CONFIRM',
                    variant: ModalActionType.DANGER,
                    target: ModalActionTarget.DELETE,
                },
            ],
        });
        return result.type === ModalResultType.ACCEPT;
    }

    function handleInput(field: BaseInputField, value: unknown) {
        formData[field.options.name] = value;
    }

    function displayOptions(field: BaseInputField): BaseInputField['options'] {
        if (!field.options.hideSampleInDrawer) return field.options;
        return { ...field.options, showSample: false };
    }

    function extraProps(field: BaseInputField): Record<string, unknown> {
        const extra = field.getExtraProps(modelInstance);
        if (field.options.bindFormData) extra.formData = formData;
        return extra;
    }

    function getFieldClass(field: BaseInputField): string {
        switch (field.options.width ?? 'w-full') {
            case FieldWidth.HALF:
                return 'col-span-12 sm:col-span-6';
            case FieldWidth.THIRD:
                return 'col-span-12 sm:col-span-4';
            case FieldWidth.QUARTER:
                return 'col-span-12 sm:col-span-3';
            case FieldWidth.THIRD_QUARTER:
                return 'col-span-12 sm:col-span-9';
            default:
                return 'col-span-12';
        }
    }

    defineExpose({
        isValidForAccept,
        notifyAccepted,
        notifyDismissed,
        getData,
        allowDismiss,
        applyServerErrors,
    });

    onMounted(async () => {
        fields.value = modelInstance.inputFields().filter((field: BaseInputField) => !field.options.hideInCreate);

        const modelCtor = props.props.model as ModelConstructor<unknown> & {
            hydrateForCreate?: (instance: Model<unknown>) => Promise<void>;
        };
        if (typeof modelCtor.hydrateForCreate === 'function') {
            await modelCtor.hydrateForCreate(modelInstance);
        }

        for (const field of fields.value) {
            formData[field.options.name] = props.props.record?.[field.options.name] ?? field.options.defaultValue ?? '';
        }
        initialSnapshot = JSON.stringify(formData);
        validator.value = useFormValidator(fields.value, formData);
    });
</script>
