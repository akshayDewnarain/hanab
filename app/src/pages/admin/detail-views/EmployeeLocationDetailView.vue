<template>
    <BaseDetail
        :description="t('EMPLOYEE_LOCATION_EDIT_DESCRIPTION')"
        :model="EmployeeLocation"
        icon="material-symbols:location-on-outline-rounded"
        background-effect="soft-wave"
        :title="t('EMPLOYEE_LOCATION_EDIT_TITLE')"
    />
</template>

<script setup lang="ts">
    import { useI18n } from 'vue-i18n';
    import EmployeeLocation from '@/models/employees/EmployeeLocation.ts';
    import BaseDetail from '@/components/details/BaseDetail.vue';

    const { t } = useI18n();
</script>
