<template>
    <section
        class="overflow-hidden rounded-2xl border border-[color-mix(in_srgb,var(--color-primary)_16%,var(--color-list-border))] bg-[color-mix(in_srgb,var(--color-primary)_5%,var(--color-list-surface))]"
    >
        <button
            type="button"
            class="flex w-full items-start gap-3 px-4 py-3 text-left transition-colors duration-150 hover:bg-primary-light/40 focus-visible:outline-2 focus-visible:outline-primary motion-reduce:transition-none"
            :aria-expanded="expanded"
            :aria-controls="bodyId"
            @click="expanded = !expanded"
        >
            <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-primary-light text-primary" aria-hidden="true">
                <Icon :icon="icon" class="size-[18px]" />
            </span>
            <span class="min-w-0 flex-1 pt-0.5">
                <span class="block text-sm font-semibold text-list-text">
                    <slot name="title">{{ title }}</slot>
                </span>
                <span v-if="summary" class="mt-0.5 block text-sm leading-5 font-normal text-list-text-muted">{{ summary }}</span>
            </span>
            <span class="flex shrink-0 items-center gap-1 pt-1 text-list-text-muted">
                <span class="sr-only">{{ expanded ? collapseLabel : expandLabel }}</span>
                <Icon
                    icon="material-symbols:keyboard-arrow-down-rounded"
                    class="size-5 motion-safe:transition-transform motion-safe:duration-200"
                    :class="{ '-rotate-90': !expanded }"
                />
            </span>
        </button>

        <div
            class="grid transition-[grid-template-rows] duration-300 ease-out motion-reduce:transition-none"
            :class="expanded ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]'"
        >
            <div class="min-h-0 overflow-hidden">
                <div :inert="!expanded">
                    <div :id="bodyId" class="px-4 pb-3">
                        <div
                            class="pl-0.5 text-sm leading-relaxed text-list-text-muted transition-opacity duration-200 motion-reduce:transition-none sm:pl-12"
                            :class="expanded ? 'opacity-100' : 'opacity-0'"
                        >
                            <slot />
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>

<script lang="ts" setup>
    import { computed, useId } from 'vue';
    import { Icon } from '@iconify/vue';
    import { useI18n } from 'vue-i18n';

    defineOptions({
        name: 'InformationPanel',
    });

    const props = withDefaults(
        defineProps<{
            /** Header text; override with `#title` slot if needed. */
            title: string;
            /** Short line that stays visible when the extra guidance is collapsed. */
            summary?: string;
            /** Iconify icon id (e.g. `material-symbols:info-outline-rounded`). */
            icon?: string;
            /** Optional i18n key for the collapsed-state hint (defaults to `INFORMATION_PANEL_CLICK_TO_EXPAND`). */
            expandLabelKey?: string;
            /** Optional i18n key for the expanded-state hint (defaults to `INFORMATION_PANEL_CLICK_TO_COLLAPSE`). */
            collapseLabelKey?: string;
        }>(),
        {
            icon: 'material-symbols:info-outline-rounded',
        },
    );

    const expanded = defineModel<boolean>('expanded', { default: true });
    const bodyId = useId();
    const { t } = useI18n();

    const expandLabel = computed(() =>
        t(props.expandLabelKey ?? 'INFORMATION_PANEL_CLICK_TO_EXPAND'),
    );
    const collapseLabel = computed(() =>
        t(props.collapseLabelKey ?? 'INFORMATION_PANEL_CLICK_TO_COLLAPSE'),
    );
</script>

