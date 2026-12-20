<template>
    <PageLayout :label="t('PORTAL_HELP')">
        <div class="flex min-h-0 flex-1 flex-col gap-3.5 overflow-y-auto px-1 pt-3 pb-4">
            <PortalPageHeader
                :title="t('PORTAL_HELP')"
                :subtitle="t('PORTAL_HELP_HINT')"
                icon="material-symbols:help-outline-rounded"
            />

            <div v-if="loading">
                <Skeleton class="h-32 rounded-2xl" />
            </div>
            <p v-else-if="error" class="m-0 text-sm font-medium text-error" role="alert">{{ error }}</p>
            <div v-else class="grid gap-3.5 lg:grid-cols-2">
                <article class="rounded-2xl border border-list-border bg-list-surface p-4 shadow-[0_10px_28px_-22px_rgba(15,23,42,0.55)]">
                    <h2 class="m-0 text-sm font-semibold text-list-text">{{ t('PORTAL_SUPPORT') }}</h2>
                    <p class="m-0 mt-2 text-sm leading-6 text-list-text-muted">{{ t('PORTAL_SUPPORT_HINT') }}</p>
                    <dl class="mt-3 grid gap-2">
                        <div>
                            <dt class="text-xs font-medium text-list-text-muted">{{ t('GENERAL_CUSTOMER') }}</dt>
                            <dd class="m-0 mt-0.5 text-sm font-semibold text-list-text">{{ me?.customer.name || '—' }}</dd>
                        </div>
                        <div v-if="me?.customer.email">
                            <dt class="text-xs font-medium text-list-text-muted">{{ t('GENERAL_EMAIL') }}</dt>
                            <dd class="m-0 mt-0.5 text-sm">
                                <a :href="`mailto:${me.customer.email}`" class="font-semibold text-primary">{{ me.customer.email }}</a>
                            </dd>
                        </div>
                        <div v-if="me?.customer.phone">
                            <dt class="text-xs font-medium text-list-text-muted">{{ t('GENERAL_PHONE') }}</dt>
                            <dd class="m-0 mt-0.5 text-sm">
                                <a :href="`tel:${me.customer.phone}`" class="font-semibold text-primary">{{ me.customer.phone }}</a>
                            </dd>
                        </div>
                    </dl>
                    <p v-if="!me?.customer.email && !me?.customer.phone" class="m-0 mt-3 text-sm text-list-text-muted">{{ t('PORTAL_SUPPORT_EMPTY') }}</p>
                </article>
                <article class="rounded-2xl border border-list-border bg-list-surface p-4 shadow-[0_10px_28px_-22px_rgba(15,23,42,0.55)]">
                    <h2 class="m-0 text-sm font-semibold text-list-text">{{ t('PORTAL_NAV_NEW') }}</h2>
                    <p class="m-0 mt-2 text-sm leading-6 text-list-text-muted">{{ t('PORTAL_HELP_REQUEST_HINT') }}</p>
                    <div class="mt-4">
                        <PortalCreateMenu />
                    </div>
                </article>
            </div>
        </div>
    </PageLayout>
</template>

<script lang="ts" setup>
    import { onMounted, ref } from 'vue';
    import { useI18n } from 'vue-i18n';
    import { PageLayout } from '@freelance/vue-ui';
    import http from '@/utils/http';
    import Skeleton from '@/components/skeleton/Skeleton.vue';
    import PortalPageHeader from '@/components/portal/PortalPageHeader.vue';
    import PortalCreateMenu from '@/components/portal/PortalCreateMenu.vue';
    import type { PortalMe } from '@/modules/types/field-service/portal.ts';

    defineOptions({ name: 'portal-help-page' });

    const { t } = useI18n();
    const loading = ref(true);
    const error = ref('');
    const me = ref<PortalMe | null>(null);

    onMounted(async () => {
        try {
            const response = await http.get<{ data: PortalMe }>('portal/me');
            me.value = response.data.data;
        } catch {
            error.value = t('PORTAL_UNAVAILABLE');
        } finally {
            loading.value = false;
        }
    });
</script>
