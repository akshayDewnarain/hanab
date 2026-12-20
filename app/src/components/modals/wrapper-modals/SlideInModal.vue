<template>
    <div class="fixed inset-0 flex justify-end bg-black/20 backdrop-blur-sm">
        <SlideInRightToLeft
            enter-active="transform 280ms cubic-bezier(0.22, 1, 0.36, 1), opacity 200ms ease"
            enter-from="translateX(100%)"
            leave-active="transform 240ms cubic-bezier(0.22, 1, 0.36, 1), opacity 180ms ease"
            leave-to="translateX(100%)"
        >
            <div
                v-show="visible"
                ref="modalRef"
                class="relative flex h-full w-[min(42rem,100vw)] max-w-full flex-col bg-list-surface shadow-[0_24px_60px_-28px_rgba(15,23,42,0.55)]"
                role="dialog"
                aria-modal="true"
                :aria-labelledby="titleId"
            >
                <header class="relative isolate shrink-0 overflow-hidden border-b border-list-border bg-[linear-gradient(115deg,color-mix(in_srgb,var(--color-header-fade,#f6f9fe)_82%,white)_0%,var(--color-list-surface)_62%)] px-5 py-4">
                    <svg class="pointer-events-none absolute inset-0 z-0 h-full w-full" viewBox="0 0 800 150" preserveAspectRatio="none" aria-hidden="true" focusable="false">
                        <path d="M345 150 C470 92 565 17 800 -14 L800 150 Z" class="fill-[var(--color-header-wave,#dceaf9)] opacity-70" />
                        <path d="M575 150 C642 85 725 49 800 38 L800 150 Z" class="fill-[var(--color-header-wave-deep,#c6ddf5)] opacity-50" />
                    </svg>
                    <div class="relative z-[1] flex items-start gap-3">
                        <span v-if="modal.headerIcon" class="grid size-11 shrink-0 place-items-center rounded-xl bg-primary-light text-primary">
                            <Icon class="size-5" :icon="modal.headerIcon" aria-hidden="true" />
                        </span>
                        <div class="min-w-0 flex-1 pr-8">
                            <h2 :id="titleId" class="m-0 text-xl font-semibold text-list-text">{{ t(modal.title) }}</h2>
                            <p v-if="modal.subtitle" class="m-0 mt-0.5 text-sm text-list-text-muted">{{ t(modal.subtitle) }}</p>
                        </div>
                        <button
                            type="button"
                            class="absolute top-0 right-0 inline-flex size-9 cursor-pointer items-center justify-center rounded-lg text-list-text-muted transition-colors duration-200 hover:bg-list-canvas hover:text-list-text focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                            :aria-label="t('GENERAL_CLOSE')"
                            @click="handleAction({ name: 'GENERAL_DISMISS', type: ModalResultType.DISMISS, variant: ModalActionType.DISMISS, target: ModalActionTarget.CANCEL })"
                        >
                            <Icon class="size-5" icon="material-symbols:close-rounded" aria-hidden="true" />
                        </button>
                    </div>
                </header>

                <div class="min-h-0 flex-1 overflow-y-auto">
                    <component :is="modal.component" v-if="modal.component" ref="modalComponentRef" :props="modal.props" />
                </div>

                <footer
                    v-if="modal.actions?.length"
                    class="flex shrink-0 items-center justify-between gap-3 border-t border-list-border bg-list-surface px-5 py-3 pb-[max(0.75rem,env(safe-area-inset-bottom))]"
                >
                    <div class="flex gap-2">
                        <button
                            v-for="action in dismissActions"
                            :key="action.name"
                            type="button"
                            class="inline-flex h-10 cursor-pointer items-center rounded-lg border border-list-border px-4 text-sm font-medium text-list-text transition-colors duration-200 hover:border-primary hover:text-primary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary disabled:cursor-not-allowed disabled:opacity-60"
                            :disabled="saving"
                            @click="handleAction(action)"
                        >
                            {{ t(action.name) }}
                        </button>
                    </div>
                    <div class="flex gap-2">
                        <button
                            v-for="action in acceptActions"
                            :key="action.name"
                            type="button"
                            class="inline-flex h-10 cursor-pointer items-center gap-1.5 rounded-lg bg-primary px-4 text-sm font-semibold text-on-brand transition-colors duration-200 hover:bg-highlight-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary disabled:cursor-not-allowed disabled:opacity-60"
                            :disabled="saving"
                            @click="handleAction(action)"
                        >
                            <Icon v-if="saving" class="size-4 animate-spin motion-reduce:animate-none" icon="material-symbols:progress-activity" aria-hidden="true" />
                            <Icon v-else class="size-4" icon="material-symbols:save-outline-rounded" aria-hidden="true" />
                            {{ saving ? t('FORM_SAVING') : t(action.name) }}
                        </button>
                    </div>
                </footer>
            </div>
        </SlideInRightToLeft>
    </div>
</template>

<script lang="ts" setup>
    import { computed, defineComponent, nextTick, onMounted, onUnmounted, ref, useId } from 'vue';
    import SlideInRightToLeft from '@/components/transitions/SlideInRightToLeft.vue';
    import { useI18n } from 'vue-i18n';
    import type { ModalAction } from '@/modules/types/support/modals/ModalAction.ts';
    import type { ModalProps } from '@/modules/types/support/modals/ModalProps.ts';
    import { Icon } from '@iconify/vue';
    import { ModalResultType } from '@/modules/enums/support/modals/ModalResultType.ts';
    import { ModalActionType } from '@/modules/enums/support/modals/ModalActionType.ts';
    import { ModalActionTarget } from '@/modules/enums/support/modals/ModalActionTarget.ts';
    import { useWrapperModalComponent } from '@/composables/modals/useWrapperModalComponent';

    defineComponent({
        name: 'SlideInModal',
    });

    const props = defineProps<{
        modal: ModalProps;
    }>();

    const modalComponentRef = ref<InstanceType<any> | null>(null);
    const saving = ref(false);
    const titleId = useId();
    const { t } = useI18n();
    const { handleClick, visible, modalRef } = useWrapperModalComponent(props.modal, modalComponentRef, 280);
    let restoreFocus: HTMLElement | null = null;

    const dismissActions = computed(() => props.modal.actions?.filter((action: ModalAction) => action.type === ModalResultType.DISMISS));
    const acceptActions = computed(() => props.modal.actions?.filter((action: ModalAction) => action.type === ModalResultType.ACCEPT));

    const handleAction = async (action: ModalAction) => {
        if (saving.value) return;
        if (action.type === ModalResultType.ACCEPT) saving.value = true;
        try {
            await handleClick(action, 280);
        } finally {
            saving.value = false;
        }
    };

    function focusable(): HTMLElement[] {
        if (!modalRef.value) return [];
        return [...modalRef.value.querySelectorAll<HTMLElement>('button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])')].filter(
            (element) => !element.hasAttribute('disabled') && element.tabIndex !== -1,
        );
    }

    function trapTab(event: KeyboardEvent): void {
        if (event.key !== 'Tab' || !visible.value) return;
        const nodes = focusable();
        if (nodes.length === 0) return;
        const first = nodes[0];
        const last = nodes[nodes.length - 1];
        if (!first || !last) return;
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    }

    onMounted(() => {
        restoreFocus = document.activeElement instanceof HTMLElement ? document.activeElement : null;
        visible.value = true;
        document.addEventListener('keydown', trapTab);
        void nextTick(() => {
            const field = modalRef.value?.querySelector<HTMLElement>('input, textarea, select');
            (field ?? focusable()[0])?.focus();
        });
    });

    onUnmounted(() => {
        document.removeEventListener('keydown', trapTab);
        restoreFocus?.focus();
    });
</script>
