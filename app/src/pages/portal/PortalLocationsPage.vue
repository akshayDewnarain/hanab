<template>
    <PageLayout :label="t('PORTAL_NAV_LOCATIONS')">
        <div class="flex min-h-0 flex-1 flex-col gap-3.5 overflow-y-auto px-1 pt-3 pb-4">
            <PortalPageHeader
                :title="t('PORTAL_NAV_LOCATIONS')"
                :subtitle="t('PORTAL_LOCATIONS_HINT')"
                icon="material-symbols:location-on-outline-rounded"
            />

            <div v-if="loading" class="flex flex-col gap-2">
                <Skeleton v-for="index in 3" :key="index" class="h-16 rounded-xl" />
            </div>
            <p v-else-if="error" class="m-0 text-sm font-medium text-error" role="alert">{{ error }}</p>
            <p v-else-if="!sites.length" class="m-0 rounded-2xl border border-list-border bg-list-surface px-4 py-6 text-sm text-list-text-muted">{{ t('PORTAL_NO_SITES') }}</p>
            <ul v-else class="m-0 flex list-none flex-col overflow-hidden rounded-2xl border border-list-border bg-list-surface p-0 shadow-[0_10px_28px_-22px_rgba(15,23,42,0.55)]">
                <li v-for="site in sites" :key="site.id" class="border-t border-list-border px-4 py-3 first:border-t-0">
                    <p class="m-0 text-sm font-semibold text-list-text">{{ site.name }}</p>
                    <p class="m-0 mt-0.5 text-sm text-list-text-muted">{{ siteAddress(site) }}</p>
                </li>
            </ul>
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
    import type { PortalSite } from '@/modules/types/field-service/portal.ts';

    defineOptions({ name: 'portal-locations-page' });

    const { t } = useI18n();
    const loading = ref(true);
    const error = ref('');
    const sites = ref<PortalSite[]>([]);

    function siteAddress(site: PortalSite): string {
        return [site.street, [site.postal_code, site.city].filter(Boolean).join(' '), site.country].filter(Boolean).join(', ') || t('SERVICE_REQUEST_SITE_UNKNOWN');
    }

    onMounted(async () => {
        try {
            const response = await http.get<{ data: PortalSite[] }>('portal/service-sites');
            sites.value = response.data.data;
        } catch {
            error.value = t('PORTAL_UNAVAILABLE');
        } finally {
            loading.value = false;
        }
    });
</script>
