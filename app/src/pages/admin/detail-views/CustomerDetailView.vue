<template>
    <BaseDetail
        :description="t('CUSTOMER_EDIT_DESCRIPTION')"
        :model="Customer"
        icon="material-symbols:apartment-rounded"
        background-effect="soft-wave"
        :title="t('CUSTOMER_DETAILS')"
    />
</template>

<script setup lang="ts">
    import { useI18n } from 'vue-i18n';
    import Customer from '@/models/field-service/Customer.ts';
    import BaseDetail from '@/components/details/BaseDetail.vue';

    const { t } = useI18n();
</script>
