<template>
    <PageLayout :label="t('PORTAL_NAV_REQUESTS')">
        <div class="flex min-h-0 flex-1 flex-col gap-3.5 overflow-y-auto px-1 pt-3 pb-4">
            <PortalPageHeader
                :title="t('PORTAL_NAV_REQUESTS')"
                :subtitle="t('PORTAL_REQUESTS_HINT')"
                icon="material-symbols:assignment-outline-rounded"
            >
                <template #actions>
                    <PortalCreateMenu />
                </template>
            </PortalPageHeader>

            <form class="grid gap-3 rounded-2xl border border-list-border bg-list-surface p-3.5 shadow-[0_10px_28px_-22px_rgba(15,23,42,0.55)] sm:grid-cols-[minmax(0,1fr)_12rem_auto]" @submit.prevent="load">
                <label class="text-sm text-list-text">
                    {{ t('PORTAL_SEARCH') }}
                    <input v-model="search" class="mt-1 h-10 w-full rounded-lg border border-list-border bg-list-surface px-3" type="search" />
                </label>
                <label class="text-sm text-list-text">
                    {{ t('SERVICE_REQUEST_STATUS') }}
                    <select v-model="status" class="mt-1 h-10 w-full rounded-lg border border-list-border bg-list-surface px-3">
                        <option value="">{{ t('PORTAL_STATUS_ALL') }}</option>
                        <option value="new">{{ t('GENERAL_NEW') }}</option>
                        <option value="in_review">{{ t('GENERAL_IN_REVIEW') }}</option>
                        <option value="handled">{{ t('GENERAL_HANDLED') }}</option>
                    </select>
                </label>
                <button class="h-10 self-end rounded-lg border border-list-border bg-list-surface px-4 text-sm font-semibold text-list-text" type="submit">
                    {{ t('PORTAL_SEARCH_ACTION') }}
                </button>
            </form>

            <div v-if="loading" class="flex flex-col gap-2">
                <Skeleton v-for="index in 5" :key="index" class="h-14 rounded-xl" />
            </div>
            <p v-else-if="error" class="m-0 text-sm font-medium text-error" role="alert">{{ error }}</p>
            <div v-else-if="requests.length === 0" class="rounded-2xl border border-list-border bg-list-surface px-5 py-8 text-center">
                <p class="m-0 text-sm font-semibold text-list-text">{{ t('PORTAL_REQUESTS_EMPTY') }}</p>
                <p class="m-0 mt-1 text-sm text-list-text-muted">{{ t('PORTAL_REQUESTS_EMPTY_HINT') }}</p>
            </div>
            <ul v-else class="m-0 flex list-none flex-col overflow-hidden rounded-2xl border border-list-border bg-list-surface p-0 shadow-[0_10px_28px_-22px_rgba(15,23,42,0.55)]">
                <li v-for="item in requests" :key="item.id" class="border-t border-list-border first:border-t-0">
                    <RouterLink
                        :to="{ name: 'portal-request-detail', params: { id: String(item.id) } }"
                        class="flex min-w-0 items-center gap-3 px-4 py-3 hover:bg-list-canvas focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                    >
                        <span class="hidden w-32 shrink-0 text-sm font-semibold text-primary sm:block">{{ item.reference }}</span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-semibold text-list-text">{{ item.title }}</span>
                            <span class="mt-0.5 block truncate text-xs text-list-text-muted">
                                <span class="sm:hidden">{{ item.reference }} · </span>
                                {{ item.service_site?.name || t('SERVICE_REQUEST_SITE_UNKNOWN') }}
                                <template v-if="item.request_type"> · {{ t(portalRequestTypeKey(item.request_type)) }}</template>
                                · {{ portalDateTime(item.updated_at || item.received_at, locale) }}
                            </span>
                        </span>
                        <PortalStatusBadge :status="item.status" />
                        <Icon icon="material-symbols:chevron-right-rounded" class="size-4 shrink-0 text-list-text-muted" aria-hidden="true" />
                    </RouterLink>
                </li>
            </ul>
        </div>
    </PageLayout>
</template>

<script lang="ts" setup>
    import { onMounted, ref } from 'vue';
    import { RouterLink, useRoute } from 'vue-router';
    import { useI18n } from 'vue-i18n';
    import { Icon } from '@iconify/vue';
    import { PageLayout } from '@freelance/vue-ui';
    import http from '@/utils/http';
    import Skeleton from '@/components/skeleton/Skeleton.vue';
    import PortalStatusBadge from '@/components/portal/PortalStatusBadge.vue';
    import PortalPageHeader from '@/components/portal/PortalPageHeader.vue';
    import PortalCreateMenu from '@/components/portal/PortalCreateMenu.vue';
    import { portalDateTime, portalRequestTypeKey } from '@/modules/utils/portalUi';
    import type { PortalServiceRequest } from '@/modules/types/field-service/portal.ts';

    defineOptions({ name: 'portal-request-list-page' });

    const { t, locale } = useI18n();
    const route = useRoute();
    const loading = ref(true);
    const error = ref('');
    const search = ref('');
    const status = ref(typeof route.query.status === 'string' ? route.query.status : '');
    const requests = ref<PortalServiceRequest[]>([]);

    async function load(): Promise<void> {
        loading.value = true;
        error.value = '';
        try {
            const response = await http.get<{ data: PortalServiceRequest[] }>('portal/service-requests', {
                params: {
                    search: search.value || undefined,
                    status: status.value || undefined,
                    per_page: 50,
                },
            });
            requests.value = response.data.data;
        } catch {
            error.value = t('PORTAL_UNAVAILABLE');
        } finally {
            loading.value = false;
        }
    }

    onMounted(() => {
        void load();
    });
</script>
