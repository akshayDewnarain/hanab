<template>
    <BaseDetail
        :description="t('CERTIFICATE_EDIT_DESCRIPTION')"
        :model="Certificate"
        icon="material-symbols:workspace-premium-outline-rounded"
        background-effect="soft-wave"
        :title="t('CERTIFICATE_EDIT_TITLE')"
    />
</template>

<script setup lang="ts">
    import { useI18n } from 'vue-i18n';
    import Certificate from '@/models/employees/Certificate.ts';
    import BaseDetail from '@/components/details/BaseDetail.vue';

    const { t } = useI18n();
</script>
