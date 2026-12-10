<template>
    <BaseDetail
        :description="t('EMPLOYEE_ROLE_EDIT_DESCRIPTION')"
        :model="EmployeeRole"
        icon="material-symbols:badge-outline"
        background-effect="soft-wave"
        :title="t('EMPLOYEE_ROLE_EDIT_TITLE')"
    />
</template>

<script setup lang="ts">
    import { useI18n } from 'vue-i18n';
    import EmployeeRole from '@/models/employees/EmployeeRole.ts';
    import BaseDetail from '@/components/details/BaseDetail.vue';

    const { t } = useI18n();
</script>
