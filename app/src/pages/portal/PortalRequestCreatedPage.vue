<template>
    <PageLayout :label="t('PORTAL_CREATED_TITLE')">
        <div class="flex min-h-0 flex-1 flex-col overflow-y-auto px-1 pt-3 pb-4">
            <div class="mx-auto flex w-full max-w-6xl flex-col gap-6">
                <div v-if="loading" class="grid gap-4">
                    <Skeleton class="h-28 rounded-2xl" />
                    <Skeleton class="h-56 rounded-2xl" />
                </div>
                <div v-else-if="error" class="flex flex-col gap-3">
                    <p class="m-0 text-sm font-medium text-error" role="alert">{{ error }}</p>
                    <RouterLink :to="{ name: 'portal-requests' }" class="w-fit text-sm font-semibold text-primary">{{ t('PORTAL_BACK') }}</RouterLink>
                </div>
                <template v-else-if="request">
                    <header class="relative isolate rounded-2xl border border-list-border bg-list-surface px-4 py-4 sm:px-5">
                        <div class="flex min-w-0 items-start gap-3.5">
                            <div class="grid size-11 shrink-0 place-items-center rounded-xl bg-success-light text-success" aria-hidden="true">
                                <Icon icon="material-symbols:check-circle-outline-rounded" class="size-6" />
                            </div>
                            <div class="min-w-0">
                                <h1 class="m-0 text-xl font-semibold tracking-tight text-list-text sm:text-2xl">{{ t('PORTAL_CREATED_TITLE') }}</h1>
                                <p class="mt-1 text-sm leading-6 text-list-text-muted">{{ t('PORTAL_CREATED_BODY') }}</p>
                                <div class="mt-3 flex flex-wrap items-center gap-2">
                                    <span class="text-sm text-list-text-muted">{{ t('PORTAL_CREATED_REFERENCE') }}</span>
                                    <span class="rounded-lg bg-primary-light px-2.5 py-1 text-sm font-semibold text-primary">{{ request.reference }}</span>
                                    <button
                                        type="button"
                                        class="inline-flex h-8 cursor-pointer items-center gap-1 rounded-lg border border-list-border px-2.5 text-xs font-semibold text-list-text focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                                        @click="copyReference"
                                    >
                                        <Icon icon="material-symbols:content-copy-outline-rounded" class="size-4" aria-hidden="true" />
                                        {{ copied ? t('PORTAL_CREATED_COPIED') : t('PORTAL_CREATED_COPY') }}
                                    </button>
                                    <span class="sr-only" aria-live="polite">{{ copied ? t('PORTAL_CREATED_COPIED') : '' }}</span>
                                </div>
                            </div>
                        </div>
                    </header>

                    <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1.7fr)_minmax(16rem,0.8fr)]">
                        <article class="rounded-2xl border border-list-border bg-list-surface p-4 sm:p-5">
                            <h2 class="m-0 text-sm font-semibold text-list-text">{{ t('PORTAL_CREATE_DETAILS_TITLE') }}</h2>
                            <dl class="mt-4 grid gap-3 sm:grid-cols-2">
                                <div>
                                    <dt class="text-xs font-medium text-list-text-muted">{{ t('SERVICE_REQUEST_SUBJECT') }}</dt>
                                    <dd class="m-0 mt-0.5 text-sm font-semibold text-list-text">{{ request.title }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-medium text-list-text-muted">{{ t('PORTAL_TYPE_LABEL') }}</dt>
                                    <dd class="m-0 mt-0.5 text-sm font-semibold text-list-text">{{ t(portalRequestTypeKey(request.request_type)) }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-medium text-list-text-muted">{{ t('SERVICE_SITE') }}</dt>
                                    <dd class="m-0 mt-0.5 text-sm font-semibold text-list-text">{{ request.service_site?.name || t('SERVICE_REQUEST_SITE_UNKNOWN') }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-medium text-list-text-muted">{{ t('PORTAL_CREATED_SUBMITTED') }}</dt>
                                    <dd class="m-0 mt-0.5 text-sm font-semibold text-list-text">{{ portalDateTime(request.received_at, locale) }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-medium text-list-text-muted">{{ t('PORTAL_CREATE_REPORTER') }}</dt>
                                    <dd class="m-0 mt-0.5 text-sm font-semibold text-list-text">{{ request.reporter_name }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-medium text-list-text-muted">{{ t('SERVICE_REQUEST_STATUS') }}</dt>
                                    <dd class="m-0 mt-1"><PortalStatusBadge :status="request.status" /></dd>
                                </div>
                            </dl>
                        </article>

                        <aside class="rounded-2xl border border-list-border bg-list-surface p-4">
                            <h2 class="m-0 mb-3 text-sm font-semibold text-list-text">{{ t('PORTAL_CREATED_PROGRESS') }}</h2>
                            <StatusTimeline :items="timeline" />
                        </aside>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <RouterLink
                            :to="{ name: 'portal-request-detail', params: { id: String(request.id) } }"
                            class="inline-flex h-10 items-center rounded-lg bg-primary px-4 text-sm font-semibold text-on-brand"
                        >
                            {{ t('PORTAL_CREATED_VIEW') }}
                        </RouterLink>
                        <RouterLink :to="{ name: 'portal-home' }" class="inline-flex h-10 items-center rounded-lg border border-list-border px-4 text-sm font-semibold text-list-text">
                            {{ t('PORTAL_CREATED_HOME') }}
                        </RouterLink>
                        <RouterLink :to="{ name: 'portal-request-create' }" class="inline-flex h-10 items-center rounded-lg border border-list-border px-4 text-sm font-semibold text-list-text">
                            {{ t('PORTAL_CREATED_NEW') }}
                        </RouterLink>
                    </div>
                </template>
            </div>
        </div>
    </PageLayout>
</template>

<script lang="ts" setup>
    import { computed, onMounted, ref } from 'vue';
    import { RouterLink, useRoute } from 'vue-router';
    import { useI18n } from 'vue-i18n';
    import { Icon } from '@iconify/vue';
    import { PageLayout } from '@freelance/vue-ui';
    import http from '@/utils/http';
    import Skeleton from '@/components/skeleton/Skeleton.vue';
    import PortalStatusBadge from '@/components/portal/PortalStatusBadge.vue';
    import StatusTimeline from '@/components/portal/StatusTimeline.vue';
    import { portalDateTime, portalRequestTypeKey } from '@/modules/utils/portalUi';
    import type { PortalServiceRequest } from '@/modules/types/field-service/portal.ts';

    defineOptions({ name: 'portal-request-created-page' });

    const { t, locale } = useI18n();
    const route = useRoute();
    const loading = ref(true);
    const error = ref('');
    const copied = ref(false);
    const request = ref<PortalServiceRequest | null>(null);

    const timeline = computed(() => {
        const status = request.value?.status ?? 'new';
        return [
            {
                id: 'received',
                title: t('PORTAL_CREATED_STEP_RECEIVED'),
                description: t('PORTAL_CREATED_STEP_RECEIVED_HINT'),
                state: 'complete' as const,
            },
            {
                id: 'review',
                title: t('PORTAL_CREATED_STEP_REVIEW'),
                description: t('PORTAL_CREATED_STEP_REVIEW_HINT'),
                state: status === 'new' ? 'upcoming' as const : status === 'in_review' ? 'active' as const : 'complete' as const,
            },
            {
                id: 'followup',
                title: t('PORTAL_CREATED_STEP_FOLLOWUP'),
                description: t('PORTAL_CREATED_STEP_FOLLOWUP_HINT'),
                state: status === 'handled' ? 'active' as const : 'upcoming' as const,
            },
        ];
    });

    async function copyReference(): Promise<void> {
        if (!request.value) return;
        const reference = request.value.reference;
        try {
            await navigator.clipboard.writeText(reference);
            copied.value = true;
            return;
        } catch {
            copied.value = copyWithFallback(reference);
        }
    }

    function copyWithFallback(value: string): boolean {
        const field = document.createElement('textarea');
        field.value = value;
        field.setAttribute('readonly', '');
        field.style.position = 'fixed';
        field.style.left = '-9999px';
        document.body.appendChild(field);
        field.select();
        const copiedOk = document.execCommand('copy');
        document.body.removeChild(field);
        return copiedOk;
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
