<template>
    <BaseDetail
        :description="t('SKILL_EDIT_DESCRIPTION')"
        :model="Skill"
        icon="material-symbols:psychology-alt-outline-rounded"
        background-effect="soft-wave"
        :title="t('SKILL_EDIT_TITLE')"
    />
</template>

<script setup lang="ts">
    import { useI18n } from 'vue-i18n';
    import Skill from '@/models/employees/Skill.ts';
    import BaseDetail from '@/components/details/BaseDetail.vue';

    const { t } = useI18n();
</script>
