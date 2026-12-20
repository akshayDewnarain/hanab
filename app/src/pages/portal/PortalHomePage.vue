<template>
    <PageLayout :label="t('PORTAL_NAV_OVERVIEW')">
        <div class="relative flex min-h-0 flex-1 flex-col">
            <div class="min-h-0 flex-1 overflow-y-auto pt-3">
                <div class="flex min-h-full flex-col gap-3.5 px-1 pb-4">
                    <PortalPageHeader
                        :title="welcomeTitle"
                        :eyebrow="me?.customer.name || t('PORTAL_TITLE')"
                        :subtitle="t('PORTAL_WELCOME_BODY')"
                        icon="material-symbols:waving-hand-outline-rounded"
                    >
                        <template #actions>
                            <PortalCreateMenu />
                        </template>
                    </PortalPageHeader>

                    <div v-if="error" class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-list-border bg-list-surface px-4 py-3">
                        <p class="m-0 text-sm text-list-text">{{ error }}</p>
                        <button type="button" class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-primary px-3 text-sm font-semibold text-on-brand" @click="load">
                            {{ t('PORTAL_RETRY') }}
                        </button>
                    </div>

                    <section v-else class="grid grid-cols-2 items-stretch gap-3.5 xl:grid-cols-3" :aria-label="t('PORTAL_NAV_OVERVIEW')">
                        <template v-if="loading">
                            <Skeleton v-for="index in 3" :key="index" class="h-[5.5rem] rounded-2xl" />
                        </template>
                        <template v-else>
                            <RouterLink
                                v-for="card in kpiCards"
                                :key="card.id"
                                :to="card.to"
                                class="flex min-h-[5.5rem] items-center gap-3 rounded-2xl border border-list-border bg-list-surface px-3.5 py-3 shadow-[0_10px_28px_-22px_rgba(15,23,42,0.55)] transition hover:-translate-y-px hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                            >
                                <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-list-canvas text-primary" aria-hidden="true">
                                    <Icon :icon="card.icon" class="size-5" />
                                </span>
                                <span class="min-w-0">
                                    <span class="block text-3xl font-semibold tabular-nums leading-none text-list-text">{{ card.value }}</span>
                                    <span class="mt-1.5 block text-xs font-medium leading-4 text-list-text-muted sm:text-sm">{{ card.label }}</span>
                                </span>
                            </RouterLink>
                        </template>
                    </section>

                    <section class="grid min-w-0 items-start gap-3.5 xl:grid-cols-[minmax(0,1.7fr)_minmax(16rem,0.8fr)]">
                        <div class="flex min-w-0 flex-col gap-3.5">
                            <article class="rounded-2xl border border-list-border bg-list-surface p-3.5 shadow-[0_10px_28px_-22px_rgba(15,23,42,0.55)]">
                                <div class="mb-2.5 flex items-start justify-between gap-3">
                                    <h2 class="m-0 text-sm font-semibold text-list-text">{{ t('PORTAL_RECENT_REQUESTS') }}</h2>
                                    <RouterLink :to="{ name: 'portal-requests' }" class="text-xs font-semibold text-primary">{{ t('PORTAL_NAV_REQUESTS') }}</RouterLink>
                                </div>
                                <div v-if="loading" class="flex flex-col gap-2">
                                    <Skeleton v-for="index in 4" :key="index" class="h-12 rounded-xl" />
                                </div>
                                <p v-else-if="!summary?.recent_requests.length" class="m-0 rounded-xl bg-list-canvas px-3 py-3 text-sm text-list-text-muted">{{ t('PORTAL_REQUESTS_EMPTY') }}</p>
                                <ul v-else class="m-0 flex list-none flex-col p-0">
                                    <li v-for="item in summary.recent_requests" :key="item.id" class="border-t border-list-border first:border-t-0">
                                        <RouterLink
                                            :to="{ name: 'portal-request-detail', params: { id: String(item.id) } }"
                                            class="flex min-w-0 items-center gap-3 rounded-lg px-1 py-2 hover:bg-list-canvas focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                                        >
                                            <span class="min-w-0 flex-1">
                                                <span class="block truncate text-sm font-semibold text-list-text">{{ item.title }}</span>
                                                <span class="mt-0.5 block truncate text-xs text-list-text-muted">
                                                    {{ item.reference }}
                                                    · {{ item.service_site?.name || t('SERVICE_REQUEST_SITE_UNKNOWN') }}
                                                    · {{ portalDateTime(item.updated_at || item.received_at, locale) }}
                                                </span>
                                            </span>
                                            <PortalStatusBadge :status="item.status" />
                                            <Icon icon="material-symbols:chevron-right-rounded" class="size-4 shrink-0 text-list-text-muted" aria-hidden="true" />
                                        </RouterLink>
                                    </li>
                                </ul>
                            </article>

                            <article class="rounded-2xl border border-list-border bg-list-surface p-3.5 shadow-[0_10px_28px_-22px_rgba(15,23,42,0.55)]">
                                <h2 class="m-0 text-sm font-semibold text-list-text">{{ t('PORTAL_UPDATES') }}</h2>
                                <p class="m-0 mt-0.5 text-xs text-list-text-muted">{{ t('PORTAL_UPDATES_HINT') }}</p>
                                <div v-if="loading" class="mt-3">
                                    <Skeleton class="h-24 rounded-xl" />
                                </div>
                                <p v-else-if="!summary?.recent_updates.length" class="m-0 mt-3 rounded-xl bg-list-canvas px-3 py-3 text-sm text-list-text-muted">{{ t('PORTAL_UPDATES_EMPTY') }}</p>
                                <ol v-else class="relative m-0 mt-3 list-none p-0">
                                    <li v-for="(update, index) in summary.recent_updates" :key="update.id" class="relative flex gap-3 pb-3 last:pb-0">
                                        <div class="relative flex w-4 shrink-0 justify-center">
                                            <span v-if="index < summary.recent_updates.length - 1" class="absolute top-3 bottom-[-0.75rem] w-px bg-list-border" aria-hidden="true" />
                                            <span class="relative z-[1] mt-1 size-2.5 rounded-full bg-primary" aria-hidden="true" />
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <RouterLink
                                                v-if="update.service_request"
                                                :to="{ name: 'portal-request-detail', params: { id: String(update.service_request.id) } }"
                                                class="text-sm font-semibold text-primary"
                                            >
                                                {{ update.service_request.reference }} · {{ update.service_request.title }}
                                            </RouterLink>
                                            <p class="m-0 mt-1 text-sm leading-6 text-list-text">{{ update.message }}</p>
                                            <p class="m-0 mt-1 text-xs text-list-text-muted">{{ portalDateTime(update.created_at, locale) }}</p>
                                        </div>
                                    </li>
                                </ol>
                            </article>
                        </div>

                        <aside class="flex min-w-0 flex-col gap-3.5">
                            <article class="rounded-2xl border border-list-border bg-list-surface p-3.5 shadow-[0_10px_28px_-22px_rgba(15,23,42,0.55)]">
                                <h2 class="m-0 text-sm font-semibold text-list-text">{{ t('PORTAL_SUPPORT') }}</h2>
                                <p class="m-0 mt-0.5 text-xs leading-5 text-list-text-muted">{{ t('PORTAL_SUPPORT_HINT') }}</p>
                                <div v-if="loading" class="mt-3">
                                    <Skeleton class="h-20 rounded-xl" />
                                </div>
                                <dl v-else class="mt-3 grid gap-2">
                                    <div>
                                        <dt class="text-xs font-medium text-list-text-muted">{{ t('GENERAL_CUSTOMER') }}</dt>
                                        <dd class="m-0 mt-0.5 text-sm font-semibold text-list-text">{{ me?.customer.name || '—' }}</dd>
                                    </div>
                                    <div v-if="me?.customer.email">
                                        <dt class="text-xs font-medium text-list-text-muted">{{ t('GENERAL_EMAIL') }}</dt>
                                        <dd class="m-0 mt-0.5 text-sm text-list-text">
                                            <a :href="`mailto:${me.customer.email}`" class="font-semibold text-primary">{{ me.customer.email }}</a>
                                        </dd>
                                    </div>
                                    <div v-if="me?.customer.phone">
                                        <dt class="text-xs font-medium text-list-text-muted">{{ t('GENERAL_PHONE') }}</dt>
                                        <dd class="m-0 mt-0.5 text-sm text-list-text">
                                            <a :href="`tel:${me.customer.phone}`" class="font-semibold text-primary">{{ me.customer.phone }}</a>
                                        </dd>
                                    </div>
                                    <p v-if="!me?.customer.email && !me?.customer.phone" class="m-0 text-sm text-list-text-muted">{{ t('PORTAL_SUPPORT_EMPTY') }}</p>
                                </dl>
                                <RouterLink :to="{ name: 'portal-help' }" class="mt-3 inline-flex text-xs font-semibold text-primary">{{ t('PORTAL_HELP') }}</RouterLink>
                            </article>
                        </aside>
                    </section>
                </div>
            </div>
        </div>
    </PageLayout>
</template>

<script lang="ts" setup>
    import { computed, onMounted, ref } from 'vue';
    import { RouterLink } from 'vue-router';
    import { useI18n } from 'vue-i18n';
    import { Icon } from '@iconify/vue';
    import { PageLayout } from '@freelance/vue-ui';
    import http from '@/utils/http';
    import Skeleton from '@/components/skeleton/Skeleton.vue';
    import PortalStatusBadge from '@/components/portal/PortalStatusBadge.vue';
    import PortalPageHeader from '@/components/portal/PortalPageHeader.vue';
    import PortalCreateMenu from '@/components/portal/PortalCreateMenu.vue';
    import { portalDateTime, portalFirstName } from '@/modules/utils/portalUi';
    import type { PortalMe, PortalSummary } from '@/modules/types/field-service/portal.ts';

    defineOptions({ name: 'portal-home-page' });

    const { t, locale } = useI18n();
    const loading = ref(true);
    const error = ref('');
    const me = ref<PortalMe | null>(null);
    const summary = ref<PortalSummary | null>(null);

    const welcomeTitle = computed(() => t('PORTAL_WELCOME_NAMED', { name: portalFirstName(me.value?.user.name) || t('PORTAL_TITLE') }));

    const kpiCards = computed(() => [
        {
            id: 'open',
            value: summary.value?.open_requests ?? 0,
            label: t('PORTAL_KPI_OPEN'),
            icon: 'material-symbols:inbox-outline-rounded',
            to: { name: 'portal-requests' },
        },
        {
            id: 'review',
            value: summary.value?.in_review_requests ?? 0,
            label: t('PORTAL_KPI_REVIEW'),
            icon: 'material-symbols:pending-actions-rounded',
            to: { name: 'portal-requests', query: { status: 'in_review' } },
        },
        {
            id: 'sites',
            value: summary.value?.service_sites ?? 0,
            label: t('PORTAL_KPI_SITES'),
            icon: 'material-symbols:location-on-outline-rounded',
            to: { name: 'portal-locations' },
        },
    ]);

    async function load(): Promise<void> {
        loading.value = true;
        error.value = '';
        try {
            const [context, overview] = await Promise.all([
                http.get<{ data: PortalMe }>('portal/me'),
                http.get<{ data: PortalSummary }>('portal/summary'),
            ]);
            me.value = context.data.data;
            summary.value = overview.data.data;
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
