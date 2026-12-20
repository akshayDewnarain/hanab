<template>
    <div class="flex h-full w-full flex-col">
        <ListView create-label="SERVICE_REQUEST_NEW" entity="service-requests" :enable-default-actions="canCreate" :model="ServiceRequest" />
    </div>
</template>

<script setup lang="ts">
    import { computed } from 'vue';
    import ListView from '@/components/list-views/ListView.vue';
    import ServiceRequest from '@/models/field-service/ServiceRequest.ts';
    import { useAuthStore } from '@/stores/auth';

    const canCreate = computed(() => useAuthStore().hasPermission('create service_requests'));
</script>
