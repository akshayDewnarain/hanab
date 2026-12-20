<template>
    <div class="flex h-full w-full flex-col">
        <ListView create-label="PLANNED_MAINTENANCE_NEW" entity="planned-maintenances" :enable-default-actions="canCreate" :model="PlannedMaintenance" :use-u-r-l-queries="useUrlQueries" />
    </div>
</template>

<script setup lang="ts">
    import { computed } from 'vue';
    import ListView from '@/components/list-views/ListView.vue';
    import PlannedMaintenance from '@/models/field-service/PlannedMaintenance.ts';
    import { useAuthStore } from '@/stores/auth';

    withDefaults(defineProps<{ useUrlQueries?: boolean }>(), { useUrlQueries: true });

    const canCreate = computed(() => useAuthStore().hasPermission('create planned_maintenances'));
</script>
