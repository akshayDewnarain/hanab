<template>
    <div ref="asideRef" class="hanab-sidebar h-full shrink-0" :class="{ 'hanab-sidebar--portal': isPortal }">
        <Sidebar
            v-model:expanded="sidebarExpanded"
            :items="navigationItems"
            :footer-items="footerItems"
            :navigation-label="isPortal ? t('PORTAL_NAVIGATION') : t('SIDEBAR_NAVIGATION')"
            :footer-label="t('SIDEBAR_ACTIONS')"
            :collapse-label="t('SIDEBAR_COLLAPSE')"
            :expand-label="t('SIDEBAR_EXPAND')"
            @select="onSelect"
        >
            <template #brand="{ expanded }">
                <div class="flex flex-col gap-3">
                    <RouterLink
                        :to="homePath"
                        class="flex items-center justify-center rounded-lg border border-sidebar-logo-border bg-sidebar-logo-background p-1.5 shadow-sm"
                    >
                        <img
                            alt="Hanab"
                            :class="expanded ? 'h-9 w-auto max-w-full object-contain' : 'h-9 w-9 object-contain'"
                            :src="expanded ? '/hanab-logo-long.png' : '/hanab-logo.png'"
                        />
                    </RouterLink>
                    <p
                        v-if="isPortal"
                        class="hanab-switcher hanab-switcher--static"
                        :class="{ 'hanab-switcher--collapsed': !expanded }"
                        :title="expanded ? undefined : t('PORTAL_TITLE')"
                    >
                        <Icon class="size-[1.125rem] shrink-0" icon="material-symbols:apartment-rounded" />
                        <span v-if="expanded" class="truncate">{{ t('PORTAL_TITLE') }}</span>
                    </p>
                    <div v-else-if="currentWorkspace">
                        <button
                            v-if="canSwitch"
                            ref="switcherTrigger"
                            type="button"
                            class="hanab-switcher"
                            :class="{ 'hanab-switcher--collapsed': !expanded, 'hanab-switcher--open': switcherOpen }"
                            :aria-expanded="switcherOpen"
                            aria-haspopup="menu"
                            :aria-label="expanded ? t('MODULE_SWITCH') : currentWorkspace.label"
                            :title="expanded ? undefined : currentWorkspace.label"
                            @click="toggleSwitcher"
                            @keydown="onTriggerKeydown"
                        >
                            <Icon class="size-[1.125rem] shrink-0" :icon="currentWorkspace.icon" />
                            <span v-if="expanded" class="min-w-0 flex-1 truncate text-sm font-semibold">{{ currentWorkspace.label }}</span>
                            <Icon
                                v-if="expanded"
                                class="hanab-switcher__chevron size-4 shrink-0"
                                :class="{ 'hanab-switcher__chevron--open': switcherOpen }"
                                icon="material-symbols:expand-more-rounded"
                            />
                        </button>
                        <p
                            v-else
                            class="hanab-switcher hanab-switcher--static"
                            :class="{ 'hanab-switcher--collapsed': !expanded }"
                            :title="expanded ? undefined : currentWorkspace.label"
                        >
                            <Icon class="size-[1.125rem] shrink-0" :icon="currentWorkspace.icon" />
                            <span v-if="expanded" class="truncate">{{ currentWorkspace.label }}</span>
                        </p>
                    </div>
                </div>
            </template>
            <template #icon="{ item }">
                <Icon v-if="item.icon" :icon="item.icon" />
            </template>
        </Sidebar>
    </div>
    <Teleport to="body">
        <div
            v-if="switcherOpen && canSwitch"
            ref="switcherMenu"
            class="hanab-module-menu"
            :style="menuStyle"
            role="menu"
            :aria-label="t('MODULE_SWITCH')"
            @keydown="onMenuKeydown"
        >
            <button
                v-for="(option, index) in switchOptions"
                :key="option.id"
                :ref="(el) => setMenuItemRef(el, index)"
                type="button"
                class="hanab-module-menu__item"
                :class="{ 'hanab-module-menu__item--active': option.active }"
                role="menuitem"
                :aria-current="option.active ? 'true' : undefined"
                @click="openWorkspace(option.to)"
            >
                <Icon class="size-[1.125rem] shrink-0" :icon="option.icon" />
                <span class="min-w-0 flex-1 truncate">{{ option.label }}</span>
                <Icon v-if="option.active" class="hanab-module-menu__check size-4 shrink-0" icon="material-symbols:check-rounded" />
            </button>
        </div>
    </Teleport>
    <Teleport to="body">
        <div v-if="settingsOpen && !isPortal" class="fixed inset-0 z-[200] pointer-events-none">
            <!-- click-away overlay that starts at the sidebar’s right edge -->
            <Transition
                appear
                enter-active-class="transition-[width,opacity] duration-300 ease-out overflow-hidden"
                enter-from-class="!w-0 opacity-0"
                enter-to-class="opacity-100"
                leave-active-class="transition-[width,opacity] duration-200 ease-in overflow-hidden"
                leave-to-class="!w-0 opacity-0"
            >
                <div
                    v-if="settingsLoaded"
                    :style="{ left: panelLeft + 'px' }"
                    class="fixed inset-0 bg-black/20 backdrop-blur-sm pointer-events-auto"
                    @click="toggleSettings"
                ></div>
            </Transition>

            <Transition
                appear
                enter-active-class="transition-[width,opacity] duration-300 ease-out overflow-hidden"
                enter-from-class="!w-0 opacity-0"
                enter-to-class="opacity-100"
                leave-active-class="transition-[width,opacity] duration-200 ease-in overflow-hidden"
                leave-to-class="!w-0 opacity-0"
            >
                <aside
                    v-if="settingsLoaded"
                    :style="{ left: panelLeft + 'px', width: '20rem' }"
                    class="fixed top-0 h-screen bg-list-surface text-text shadow-2xl pointer-events-auto overflow-y-auto small-scrollbar"
                >
                    <div
                        class="flex items-center justify-between border-b border-sidebar-border-highlight bg-sidebar-background px-4 py-3"
                    >
                        <h3 class="text-base font-semibold text-[var(--color-sidebar-item-text)]">
                            {{ t('SETTINGS') }}
                        </h3>
                        <button
                            :aria-label="t('GENERAL_CLOSE')"
                            class="rounded p-2 hover:bg-[var(--color-sidebar-item-highlight-dark)]"
                            type="button"
                            @click="toggleSettings"
                        >
                            <Icon
                                class="h-5 w-5 text-[var(--color-sidebar-icon)]"
                                icon="material-symbols:close-rounded"
                            />
                        </button>
                    </div>

                    <!-- Settings links -->
                    <nav class="p-3 flex flex-col gap-1">
                        <SettingSideBarItem
                            v-for="item in visibleSettings"
                            :key="item.label"
                            :icon="item.icon"
                            :label="item.label"
                            :to="item.to"
                            @click="toggleSettings"
                        />
                    </nav>
                </aside>
            </Transition>
        </div>
    </Teleport>
</template>

<script lang="ts" setup>
    import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch, type ComponentPublicInstance } from 'vue';
    import type { SidebarItemInterface } from '@/modules/types/support/navigation/SidebarItemInterface';
    import { Sidebar, type SidebarItem } from '@freelance/vue-ui';
    import { Icon } from '@iconify/vue';
    import http from '@/utils/http';
    import { useRoute, useRouter } from 'vue-router';
    import { useModalService } from '@/composables/useModalService';
    import { ModalActionTarget } from '@/modules/enums/support/modals/ModalActionTarget.ts';
    import { ModalActionType } from '@/modules/enums/support/modals/ModalActionType.ts';
    import { ModalResultType } from '@/modules/enums/support/modals/ModalResultType.ts';
    import { ModalType } from '@/modules/enums/support/modals/ModalType.ts';
    import { ModalVariant } from '@/modules/enums/support/modals/ModalVariant.ts';
    import ConfirmationModal from '@/components/modals/content-modals/ConfirmationModal.vue';
    import { AxiosError } from 'axios';
    import { useI18n } from 'vue-i18n';
    import SettingSideBarItem from '@/components/navigation/SettingSideBarItem.vue';
    import { useAuthStore } from '@/stores/auth';
    import { knowledgeBaseVisible } from '@/modules/knowledge/visibility';
    import { landingPath, modulesFor, workspaceForPath, workspaces, type WorkspaceId } from '@/modules/workspaces/registry.ts';

    const props = withDefaults(defineProps<{
        variant?: 'internal' | 'portal';
    }>(), {
        variant: 'internal',
    });

    defineOptions({ name: 'HanabSidebar' });

    const isPortal = computed(() => props.variant === 'portal');

    const sidebarExpanded = ref(true);
    const router = useRouter();
    const currentRoute = useRoute();

    const authStore = useAuthStore();
    const _modalService = useModalService();
    const { t } = useI18n();

    const settingsOpen = ref(false);
    const switcherOpen = ref(false);
    const settingsLoaded = ref(false);
    const asideRef = ref<HTMLElement | null>(null);
    const switcherTrigger = ref<HTMLButtonElement | null>(null);
    const switcherMenu = ref<HTMLElement | null>(null);
    const menuItemRefs = ref<HTMLButtonElement[]>([]);
    const menuStyle = ref<Record<string, string>>({});
    const panelLeft = ref(0);

    const isInSettingsSection = computed(() => {
        return currentRoute.path.startsWith('/admin/settings/');
    });

    function measurePanelLeft() {
        const rect = asideRef.value?.getBoundingClientRect();
        panelLeft.value = rect ? Math.round(rect.right) : 0;
    }

    let ro: ResizeObserver | null = null;

    function onAsideTransitionEnd(e: TransitionEvent) {
        if (e.propertyName === 'width') measurePanelLeft();
    }

    const bottomSidebarItems: SidebarItemInterface[] = [
        //TODO add more?
    ];

    const settingsSideBarItems: SidebarItemInterface[] = [
        {
            label: 'SIDEBAR_ITEM_AI_INSIGHTS',
            to: '/admin/insights/usage',
            icon: 'material-symbols:monitoring',
            role: 'super-admin',
        },
        {
            label: 'ACCOUNT_PROFILE',
            to: '/admin/account',
            icon: 'material-symbols:account-circle-outline',
        },
        {
            label: 'ACCOUNT_SECURITY',
            to: '/admin/settings/security',
            icon: 'material-symbols:shield-lock-outline',
        },
        {
            label: 'ACCESS_CONTROL',
            to: '/admin/settings/access-control',
            icon: 'material-symbols:shield-person-outline',
        },
        {
            label: 'USERS',
            to: '/admin/settings/users',
            icon: 'material-symbols:group-outline-rounded',
        },
        {
            label: 'LIST_VIEW_SETTINGS',
            to: '/admin/settings/list-views',
            icon: 'material-symbols:view-list-outline-rounded',
        },
    ];

    const visibleSettings = computed(() => settingsSideBarItems.filter((item) => {
        if (item.role && !authStore.hasRole(item.role)) return false;
        if (item.to === '/admin/settings/users') return authStore.canViewEntity('users');
        if (item.to === '/admin/settings/access-control') return authStore.canViewEntity('roles');
        if (item.to === '/admin/settings/list-views') {
            return authStore.hasPermission('create list_view_configs') || authStore.hasPermission('update list_view_configs');
        }
        return true;
    }));

    onMounted(() => {
        try {
            const stored = localStorage.getItem('isSidebarOpen');
            if (stored !== null) sidebarExpanded.value = stored !== 'false';
        } catch {
            // Keep navigation usable when browser storage is unavailable.
        }
    });

    watch(() => currentRoute.fullPath, () => {
        closeSwitcher();
    });

    watch(sidebarExpanded, (expanded) => {
        try {
            localStorage.setItem('isSidebarOpen', JSON.stringify(expanded));
        } catch {
            // Persistence is optional.
        }
    });

    function toSharedItem(item: SidebarItemInterface): SidebarItem {
        const target = router.resolve(item.to);
        const path = currentRoute.path.replace(/\/+$/, '') || '/';
        const targetPath = target.path.replace(/\/+$/, '') || '/';
        return {
            id: item.to,
            label: t(item.label),
            icon: item.icon,
            href: target.href,
            active:
                !(item.inactiveWhenPathStartsWith && path.startsWith(item.inactiveWhenPathStartsWith)) &&
                (item.activeExact ? path === targetPath : path === targetPath || path.startsWith(`${targetPath}/`)),
        };
    }

    const navigationItems = computed(() => getSidebarItems().map(toSharedItem));
    const footerItems = computed<SidebarItem[]>(() => {
        if (isPortal.value) {
            return [
                toSharedItem({
                    label: 'PORTAL_HELP',
                    to: '/portal/hulp',
                    icon: 'material-symbols:help-outline-rounded',
                }),
                { id: 'logout', label: t('SIDEBAR_ITEM_LOGOUT'), icon: 'material-symbols:logout-rounded' },
            ];
        }

        return [
            ...getBottomSidebarItems().map(toSharedItem),
            toSharedItem({
                label: 'HELP_TITLE',
                to: '/admin/help',
                icon: 'material-symbols:help-outline-rounded',
            }),
            {
                id: 'settings',
                label: t('SIDEBAR_ITEM_SETTINGS'),
                icon: 'material-symbols:settings-rounded',
                active: isInSettingsSection.value,
            },
            { id: 'logout', label: t('SIDEBAR_ITEM_LOGOUT'), icon: 'material-symbols:logout-rounded' },
        ];
    });

    function onSelect(item: SidebarItem, event: MouseEvent): void {
        if (event.defaultPrevented) return;
        if (item.id === 'settings') {
            toggleSettings();
        } else if (item.id === 'logout') {
            logout();
        } else if (
            item.href &&
            event.button === 0 &&
            !event.metaKey &&
            !event.ctrlKey &&
            !event.shiftKey &&
            !event.altKey
        ) {
            event.preventDefault();
            void router.push(item.id);
        }
    }

    function getBottomSidebarItems(): SidebarItemInterface[] {
        const items: SidebarItemInterface[] = [];

        if (import.meta.env.VITE_APP_ENVIRONMENT === 'dev' && authStore.hasRole('super-admin')) {
            items.push({
                label: 'SIDEBAR_ITEM_DEVELOPMENT',
                to: '/admin/development',
                icon: 'material-symbols:code-rounded',
            });
        }

        return [...items, ...bottomSidebarItems];
    }

    const allowedModules = computed(() => modulesFor(authStore.user));
    const activeWorkspaceId = computed<WorkspaceId | 'modules' | null>(() => {
        if (currentRoute.path === '/modules') return allowedModules.value.length > 1 ? 'modules' : null;
        return workspaceForPath(currentRoute.path);
    });
    const canSwitch = computed(() => allowedModules.value.length > 1);
    const homePath = computed(() => (isPortal.value ? '/portal' : landingPath(authStore.user)));
    const currentWorkspace = computed(() => {
        if (activeWorkspaceId.value === 'modules') {
            return { icon: 'material-symbols:apps', label: t('MODULE_ALL') };
        }
        const match = workspaces.find((module) => module.id === activeWorkspaceId.value);
        if (!match) {
            const only = workspaces.find((module) => module.id === allowedModules.value[0]);
            if (canSwitch.value || !only) return canSwitch.value ? { icon: 'material-symbols:apps', label: t('MODULE_ALL') } : null;
            return { icon: only.icon, label: only.id === 'smoelenboek' ? 'Smoelenboek' : 'Field Service' };
        }
        return { icon: match.icon, label: match.id === 'smoelenboek' ? 'Smoelenboek' : 'Field Service' };
    });
    const switchOptions = computed(() => [
        ...(allowedModules.value.length > 1 ? [{ id: 'modules', label: t('MODULE_ALL'), icon: 'material-symbols:apps', to: '/modules', active: currentRoute.path === '/modules' }] : []),
        ...workspaces.filter((module) => allowedModules.value.includes(module.id)).map((module) => ({
            id: module.id,
            label: module.id === 'smoelenboek' ? 'Smoelenboek' : 'Field Service',
            icon: module.icon,
            to: module.landing,
            active: activeWorkspaceId.value === module.id,
        })),
    ]);

    function setMenuItemRef(el: Element | ComponentPublicInstance | null, index: number): void {
        if (el instanceof HTMLButtonElement) menuItemRefs.value[index] = el;
    }

    function closeSwitcher(restoreFocus = false): void {
        if (!switcherOpen.value) return;
        switcherOpen.value = false;
        menuItemRefs.value = [];
        if (restoreFocus) switcherTrigger.value?.focus();
    }

    function placeMenu(): void {
        const trigger = switcherTrigger.value;
        if (!trigger) return;
        const rect = trigger.getBoundingClientRect();
        const menuWidth = sidebarExpanded.value ? Math.max(Math.round(rect.width), 208) : 220;
        const gap = 8;
        const menuHeight = switcherMenu.value?.offsetHeight ?? 148;
        let top = Math.round(rect.bottom + gap);
        let left = sidebarExpanded.value ? Math.round(rect.left) : Math.round(rect.right + gap);
        if (top + menuHeight > window.innerHeight - 8) {
            top = Math.max(8, Math.round(rect.top - menuHeight - gap));
        }
        if (left + menuWidth > window.innerWidth - 8) {
            left = Math.max(8, window.innerWidth - menuWidth - 8);
        }
        menuStyle.value = {
            top: `${top}px`,
            left: `${left}px`,
            width: `${menuWidth}px`,
        };
    }

    async function openSwitcher(focusIndex = 0): Promise<void> {
        switcherOpen.value = true;
        await nextTick();
        placeMenu();
        await nextTick();
        placeMenu();
        menuItemRefs.value[focusIndex]?.focus();
    }

    function toggleSwitcher(): void {
        if (switcherOpen.value) closeSwitcher();
        else void openSwitcher(Math.max(0, switchOptions.value.findIndex((option) => option.active)));
    }

    function openWorkspace(path: string): void {
        closeSwitcher();
        void router.push(path);
    }

    function onTriggerKeydown(event: KeyboardEvent): void {
        if (event.key === 'ArrowDown' || event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            void openSwitcher(event.key === 'ArrowDown' ? 0 : Math.max(0, switchOptions.value.findIndex((option) => option.active)));
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            void openSwitcher(switchOptions.value.length - 1);
        }
    }

    function onMenuKeydown(event: KeyboardEvent): void {
        const items = menuItemRefs.value.filter(Boolean);
        const current = items.findIndex((item) => item === document.activeElement);
        if (event.key === 'Escape') {
            event.preventDefault();
            closeSwitcher(true);
            return;
        }
        if (event.key === 'Tab') {
            closeSwitcher();
            return;
        }
        if (!items.length) return;
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            items[(current + 1) % items.length]?.focus();
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            items[(current - 1 + items.length) % items.length]?.focus();
        } else if (event.key === 'Home') {
            event.preventDefault();
            items[0]?.focus();
        } else if (event.key === 'End') {
            event.preventDefault();
            items[items.length - 1]?.focus();
        }
    }

    function onDocumentPointer(event: PointerEvent): void {
        if (!switcherOpen.value) return;
        const target = event.target as Node | null;
        if (switcherTrigger.value?.contains(target) || switcherMenu.value?.contains(target)) return;
        closeSwitcher();
    }

    function onSwitcherKeydown(event: KeyboardEvent): void {
        if (event.key === 'Escape') closeSwitcher(true);
    }

    function getSidebarItems(): SidebarItemInterface[] {
        if (isPortal.value) {
            return [
                { label: 'PORTAL_NAV_OVERVIEW', to: '/portal', icon: 'material-symbols:space-dashboard-outline-rounded', activeExact: true },
                { label: 'PORTAL_NAV_REQUESTS', to: '/portal/meldingen', icon: 'material-symbols:assignment-outline-rounded' },
                { label: 'PORTAL_NAV_LOCATIONS', to: '/portal/locaties', icon: 'material-symbols:location-on-outline-rounded' },
            ];
        }

        const workspace = workspaces.find((module) => module.id === activeWorkspaceId.value);
        const source = workspace ? workspace.items : [];

        return source
            .filter((item) => item.to !== '/admin/knowledge' || knowledgeBaseVisible)
            .map((item) => {
                if (item.role) {
                    return {
                        ...item,
                        visible: authStore.hasRole(item.role),
                    };
                }

                if (item.permission) {
                    return {
                        ...item,
                        visible: authStore.hasPermission(item.permission),
                    };
                }

                if (!item.permissionEntity) {
                    return item;
                }

                return {
                    ...item,
                    visible: authStore.canViewEntity(item.permissionEntity),
                };
            })
            .filter((item) => item.visible !== false);
    }

    function updatePanelLeft() {
        const rect = asideRef.value?.getBoundingClientRect();
        panelLeft.value = rect ? Math.round(rect.right) : 0;
    }

    function toggleSettings() {
        if (settingsOpen.value) {
            settingsLoaded.value = false;
            setTimeout(() => {
                settingsOpen.value = false;
                nextTick(updatePanelLeft);
            }, 200);
        } else {
            settingsOpen.value = true;
            settingsLoaded.value = true;
            nextTick(updatePanelLeft);
        }
    }

    function logout() {
        _modalService.open({
            title: 'GENERAL_WARNING_LOGOUT_MESSAGE',
            type: ModalType.SLIDE_IN_TOP_CENTER,
            component: ConfirmationModal,
            props: {
                message: 'GENERAL_WARNING_LOGOUT_MESSAGE',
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
                    name: 'GENERAL_ACCEPT',
                    variant: ModalActionType.PRIMARY,
                    target: ModalActionTarget.CONFIRM,
                },
            ],
            onAccept: () => {
                http.post('/logout', {}, { baseURL: import.meta.env.VITE_API_URL + '/api' })
                    .then(() => {
                        router.push('/login');
                    })
                    .catch((error: AxiosError) => {
                        console.error('Logout failed:', error);
                    });
            },
        });
    }

    onMounted(() => {
        measurePanelLeft();

        if ('ResizeObserver' in window) {
            ro = new ResizeObserver(() => measurePanelLeft());
            if (asideRef.value) ro.observe(asideRef.value);
        }

        asideRef.value?.addEventListener('transitionend', onAsideTransitionEnd);

        window.addEventListener('resize', measurePanelLeft);
        window.addEventListener('resize', placeMenu);
        window.addEventListener('keydown', onSwitcherKeydown);
        window.addEventListener('pointerdown', onDocumentPointer);
    });

    onBeforeUnmount(() => {
        ro?.disconnect();
        ro = null;
        asideRef.value?.removeEventListener('transitionend', onAsideTransitionEnd);
        window.removeEventListener('resize', measurePanelLeft);
        window.removeEventListener('resize', placeMenu);
        window.removeEventListener('keydown', onSwitcherKeydown);
        window.removeEventListener('pointerdown', onDocumentPointer);
    });

    watch(
        () => sidebarExpanded.value,
        async () => {
            closeSwitcher();
            await nextTick();
            measurePanelLeft();
        },
    );
</script>

<style scoped>
    .hanab-sidebar {
        --color-sidebar-background: #b9251c;
        --color-sidebar-background-gradient-from: #c43328;
        --color-sidebar-background-gradient-to: #9a1d17;
        --color-sidebar-hover-background: rgb(128 26 21 / 0.34);
        --color-sidebar-active-gradient-from: rgb(128 26 21 / 0.62);
        --color-sidebar-active-gradient-to: rgb(98 18 14 / 0.46);
        --color-sidebar-item-highlight-dark: rgb(128 26 21 / 0.48);
        --color-sidebar-border-highlight: rgb(255 255 255 / 0.16);
        --color-sidebar-text-muted: rgb(255 255 255 / 0.74);
        --sidebar-wave-image: url('/images/sidebar/hanab-sidebar-wave-smooth.svg?v=5');
    }

    .hanab-sidebar--portal {
        --color-sidebar-background: #00416e;
        --color-sidebar-background-gradient-from: #0a5284;
        --color-sidebar-background-gradient-to: #002d4d;
        --color-sidebar-hover-background: rgb(0 45 77 / 0.42);
        --color-sidebar-active-gradient-from: rgb(0 45 77 / 0.72);
        --color-sidebar-active-gradient-to: rgb(0 32 56 / 0.56);
        --color-sidebar-item-highlight-dark: rgb(0 45 77 / 0.5);
        --color-sidebar-border-highlight: rgb(255 255 255 / 0.16);
        --color-sidebar-text-muted: rgb(255 255 255 / 0.74);
        --sidebar-wave-image: url('/images/sidebar/hanab-sidebar-wave-smooth-portal.svg?v=1');
    }

    .hanab-sidebar--portal .hanab-switcher--static,
    .hanab-sidebar--portal .hanab-switcher--static:hover {
        background: rgb(0 45 77 / 0.55);
    }

    .hanab-sidebar :deep(aside) {
        isolation: isolate;
    }

    .hanab-sidebar :deep(aside)::before {
        content: '';
        position: absolute;
        inset: auto 0 16%;
        z-index: 0;
        height: clamp(20rem, 40vh, 32rem);
        pointer-events: none;
        background: var(--sidebar-wave-image) bottom center / 100% 100% no-repeat;
    }

    .hanab-sidebar :deep(aside > div) {
        position: relative;
        z-index: 1;
    }

    .hanab-sidebar :deep(aside > div > nav) {
        background: transparent;
        background-image: none;
        border-top: 0;
        box-shadow: none;
    }

    .hanab-sidebar :deep(nav) {
        gap: 0.2rem;
    }

    .hanab-switcher {
        display: flex;
        width: 100%;
        min-height: 2.25rem;
        align-items: center;
        gap: 0.5rem;
        border: 0;
        border-radius: 0.7rem;
        background: #801a15;
        padding: 0.4rem 0.65rem;
        color: #fff;
        text-align: left;
        box-shadow: inset 0 0 0 1px rgb(255 255 255 / 0.08);
        transition: background-color 0.16s ease, box-shadow 0.16s ease;
    }

    .hanab-switcher:hover {
        background: #92211b;
    }

    .hanab-switcher:focus-visible {
        outline: 2px solid #fff;
        outline-offset: 2px;
    }

    .hanab-switcher--open {
        background: #741814;
    }

    .hanab-switcher--collapsed {
        justify-content: center;
        padding-inline: 0.35rem;
    }

    .hanab-switcher--static {
        margin: 0;
        cursor: default;
        background: rgb(128 26 21 / 0.55);
        font-size: 0.875rem;
        font-weight: 600;
    }

    .hanab-switcher--static:hover {
        background: rgb(128 26 21 / 0.55);
    }

    .hanab-switcher__chevron {
        transition: transform 0.16s ease;
    }

    .hanab-switcher__chevron--open {
        transform: rotate(180deg);
    }

    .hanab-module-menu {
        position: fixed;
        z-index: 80;
        display: flex;
        flex-direction: column;
        gap: 0.15rem;
        border: 1px solid rgb(15 23 42 / 0.08);
        border-radius: 0.85rem;
        background: #fff;
        padding: 0.4rem;
        box-shadow: 0 16px 36px rgb(15 23 42 / 0.16), 0 2px 6px rgb(15 23 42 / 0.08);
    }

    .hanab-module-menu__item {
        display: flex;
        width: 100%;
        min-height: 2.35rem;
        align-items: center;
        gap: 0.6rem;
        border: 0;
        border-radius: 0.6rem;
        background: transparent;
        padding: 0.4rem 0.6rem;
        color: #10233c;
        text-align: left;
        font-size: 0.875rem;
        font-weight: 600;
    }

    .hanab-module-menu__item:hover,
    .hanab-module-menu__item:focus-visible {
        background: #f4f7fb;
        outline: none;
    }

    .hanab-module-menu__item--active {
        background: #fdecea;
        color: #8f1d17;
    }

    .hanab-module-menu__item--active:hover,
    .hanab-module-menu__item--active:focus-visible {
        background: #f8d9d6;
    }

    .hanab-module-menu__check {
        color: #b9251c;
    }
</style>
