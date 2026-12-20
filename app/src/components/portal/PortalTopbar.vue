<template>
    <Topbar
        class="z-20! shadow-sm"
        :account="account"
        :account-actions="accountActions"
        :preferences="preferences"
        :show-search="false"
        :show-notifications="false"
        :labels="{
            account: t('TOPBAR_ACCOUNT_MENU'),
            breadcrumbs: t('TOPBAR_BREADCRUMB'),
        }"
        @account-action="onAccountAction"
        @preference-change="onPreferenceChange"
    >
        <template #start>
            <div class="flex min-w-0 items-center gap-3">
                <button
                    v-if="showMenuButton"
                    type="button"
                    class="inline-flex size-9 cursor-pointer items-center justify-center rounded-lg border border-list-border text-list-text"
                    :aria-label="t('PORTAL_NAVIGATION')"
                    :aria-expanded="menuOpen"
                    @click="$emit('toggle-menu')"
                >
                    <Icon icon="material-symbols:menu-rounded" class="size-5" />
                </button>
                <div class="min-w-0">
                    <p class="m-0 truncate text-sm font-semibold text-list-text">{{ customerName || t('PORTAL_TITLE') }}</p>
                    <nav v-if="crumbs.length" class="mt-0.5 flex min-w-0 items-center gap-1 text-xs text-list-text-muted" :aria-label="t('TOPBAR_BREADCRUMB')">
                        <template v-for="(crumb, index) in crumbs" :key="crumb.path">
                            <Icon v-if="index > 0" icon="material-symbols:chevron-right-rounded" class="size-3.5 shrink-0" aria-hidden="true" />
                            <RouterLink v-if="!crumb.current" :to="crumb.path" class="truncate hover:text-primary">{{ crumb.label }}</RouterLink>
                            <span v-else class="truncate font-medium text-list-text" aria-current="page">{{ crumb.label }}</span>
                        </template>
                    </nav>
                </div>
            </div>
        </template>
        <template #account-action="{ action }">
            <Icon v-if="action.icon" :icon="action.icon" class="h-5 w-5 shrink-0" />
            <span>{{ action.label }}</span>
        </template>
    </Topbar>
</template>

<script lang="ts" setup>
    import { computed } from 'vue';
    import { RouterLink, useRoute } from 'vue-router';
    import { useI18n } from 'vue-i18n';
    import { Icon } from '@iconify/vue';
    import { Topbar, type TopbarAccount, type TopbarAction, type TopbarPreference } from '@freelance/vue-ui';
    import { APP_LOCALE_STORAGE_KEY, type AppLocale, useLocalStorage } from '@/composables/useLocalStorage';
    import { useAuthStore } from '@/stores/auth';
    import { useModalService } from '@/composables/useModalService';
    import { ModalActionTarget } from '@/modules/enums/support/modals/ModalActionTarget.ts';
    import { ModalActionType } from '@/modules/enums/support/modals/ModalActionType.ts';
    import { ModalResultType } from '@/modules/enums/support/modals/ModalResultType.ts';
    import { ModalType } from '@/modules/enums/support/modals/ModalType.ts';
    import { ModalVariant } from '@/modules/enums/support/modals/ModalVariant.ts';
    import ConfirmationModal from '@/components/modals/content-modals/ConfirmationModal.vue';
    import http from '@/utils/http';
    import type { AxiosError } from 'axios';

    defineOptions({ name: 'portal-topbar' });

    defineProps<{
        customerName: string;
        menuOpen: boolean;
        showMenuButton: boolean;
    }>();

    defineEmits<{
        'toggle-menu': [];
    }>();

    const { t, locale } = useI18n();
    const route = useRoute();
    const authStore = useAuthStore();
    const modalService = useModalService();
    const { setLocalStorageItem } = useLocalStorage();

    const account = computed<TopbarAccount>(() => ({
        name: authStore.user?.name ?? '—',
        email: authStore.user?.email ?? '',
        role: t('PORTAL_TITLE'),
    }));

    const accountActions = computed<TopbarAction[]>(() => [
        { id: 'logout', label: t('SIDEBAR_ITEM_LOGOUT'), icon: 'material-symbols:logout-rounded', danger: true },
    ]);

    const preferences = computed<TopbarPreference[]>(() => [
        {
            id: 'language',
            label: t('APP_LANGUAGE'),
            icon: 'translate',
            value: locale.value === 'en' ? 'en' : 'nl',
            options: [
                { value: 'nl', label: `🇳🇱 ${t('APP_LANGUAGE_NL')}` },
                { value: 'en', label: `🇬🇧 ${t('APP_LANGUAGE_EN')}` },
            ],
        },
    ]);

    const crumbs = computed(() => {
        const items: { label: string; path: string; current: boolean }[] = [
            { label: t('PORTAL_NAV_OVERVIEW'), path: '/portal', current: route.name === 'portal-home' },
        ];

        if (route.name === 'portal-requests' || route.name === 'portal-request-detail' || route.name === 'portal-request-create' || route.name === 'portal-request-created') {
            items.push({ label: t('PORTAL_NAV_REQUESTS'), path: '/portal/meldingen', current: route.name === 'portal-requests' });
        }
        if (route.name === 'portal-request-create') {
            items.push({ label: t('PORTAL_CREATE_TITLE'), path: '/portal/meldingen/nieuw', current: true });
        }
        if (route.name === 'portal-request-created') {
            items.push({ label: t('PORTAL_CREATED_TITLE'), path: route.path, current: true });
        }
        if (route.name === 'portal-request-detail') {
            items.push({ label: t('SERVICE_REQUEST'), path: route.path, current: true });
        }
        if (route.name === 'portal-locations') {
            items.push({ label: t('PORTAL_NAV_LOCATIONS'), path: '/portal/locaties', current: true });
        }
        if (route.name === 'portal-help') {
            items.push({ label: t('PORTAL_HELP'), path: '/portal/hulp', current: true });
        }

        return items;
    });

    function onPreferenceChange(id: string, value: string): void {
        if (id === 'language' && (value === 'nl' || value === 'en')) {
            locale.value = value;
            setLocalStorageItem(APP_LOCALE_STORAGE_KEY, value as AppLocale);
        }
    }

    function onAccountAction(action: TopbarAction): void {
        if (action.id !== 'logout') return;
        modalService.open({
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
                        authStore.logout();
                        window.location.assign('/login');
                    })
                    .catch((error: AxiosError) => {
                        console.error('Logout failed:', error);
                    });
            },
        });
    }
</script>
