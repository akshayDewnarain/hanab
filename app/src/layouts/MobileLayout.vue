<template>
    <main class="flex h-dvh max-h-dvh w-full flex-col overflow-hidden bg-list-canvas text-text">
        <header
            class="shrink-0 bg-gradient-to-r from-sidebar-background-gradient-from via-sidebar-background to-sidebar-background-gradient-to px-4 py-3 text-sidebar-item-text"
        >
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs uppercase tracking-[0.2em] text-sidebar-text-muted">Hanab Mobile</p>
                    <h1 class="mt-1 text-lg font-semibold">{{ pageTitle }}</h1>
                    <RouterLink
                        v-if="isStandalone"
                        class="mt-1 inline-flex text-sm font-semibold text-sidebar-item-text underline"
                        :to="homePath"
                    >
                        {{ homeLabel }}
                    </RouterLink>
                    <div v-if="canSwitch" class="mt-2 flex flex-wrap gap-2">
                        <RouterLink
                            v-for="option in switchOptions"
                            :key="option.to"
                            class="rounded-full border border-sidebar-border-highlight px-2 py-1 text-xs font-semibold"
                            :to="option.to"
                        >
                            {{ option.label }}
                        </RouterLink>
                    </div>
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    <ExpertiseSearch v-if="showDirectory" presentation="field" shortcut />
                    <RouterLink
                        to="/admin/messages"
                        :aria-label="t('MESSAGES_TITLE')"
                        class="relative inline-flex size-9 items-center justify-center rounded-lg border border-sidebar-border-highlight bg-sidebar-hover-background text-sidebar-icon transition hover:brightness-110"
                    >
                        <Icon class="size-5" icon="material-symbols:notifications-outline-rounded" />
                    </RouterLink>
                    <button
                        v-if="!isStandalone"
                        type="button"
                        class="inline-flex size-9 items-center justify-center rounded-lg border border-sidebar-border-highlight bg-sidebar-hover-background text-sidebar-icon transition hover:brightness-110"
                        @click="openFilters"
                    >
                        <Icon class="size-5" icon="material-symbols:filter-alt-outline" />
                    </button>
                </div>
            </div>
        </header>

        <div class="min-h-0 flex-1 overflow-hidden">
            <router-view v-if="isStandalone || !showDirectory" v-slot="{ Component, route }">
                <UiPageTransition v-if="String(route.name ?? '').startsWith('admin-help')">
                    <component :is="Component" :key="route.path" />
                </UiPageTransition>
                <component :is="Component" v-else />
            </router-view>
            <EmployeeListView
                v-else
                class="h-full"
                is-mobile-layout
                :mobile-filters-open="isFiltersOpen"
                @update:mobileFiltersOpen="isFiltersOpen = $event"
            />
        </div>

        <ModalContainer />

        <nav
            class="shrink-0 border-t border-sidebar-border-highlight bg-gradient-to-r from-highlight-dark via-primary to-primary px-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] pt-2 text-on-brand backdrop-blur"
        >
            <ul class="grid gap-1" :style="{ gridTemplateColumns: `repeat(${mobileItems.length}, minmax(0, 1fr))` }">
                <li v-for="item in mobileItems" :key="item.to">
                    <RouterLink
                        :to="item.to"
                        class="flex flex-col items-center gap-1 rounded-lg px-1 py-2 text-on-brand/80"
                        active-class="bg-primary/35 text-on-brand shadow-sm ring-1 ring-on-brand/20"
                    >
                        <Icon class="size-5" :icon="item.icon" />
                        <span class="truncate text-[11px] font-semibold">{{ t(item.label) }}</span>
                    </RouterLink>
                </li>
            </ul>
        </nav>
        <HelpDrawer />
    </main>
</template>

<script lang="ts" setup>
    import { Icon } from '@iconify/vue';
    import { computed, ref } from 'vue';
    import { useI18n } from 'vue-i18n';
    import { useRoute } from 'vue-router';
    import ExpertiseSearch from '@/components/search/ExpertiseSearch.vue';
    import EmployeeListView from '@/pages/admin/list-views/EmployeeListView.vue';
    import HelpDrawer from '@/components/help/HelpDrawer.vue';
    import ModalContainer from '@/components/modals/ModalContainer.vue';
    import { UiPageTransition } from '@freelance/vue-ui';
    import { useAuthStore } from '@/stores/auth';
    import { landingPath, modulesFor, workspaceForPath } from '@/modules/workspaces/registry.ts';

    const { t } = useI18n();
    const route = useRoute();
    const authStore = useAuthStore();
    const allowedModules = computed(() => modulesFor(authStore.user));
    const activeWorkspace = computed(() => workspaceForPath(route.path));
    const showDirectory = computed(() => allowedModules.value.includes('smoelenboek'));
    const canSwitch = computed(() => allowedModules.value.length > 1);
    const homePath = computed(() => landingPath(authStore.user));
    const homeLabel = computed(() => {
        if (route.name === 'modules') return t('MODULE_ALL');
        return activeWorkspace.value === 'field-service' ? t('PAGE_TITLE_FS_DASHBOARD') : t('PAGE_TITLE_EMPLOYEES');
    });
    const switchOptions = computed(() => [
        ...(canSwitch.value ? [{ to: '/modules', label: t('MODULE_ALL') }] : []),
        ...(allowedModules.value.includes('smoelenboek') ? [{ to: '/admin/employees', label: 'Smoelenboek' }] : []),
        ...(allowedModules.value.includes('field-service') ? [{ to: '/admin/field-service/dashboard', label: 'Field Service' }] : []),
    ]);
    const mobileItems = computed(() => {
        if (route.name === 'modules') {
            return [
                ...(canSwitch.value ? [{ to: '/modules', label: 'MODULE_ALL', icon: 'material-symbols:apps' }] : []),
                ...(allowedModules.value.includes('smoelenboek') ? [{ to: '/admin/employees', label: 'SIDEBAR_ITEM_COLLEAGUES', icon: 'mdi:account-group-outline' }] : []),
                ...(allowedModules.value.includes('field-service') ? [{ to: '/admin/field-service/dashboard', label: 'SIDEBAR_ITEM_FS_DASHBOARD', icon: 'material-symbols:space-dashboard-outline-rounded' }] : []),
            ];
        }
        if (activeWorkspace.value === 'field-service' || (!showDirectory.value && allowedModules.value.includes('field-service'))) {
            return [
                { to: '/admin/field-service/dashboard', label: 'SIDEBAR_ITEM_FS_DASHBOARD', icon: 'material-symbols:space-dashboard-outline-rounded' },
                { to: '/admin/work-orders', label: 'PAGE_TITLE_WORK_ORDERS', icon: 'material-symbols:assignment-outline-rounded', entity: 'work_orders' },
                { to: '/admin/service-requests', label: 'PAGE_TITLE_SERVICE_REQUESTS', icon: 'material-symbols:report-outline-rounded', entity: 'service_requests' },
                { to: '/admin/customers', label: 'PAGE_TITLE_CUSTOMERS', icon: 'material-symbols:apartment-rounded', entity: 'customers' },
                { to: '/admin/messages', label: 'MESSAGES_TITLE', icon: 'material-symbols:forum-outline-rounded' },
            ].filter((item) => !item.entity || authStore.canViewEntity(item.entity));
        }
        const items = [
            { to: '/admin/dashboard', label: 'SIDEBAR_ITEM_DASHBOARD', icon: 'material-symbols:monitoring' },
            { to: '/admin/employees', label: 'PAGE_TITLE_EMPLOYEES', icon: 'material-symbols:groups-rounded' },
            { to: '/admin/organogram', label: 'ORGANOGRAM_TITLE', icon: 'material-symbols:account-tree-outline-rounded' },
            { to: '/admin/messages', label: 'MESSAGES_TITLE', icon: 'material-symbols:forum-outline-rounded' },
        ];
        if (authStore.hasRole('super-admin')) {
            items.splice(2, 0, { to: '/admin/insights', label: 'SIDEBAR_ITEM_INSIGHTS', icon: 'material-symbols:query-stats-rounded' });
        }
        return items;
    });
    const standaloneNames = [
        'modules',
        'admin-dashboard',
        'admin-data-transfer',
        'admin-insights',
        'admin-insights-usage',
        'admin-organogram',
        'admin-messages',
        'admin-account',
        'admin-settings-access-control',
        'admin-settings-security',
        'admin-employees-detail',
        'admin-employees-edit',
        'admin-field-service-dashboard',
        'admin-work-orders-overview',
        'admin-work-orders-detail',
        'admin-service-requests-overview',
        'admin-service-requests-detail',
        'admin-planned-maintenances-overview',
        'admin-planned-maintenances-detail',
        'admin-customers-overview',
        'admin-customers-detail',
        'admin-service-sites-overview',
        'admin-service-sites-detail',
    ];
    const isStandalone = computed(() => standaloneNames.includes(String(route.name)) || String(route.name).startsWith('admin-help'));
    const pageTitle = computed(() => {
        if (route.name === 'admin-dashboard') return t('DASHBOARD_TITLE');
        if (route.name === 'admin-data-transfer') return t('DATA_TRANSFER_TITLE');
        if (route.name === 'admin-insights') return t('PAGE_TITLE_INSIGHTS');
        if (route.name === 'admin-insights-usage') return t('PAGE_TITLE_AI_INSIGHTS');
        if (route.name === 'admin-organogram') return t('ORGANOGRAM_TITLE');
        if (route.name === 'admin-messages') return t('MESSAGES_TITLE');
        if (route.name === 'admin-account') return t('ACCOUNT_PROFILE');
        if (route.name === 'admin-settings-access-control') return t('ACCESS_CONTROL');
        if (route.name === 'admin-settings-security') return t('ACCOUNT_SECURITY');
        if (route.name === 'admin-employees-detail') return t('EMPLOYEE_PROFILE');
        if (route.name === 'admin-employees-edit') return t('EMPLOYEE_EDIT');
        if (route.name === 'admin-field-service-dashboard') return t('PAGE_TITLE_FS_DASHBOARD');
        if (route.name === 'admin-work-orders-overview') return t('PAGE_TITLE_WORK_ORDERS');
        if (route.name === 'admin-work-orders-detail') return t('PAGE_TITLE_WORK_ORDER');
        if (route.name === 'admin-service-requests-overview') return t('PAGE_TITLE_SERVICE_REQUESTS');
        if (route.name === 'admin-service-requests-detail') return t('PAGE_TITLE_SERVICE_REQUEST');
        if (route.name === 'admin-planned-maintenances-overview') return t('PAGE_TITLE_PLANNED_MAINTENANCES');
        if (route.name === 'admin-planned-maintenances-detail') return t('PAGE_TITLE_PLANNED_MAINTENANCE');
        if (route.name === 'admin-customers-overview') return t('PAGE_TITLE_CUSTOMERS');
        if (route.name === 'admin-customers-detail') return t('PAGE_TITLE_CUSTOMER');
        if (route.name === 'admin-service-sites-overview') return t('PAGE_TITLE_SERVICE_SITES');
        if (route.name === 'admin-service-sites-detail') return t('PAGE_TITLE_SERVICE_SITE');
        if (String(route.name).startsWith('admin-help')) return t('HELP_TITLE');
        if (route.name === 'modules') return t('MODULE_HUB_TITLE');
        return showDirectory.value ? t('PAGE_TITLE_EMPLOYEES') : t('PAGE_TITLE_FS_DASHBOARD');
    });
    const isFiltersOpen = ref(false);

    function openFilters(): void {
        isFiltersOpen.value = true;
    }

    defineOptions({
        name: 'mobile-layout',
    });
</script>
