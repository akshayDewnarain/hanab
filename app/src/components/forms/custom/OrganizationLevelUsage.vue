<template>
    <div>
        <div class="flex items-start gap-3">
            <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-primary-light text-primary" aria-hidden="true">
                <Icon class="size-[18px]" icon="material-symbols:query-stats-rounded" />
            </span>
            <div class="min-w-0 flex-1">
                <h2 class="text-[15px] font-semibold text-list-text">{{ t('LEVEL_USAGE_TITLE') }}</h2>
                <p class="mt-0.5 text-sm leading-5 text-list-text-muted">{{ t('LEVEL_USAGE_DESCRIPTION') }}</p>
            </div>
        </div>
        <div class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-3">
            <div class="rounded-xl border border-list-border bg-list-surface px-4 py-3">
                <div class="flex items-center gap-2 text-list-text-muted">
                    <Icon class="size-4" icon="material-symbols:badge-outline" aria-hidden="true" />
                    <span class="text-sm font-medium">{{ t('LEVEL_USAGE_ROLES') }}</span>
                </div>
                <p class="mt-2 text-2xl font-semibold text-list-text tabular-nums">{{ countLabel(usage?.roles_count) }}</p>
                <p class="mt-0.5 text-xs leading-5 text-list-text-muted">{{ t('LEVEL_USAGE_ROLES_HINT') }}</p>
            </div>
            <div class="rounded-xl border border-list-border bg-list-surface px-4 py-3">
                <div class="flex items-center gap-2 text-list-text-muted">
                    <Icon class="size-4" icon="material-symbols:person-outline-rounded" aria-hidden="true" />
                    <span class="text-sm font-medium">{{ t('LEVEL_USAGE_PEOPLE') }}</span>
                </div>
                <p class="mt-2 text-2xl font-semibold text-list-text tabular-nums">{{ countLabel(usage?.employees_count) }}</p>
                <p class="mt-0.5 text-xs leading-5 text-list-text-muted">{{ t('LEVEL_USAGE_PEOPLE_HINT') }}</p>
            </div>
            <RouterLink
                :to="{ name: 'admin-organogram', query: { view: 'roles' } }"
                class="group rounded-xl border border-list-border bg-list-surface px-4 py-3 transition-colors duration-150 hover:bg-list-canvas motion-reduce:transition-none"
            >
                <div class="flex items-center justify-between gap-2 text-list-text-muted">
                    <span class="flex items-center gap-2">
                        <Icon class="size-4" icon="material-symbols:account-tree-outline-rounded" aria-hidden="true" />
                        <span class="text-sm font-medium">{{ t('LEVEL_USAGE_CHART') }}</span>
                    </span>
                    <Icon class="size-4 transition-transform duration-150 group-hover:translate-x-0.5 motion-reduce:transition-none" icon="material-symbols:chevron-right-rounded" aria-hidden="true" />
                </div>
                <p class="mt-2 text-sm font-semibold text-list-text">{{ chart.label }}</p>
                <p class="mt-0.5 text-xs leading-5 text-list-text-muted">{{ chart.hint }}</p>
            </RouterLink>
        </div>
    </div>
</template>

<script lang="ts" setup>
    import { computed } from 'vue';
    import { RouterLink } from 'vue-router';
    import { Icon } from '@iconify/vue';
    import { useI18n } from 'vue-i18n';
    import type { BaseInputFieldOptions } from '@/modules/types/support/inputs/BaseInputFieldOptions.ts';

    export type OrganizationLevelUsageData = {
        roles_count: number | null;
        employees_count: number | null;
        saved_active: boolean;
    };

    const props = defineProps<{
        options: BaseInputFieldOptions;
        usage?: OrganizationLevelUsageData | null;
    }>();

    const { t } = useI18n();

    function countLabel(value: number | null | undefined): string {
        return typeof value === 'number' ? String(value) : '—';
    }

    const chart = computed(() => {
        const usage = props.usage;
        if (!usage) {
            return { label: t('LEVEL_USAGE_CHART_UNKNOWN'), hint: t('LEVEL_USAGE_CHART_UNKNOWN_HINT') };
        }
        if (!usage.saved_active) {
            return { label: t('LEVEL_USAGE_HIDDEN'), hint: t('LEVEL_USAGE_HIDDEN_HINT') };
        }
        if (usage.roles_count === 0) {
            return { label: t('LEVEL_USAGE_UNLINKED'), hint: t('LEVEL_USAGE_UNLINKED_HINT') };
        }
        if (typeof usage.roles_count !== 'number') {
            return { label: t('LEVEL_USAGE_CHART_UNKNOWN'), hint: t('LEVEL_USAGE_CHART_UNKNOWN_HINT') };
        }
        return { label: t('LEVEL_USAGE_VISIBLE'), hint: t('LEVEL_USAGE_VISIBLE_HINT') };
    });
</script>
