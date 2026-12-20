<template>
    <PageLayout :label="request?.title || t('SERVICE_REQUEST')">
        <div class="flex min-h-0 flex-1 flex-col gap-3.5 overflow-y-auto px-1 pt-3 pb-4">
            <div v-if="createdNotice" class="rounded-2xl border border-list-border bg-list-surface px-4 py-3" role="status">
                <p class="m-0 text-sm font-semibold text-success">{{ t('PORTAL_CREATED', { reference: createdNotice }) }}</p>
                <p class="mt-1 text-sm leading-6 text-list-text-muted">{{ t('PORTAL_CREATED_HINT') }}</p>
            </div>

            <div v-if="loading" class="flex flex-col gap-2">
                <Skeleton class="h-20 rounded-2xl" />
                <Skeleton class="h-40 rounded-2xl" />
            </div>
            <div v-else-if="error" class="flex flex-col gap-3">
                <p class="m-0 text-sm font-medium text-error" role="alert">{{ error }}</p>
                <RouterLink :to="{ name: 'portal-requests' }" class="w-fit text-sm font-semibold text-primary">{{ t('PORTAL_BACK') }}</RouterLink>
            </div>

            <template v-else-if="request">
                <PortalPageHeader
                    :title="request.title"
                    :eyebrow="request.reference"
                    :subtitle="request.service_site?.name || t('SERVICE_REQUEST_SITE_UNKNOWN')"
                    icon="material-symbols:assignment-outline-rounded"
                >
                    <template #actions>
                        <PortalStatusBadge :status="request.status" />
                    </template>
                </PortalPageHeader>

                <p class="m-0 rounded-xl border border-list-border bg-list-surface px-4 py-3 text-sm leading-6 text-list-text">{{ t('PORTAL_STATUS_NOTE') }}</p>

                <div class="grid gap-3.5 lg:grid-cols-[minmax(0,1.5fr)_minmax(16rem,0.8fr)]">
                    <article class="rounded-2xl border border-list-border bg-list-surface p-4 shadow-[0_10px_28px_-22px_rgba(15,23,42,0.55)]">
                        <h2 class="m-0 text-sm font-semibold text-list-text">{{ t('PORTAL_SECTION_REQUEST') }}</h2>
                        <dl class="mt-4 grid gap-3 sm:grid-cols-2">
                            <div>
                                <dt class="text-xs font-medium text-list-text-muted">{{ t('PORTAL_TYPE_LABEL') }}</dt>
                                <dd class="m-0 mt-0.5 text-sm font-semibold text-list-text">{{ t(portalRequestTypeKey(request.request_type)) }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-medium text-list-text-muted">{{ t('SERVICE_REQUEST_RECEIVED') }}</dt>
                                <dd class="m-0 mt-0.5 text-sm font-semibold text-list-text">{{ portalDateTime(request.received_at, locale) }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-medium text-list-text-muted">{{ t('SERVICE_SITE') }}</dt>
                                <dd class="m-0 mt-0.5 text-sm font-semibold text-list-text">{{ request.service_site?.name || t('SERVICE_REQUEST_SITE_UNKNOWN') }}</dd>
                            </div>
                            <div v-if="request.preferred_service_date">
                                <dt class="text-xs font-medium text-list-text-muted">{{ t('PORTAL_PREFERRED_DATE') }}</dt>
                                <dd class="m-0 mt-0.5 text-sm font-semibold text-list-text">
                                    {{ formatDay(request.preferred_service_date) }}
                                    <span v-if="request.preferred_time_window"> · {{ t(portalWindowKey(request.preferred_time_window)) }}</span>
                                </dd>
                            </div>
                        </dl>
                        <p class="mt-4 whitespace-pre-wrap text-sm leading-6 text-list-text">{{ request.description }}</p>
                        <p v-if="request.preferred_service_date" class="mt-3 text-xs text-list-text-muted">{{ t('PORTAL_PREFERRED_DATE_HINT') }}</p>
                    </article>

                    <article class="rounded-2xl border border-list-border bg-list-surface p-4 shadow-[0_10px_28px_-22px_rgba(15,23,42,0.55)]">
                        <h2 class="m-0 text-sm font-semibold text-list-text">{{ t('PORTAL_CONTACT') }}</h2>
                        <p class="m-0 mt-3 text-sm font-semibold text-list-text">{{ request.reporter_name }}</p>
                        <p v-if="request.reporter_email" class="m-0 mt-1 text-sm text-list-text-muted">{{ request.reporter_email }}</p>
                        <p v-if="request.reporter_phone" class="m-0 text-sm text-list-text-muted">{{ request.reporter_phone }}</p>
                        <p class="m-0 mt-4 text-sm text-list-text-muted">{{ request.customer?.name }}</p>
                    </article>
                </div>

                <article class="rounded-2xl border border-list-border bg-list-surface p-4 shadow-[0_10px_28px_-22px_rgba(15,23,42,0.55)]">
                    <h2 class="m-0 text-sm font-semibold text-list-text">{{ t('PORTAL_UPDATES') }}</h2>
                    <p class="mt-1 text-sm leading-6 text-list-text-muted">{{ t('PORTAL_UPDATES_HINT') }}</p>
                    <p v-if="!request.customer_updates?.length" class="mt-3 text-sm text-list-text-muted">{{ t('PORTAL_UPDATES_EMPTY') }}</p>
                    <ol v-else class="relative m-0 mt-4 list-none p-0">
                        <li v-for="update in request.customer_updates" :key="update.id" class="relative border-l border-list-border py-3 pl-5">
                            <span class="absolute top-4 -left-[5px] size-2.5 rounded-full bg-primary" aria-hidden="true" />
                            <p class="m-0 text-xs font-medium text-list-text-muted">{{ portalDateTime(update.created_at, locale) }}</p>
                            <p class="m-0 mt-1 whitespace-pre-wrap text-sm leading-6 text-list-text">{{ update.message }}</p>
                        </li>
                    </ol>
                </article>
            </template>
        </div>
    </PageLayout>
</template>

<script lang="ts" setup>
    import { computed, onMounted, ref } from 'vue';
    import { RouterLink, useRoute } from 'vue-router';
    import { useI18n } from 'vue-i18n';
    import { PageLayout } from '@freelance/vue-ui';
    import http from '@/utils/http';
    import Skeleton from '@/components/skeleton/Skeleton.vue';
    import PortalStatusBadge from '@/components/portal/PortalStatusBadge.vue';
    import PortalPageHeader from '@/components/portal/PortalPageHeader.vue';
    import { portalDateTime, portalLocalDate, portalRequestTypeKey, portalWindowKey } from '@/modules/utils/portalUi';
    import type { PortalServiceRequest } from '@/modules/types/field-service/portal.ts';

    defineOptions({ name: 'portal-request-detail-page' });

    const { t, locale } = useI18n();
    const route = useRoute();
    const loading = ref(true);
    const error = ref('');
    const request = ref<PortalServiceRequest | null>(null);
    const createdNotice = computed(() => (route.query.created === '1' && request.value ? request.value.reference : ''));

    function formatDay(value: string): string {
        return new Intl.DateTimeFormat(locale.value, { dateStyle: 'medium' }).format(portalLocalDate(value));
    }

    onMounted(async () => {
        try {
            const response = await http.get<{ data: PortalServiceRequest }>(`portal/service-requests/${route.params.id}`);
            request.value = response.data.data;
        } catch {
            error.value = t('PORTAL_REQUEST_UNAVAILABLE');
        } finally {
            loading.value = false;
        }
    });
</script>
