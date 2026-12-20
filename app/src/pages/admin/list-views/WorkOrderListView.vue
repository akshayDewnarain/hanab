<template>
    <ListView entity="work-orders" :enable-default-actions="canCreate" :model="WorkOrder" />
</template>

<script setup lang="ts">
    import { computed } from 'vue';
    import ListView from '@/components/list-views/ListView.vue';
    import WorkOrder from '@/models/field-service/WorkOrder.ts';
    import { useAuthStore } from '@/stores/auth';

    const canCreate = computed(() => useAuthStore().hasPermission('create work_orders'));
</script>
