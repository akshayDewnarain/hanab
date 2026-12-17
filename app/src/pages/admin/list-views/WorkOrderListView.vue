<template>
    <div class="flex h-full w-full flex-col">
        <ListView entity="work-orders" :enable-default-actions="canCreate" :model="WorkOrder" />
    </div>
</template>

<script setup lang="ts">
    import { computed } from 'vue';
    import ListView from '@/components/list-views/ListView.vue';
    import WorkOrder from '@/models/field-service/WorkOrder.ts';
    import { useAuthStore } from '@/stores/auth';

    const canCreate = computed(() => useAuthStore().hasPermission('create work_orders'));
</script>
