<template>
    <BaseDetail
        :description="t('ORGANIZATION_LEVEL_EDIT_DESCRIPTION')"
        :model="OrganizationLevel"
        icon="material-symbols:account-tree-outline-rounded"
        background-effect="soft-wave"
        :title="t('ORGANIZATION_LEVEL_EDIT_TITLE')"
    />
</template>

<script setup lang="ts">
    import { useI18n } from 'vue-i18n';
    import OrganizationLevel from '@/models/employees/OrganizationLevel.ts';
    import BaseDetail from '@/components/details/BaseDetail.vue';

    const { t } = useI18n();
</script>
