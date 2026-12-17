<template>
    <BaseDetail
        :description="t('SERVICE_SITE_EDIT_DESCRIPTION')"
        :model="ServiceSite"
        icon="material-symbols:location-on-outline-rounded"
        background-effect="soft-wave"
        :title="t('SERVICE_SITE_DETAILS')"
    />
</template>

<script setup lang="ts">
    import { useI18n } from 'vue-i18n';
    import ServiceSite from '@/models/field-service/ServiceSite.ts';
    import BaseDetail from '@/components/details/BaseDetail.vue';

    const { t } = useI18n();
</script>
