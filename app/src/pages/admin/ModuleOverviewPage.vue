<template>
    <div class="module-hub">
        <div class="module-hub__page">
            <header class="module-hub__hero">
                <img class="module-hub__hero-art" src="/workspace-hero.svg" alt="" />
                <div class="module-hub__hero-copy">
                    <span class="module-hub__hero-icon" aria-hidden="true">
                        <Icon class="size-6" icon="material-symbols:layers-rounded" />
                    </span>
                    <div>
                        <p class="module-hub__eyebrow">Hanab Property Management</p>
                        <h1>{{ t('MODULE_HUB_TITLE') }}</h1>
                        <p class="module-hub__lead">{{ t('MODULE_HUB_SUBTITLE') }}</p>
                    </div>
                </div>
            </header>

            <div class="module-hub__grid" :class="{ 'module-hub__grid--insights': insights }">
                <article v-for="module in cards" :key="module.id" class="module-card">
                    <div class="module-card__art">
                        <img :src="module.image" alt="" />
                        <span v-if="module.recent" class="module-card__recent">
                            <Icon class="size-3.5" icon="material-symbols:history-rounded" />
                            {{ t('MODULE_STATUS_RECENT') }}
                        </span>
                        <span class="module-card__available">
                            <span class="module-card__dot" aria-hidden="true" />
                            {{ t('MODULE_STATUS_AVAILABLE') }}
                        </span>
                    </div>
                    <div class="module-card__body">
                        <h2>
                            <Icon class="size-5 shrink-0 text-primary" :icon="module.icon" />
                            {{ module.title }}
                        </h2>
                        <p>{{ module.description }}</p>
                        <ul>
                            <li v-for="feature in module.features" :key="feature.label">
                                <Icon class="size-4 shrink-0 text-primary" :icon="feature.icon" />
                                <span>{{ feature.label }}</span>
                            </li>
                        </ul>
                        <RouterLink class="module-card__open" :to="module.to">
                            {{ t('MODULE_OPEN') }}
                            <Icon class="size-4" icon="material-symbols:arrow-forward-rounded" />
                        </RouterLink>
                    </div>
                </article>

                <article v-if="insights" class="module-card">
                    <div class="module-card__art">
                        <img src="/ai-insights.svg" alt="" />
                        <span v-if="insightsRecent" class="module-card__recent">
                            <Icon class="size-3.5" icon="material-symbols:history-rounded" />
                            {{ t('MODULE_STATUS_RECENT') }}
                        </span>
                        <span class="module-card__available">
                            <span class="module-card__dot" aria-hidden="true" />
                            {{ t('MODULE_STATUS_AVAILABLE') }}
                        </span>
                    </div>
                    <div class="module-card__body">
                        <h2>
                            <Icon class="size-5 shrink-0 text-primary" icon="material-symbols:query-stats-rounded" />
                            {{ t('MODULE_INSIGHTS_TITLE') }}
                        </h2>
                        <p>{{ t('MODULE_INSIGHTS_DESCRIPTION') }}</p>
                        <ul>
                            <li v-for="feature in insightFeatures" :key="feature.label">
                                <Icon class="size-4 shrink-0 text-primary" :icon="feature.icon" />
                                <span>{{ feature.label }}</span>
                            </li>
                        </ul>
                        <RouterLink class="module-card__open" to="/admin/insights">
                            {{ t('MODULE_OPEN') }}
                            <Icon class="size-4" icon="material-symbols:arrow-forward-rounded" />
                        </RouterLink>
                    </div>
                </article>

                <aside class="module-hub__rail">
                    <section class="module-panel">
                        <h2>
                            <Icon class="size-4 text-primary" icon="material-symbols:schedule-outline-rounded" />
                            {{ t('MODULE_RECENT') }}
                        </h2>
                        <p v-if="!recent.length" class="module-panel__empty">{{ t('MODULE_RECENT_EMPTY') }}</p>
                        <ul v-else>
                            <li v-for="item in recent" :key="item.path">
                                <RouterLink :to="item.path">
                                    <Icon class="size-4 shrink-0 text-primary" :icon="iconForPath(item.path)" />
                                    <span class="min-w-0 flex-1 truncate">{{ t(item.labelKey) }}</span>
                                    <span class="module-panel__time">{{ formatWhen(item.at) }}</span>
                                    <Icon class="size-4 shrink-0 text-list-text-muted" icon="material-symbols:chevron-right-rounded" />
                                </RouterLink>
                            </li>
                        </ul>
                    </section>
                    <section class="module-panel">
                        <h2>
                            <Icon class="size-4 text-primary" icon="material-symbols:bolt-rounded" />
                            {{ t('MODULE_QUICK_ACTIONS') }}
                        </h2>
                        <p v-if="!actions.length" class="module-panel__empty">{{ t('MODULE_QUICK_ACTIONS_EMPTY') }}</p>
                        <ul v-else>
                            <li v-for="action in actions" :key="action.to">
                                <RouterLink :to="action.to">
                                    <Icon class="size-4 shrink-0 text-primary" :icon="action.icon" />
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate font-semibold">{{ t(action.label) }}</span>
                                        <span class="block truncate text-xs font-normal text-list-text-muted">{{ t(action.hint) }}</span>
                                    </span>
                                    <Icon class="size-4 shrink-0 text-list-text-muted" icon="material-symbols:chevron-right-rounded" />
                                </RouterLink>
                            </li>
                        </ul>
                    </section>
                </aside>
            </div>
        </div>
    </div>
</template>

<script lang="ts" setup>
    import { computed } from 'vue';
    import { RouterLink } from 'vue-router';
    import { useI18n } from 'vue-i18n';
    import { Icon } from '@iconify/vue';
    import { useAuthStore } from '@/stores/auth';
    import { modulesFor, workspaces, workspaceForPath, type WorkspaceId } from '@/modules/workspaces/registry.ts';
    import { readRecentDestinations } from '@/modules/workspaces/recent.ts';

    defineOptions({ name: 'module-overview-page' });

    const artwork: Record<WorkspaceId, string> = {
        smoelenboek: '/smoelenboek.svg',
        'field-service': '/field-service.svg',
    };
    const featureIcons: Record<string, string[]> = {
        smoelenboek: [
            'material-symbols:badge-outline-rounded',
            'material-symbols:workspace-premium-outline',
            'material-symbols:account-tree-outline-rounded',
        ],
        'field-service': [
            'material-symbols:report-outline-rounded',
            'material-symbols:assignment-outline-rounded',
            'material-symbols:event-available-outline-rounded',
            'material-symbols:apartment-rounded',
        ],
    };

    const { t, locale } = useI18n();
    const auth = useAuthStore();
    const allowed = computed(() => modulesFor(auth.user));
    const insights = computed(() => Boolean(auth.user?.insights_access));
    const recent = computed(() => readRecentDestinations(auth.user?.id).filter((item) => {
        const workspace = workspaceForPath(item.path);
        if (workspace === null) return item.path.startsWith('/admin/insights') ? insights.value : true;
        return allowed.value.includes(workspace);
    }).slice(0, 4));
    const insightsRecent = computed(() => recent.value.some((item) => item.path.startsWith('/admin/insights')));
    const cards = computed(() => workspaces.filter((module) => allowed.value.includes(module.id)).map((module) => ({
        id: module.id,
        icon: module.icon,
        image: artwork[module.id],
        title: module.id === 'smoelenboek' ? 'Smoelenboek' : 'Field Service',
        description: t(module.descriptionKey),
        features: module.featureKeys
            .filter((key) => key !== 'MODULE_FEATURE_VISITS')
            .map((key, index) => ({ label: t(key), icon: featureIcons[module.id]?.[index] ?? 'material-symbols:check-rounded' })),
        to: module.landing,
        recent: recent.value.some((item) => item.path.startsWith(module.landing)),
    })));
    const insightFeatures = computed(() => [
        { label: t('MODULE_FEATURE_DASHBOARDS'), icon: 'material-symbols:dashboard-outline-rounded' },
        { label: t('MODULE_FEATURE_REPORTS'), icon: 'material-symbols:summarize-outline-rounded' },
        { label: t('MODULE_FEATURE_ANALYSES'), icon: 'material-symbols:auto-awesome-outline-rounded' },
    ]);
    const actions = computed(() => {
        const items: { to: string; label: string; hint: string; icon: string }[] = [];
        if (allowed.value.includes('smoelenboek') && auth.hasPermission('create employees')) {
            items.push({ to: '/admin/employees', label: 'MODULE_ACTION_EMPLOYEE', hint: 'MODULE_ACTION_EMPLOYEE_HINT', icon: 'material-symbols:person-add-outline-rounded' });
        }
        if (allowed.value.includes('field-service') && auth.hasPermission('create work_orders')) {
            items.push({ to: '/admin/work-orders', label: 'MODULE_ACTION_WORK_ORDER', hint: 'MODULE_ACTION_WORK_ORDER_HINT', icon: 'material-symbols:assignment-add-outline-rounded' });
        }
        if (allowed.value.includes('field-service') && auth.hasPermission('create service_requests')) {
            items.push({ to: '/admin/service-requests', label: 'MODULE_ACTION_REQUEST', hint: 'MODULE_ACTION_REQUEST_HINT', icon: 'material-symbols:report-outline-rounded' });
        }
        if (insights.value) {
            items.push({ to: '/admin/insights', label: 'MODULE_ACTION_INSIGHTS', hint: 'MODULE_ACTION_INSIGHTS_HINT', icon: 'material-symbols:query-stats-rounded' });
        }
        return items;
    });

    function iconForPath(path: string): string {
        if (path.startsWith('/admin/insights')) return 'material-symbols:query-stats-rounded';
        if (path.startsWith('/admin/field-service')) return 'material-symbols:space-dashboard-outline-rounded';
        if (path.startsWith('/admin/work-orders')) return 'material-symbols:assignment-outline-rounded';
        if (path.startsWith('/admin/service-requests')) return 'material-symbols:report-outline-rounded';
        if (path.startsWith('/admin/customers') || path.startsWith('/admin/service-sites')) return 'material-symbols:apartment-rounded';
        if (path.startsWith('/admin/organogram')) return 'material-symbols:account-tree-outline-rounded';
        if (path.startsWith('/admin/dashboard')) return 'material-symbols:monitoring';
        return 'mdi:account-group-outline';
    }

    function formatWhen(value: number): string {
        const date = new Date(value);
        const time = new Intl.DateTimeFormat(locale.value || 'nl', { hour: '2-digit', minute: '2-digit' }).format(date);
        const startToday = new Date();
        startToday.setHours(0, 0, 0, 0);
        const startYesterday = startToday.getTime() - 86_400_000;
        if (value >= startToday.getTime()) return `${t('MODULE_RECENT_TODAY')}, ${time}`;
        if (value >= startYesterday) return `${t('MODULE_RECENT_YESTERDAY')}, ${time}`;
        const day = new Intl.DateTimeFormat(locale.value || 'nl', { day: 'numeric', month: 'short' }).format(date);
        return `${day}, ${time}`;
    }
</script>

<style scoped>
    .module-hub {
        container-type: inline-size;
        height: 100%;
        overflow-x: hidden;
        overflow-y: auto;
        background: var(--color-list-canvas, #f4f7fb);
    }

    .module-hub__page {
        display: flex;
        flex-direction: column;
        gap: 16px;
        padding: 20px 24px 28px;
    }

    .module-hub__hero {
        position: relative;
        isolation: isolate;
        height: 228px;
        overflow: hidden;
        border: 1px solid color-mix(in srgb, var(--color-primary, #00416e) 12%, white);
        border-radius: 18px;
        background: #f7faff;
        box-shadow: 0 8px 24px rgba(15, 45, 80, 0.06);
    }

    .module-hub__hero-art {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
        object-position: right center;
    }

    .module-hub__hero-copy {
        position: relative;
        z-index: 1;
        display: flex;
        gap: 16px;
        max-width: 680px;
        height: 100%;
        align-items: center;
        padding: 28px 36px;
        background: linear-gradient(90deg, rgba(255, 255, 255, 0.94) 0%, rgba(255, 255, 255, 0.82) 62%, rgba(255, 255, 255, 0) 100%);
    }

    .module-hub__hero-icon {
        display: inline-flex;
        width: 46px;
        height: 46px;
        flex: none;
        align-items: center;
        justify-content: center;
        border-radius: 14px;
        background: color-mix(in srgb, var(--color-primary, #00416e) 10%, white);
        color: var(--color-primary, #00416e);
    }

    .module-hub__eyebrow {
        margin: 0;
        color: #6b7c90;
        font-size: 12px;
        font-weight: 700;
        letter-spacing: 0.14em;
        text-transform: uppercase;
    }

    .module-hub__hero h1 {
        margin: 6px 0 0;
        color: #10233c;
        font-size: 34px;
        font-weight: 700;
        letter-spacing: -0.03em;
        line-height: 1.15;
    }

    .module-hub__lead {
        max-width: 34rem;
        margin: 8px 0 0;
        color: #5d6d82;
        font-size: 14px;
        line-height: 1.5;
    }

    .module-hub__grid {
        display: grid;
        align-items: stretch;
        gap: 16px;
        grid-template-columns: minmax(0, 1fr);
    }

    .module-hub__rail {
        display: flex;
        flex-direction: column;
        gap: 16px;
    }

    .module-card {
        display: flex;
        min-width: 0;
        height: 100%;
        flex-direction: column;
        overflow: hidden;
        border: 1px solid #e4ebf3;
        border-radius: 18px;
        background: #fff;
        box-shadow: 0 8px 22px rgba(16, 42, 74, 0.05);
        transition: box-shadow 160ms ease, transform 160ms ease;
    }

    .module-card:hover {
        box-shadow: 0 14px 28px rgba(16, 42, 74, 0.09);
        transform: translateY(-2px);
    }

    .module-card__art {
        position: relative;
        aspect-ratio: 1.9 / 1;
        max-height: 230px;
        overflow: hidden;
        margin: 12px 12px 0;
        border-radius: 14px;
        background: #e8f2ff;
    }

    .module-card__art img {
        display: block;
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .module-card__recent,
    .module-card__available {
        position: absolute;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.94);
        color: #1d3b5a;
        font-size: 12px;
        font-weight: 650;
        line-height: 1;
        box-shadow: 0 4px 12px rgba(20, 48, 82, 0.08);
    }

    .module-card__recent {
        top: 10px;
        right: 10px;
        padding: 6px 10px;
    }

    .module-card__available {
        bottom: 10px;
        left: 10px;
        padding: 6px 10px;
    }

    .module-card__dot {
        width: 8px;
        height: 8px;
        border-radius: 999px;
        background: #1f9d55;
    }

    .module-card__body {
        display: flex;
        min-height: 0;
        flex: 1;
        flex-direction: column;
        padding: 16px 18px 18px;
    }

    .module-card__body h2 {
        display: flex;
        align-items: center;
        gap: 8px;
        margin: 0;
        color: #10233c;
        font-size: 22px;
        font-weight: 700;
        letter-spacing: -0.02em;
    }

    .module-card__body p {
        margin: 8px 0 0;
        color: #5d6d82;
        font-size: 14px;
        line-height: 1.45;
    }

    .module-card__body ul {
        display: flex;
        flex-direction: column;
        gap: 8px;
        margin: 14px 0 18px;
        padding: 0;
        list-style: none;
    }

    .module-card__body li {
        display: flex;
        align-items: center;
        gap: 8px;
        color: #24364c;
        font-size: 14px;
    }

    .module-card__open {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        margin-top: auto;
        padding: 11px 16px;
        border-radius: 12px;
        background: var(--color-primary, #00416e);
        color: #fff;
        font-size: 14px;
        font-weight: 700;
        text-decoration: none;
    }

    .module-card__open:hover {
        background: var(--color-primary-hover, #002d4d);
    }

    .module-card__open:focus-visible,
    .module-panel a:focus-visible {
        outline: 2px solid var(--color-primary, #00416e);
        outline-offset: 2px;
    }

    .module-panel {
        border: 1px solid #e4ebf3;
        border-radius: 18px;
        background: #fff;
        box-shadow: 0 8px 22px rgba(16, 42, 74, 0.05);
        padding: 14px 14px 8px;
    }

    .module-panel h2 {
        display: flex;
        align-items: center;
        gap: 8px;
        margin: 0 4px 8px;
        color: #10233c;
        font-size: 14px;
        font-weight: 700;
    }

    .module-panel ul {
        margin: 0;
        padding: 0;
        list-style: none;
    }

    .module-panel li + li {
        border-top: 1px solid #eef2f6;
    }

    .module-panel a {
        display: flex;
        align-items: center;
        gap: 10px;
        min-height: 48px;
        padding: 8px 6px;
        border-radius: 10px;
        color: #1d334c;
        font-size: 13px;
        text-decoration: none;
    }

    .module-panel a:hover {
        background: #f5f8fc;
    }

    .module-panel__time {
        flex: none;
        color: #7b8b9e;
        font-size: 11px;
    }

    .module-panel__empty {
        margin: 8px 4px 12px;
        color: #6b7c90;
        font-size: 13px;
    }

    @container (min-width: 760px) {
        .module-hub__page {
            padding: 24px 28px 32px;
        }

        .module-hub__grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .module-hub__rail {
            display: grid;
            grid-column: 1 / -1;
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @container (min-width: 1040px) {
        .module-hub__grid:not(.module-hub__grid--insights) {
            grid-template-columns: repeat(2, minmax(0, 1fr)) minmax(260px, 300px);
        }

        .module-hub__grid:not(.module-hub__grid--insights) .module-hub__rail {
            display: flex;
            grid-column: auto;
            grid-template-columns: none;
            flex-direction: column;
        }
    }

    @container (min-width: 1100px) {
        .module-hub__grid--insights {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }

    @container (min-width: 1320px) {
        .module-hub__grid--insights {
            grid-template-columns: repeat(3, minmax(0, 1fr)) minmax(280px, 320px);
        }

        .module-hub__grid--insights .module-hub__rail {
            display: flex;
            grid-column: auto;
            grid-template-columns: none;
            flex-direction: column;
        }
    }

    @container (max-width: 640px) {
        .module-hub__hero {
            height: auto;
            min-height: 180px;
        }

        .module-hub__hero-copy {
            max-width: none;
            align-items: flex-start;
            padding: 20px;
            background: linear-gradient(180deg, rgba(255, 255, 255, 0.94) 0%, rgba(255, 255, 255, 0.78) 100%);
        }

        .module-hub__hero h1 {
            font-size: 28px;
        }
    }
</style>
