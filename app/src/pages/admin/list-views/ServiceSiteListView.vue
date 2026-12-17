<template>
    <div class="flex h-full w-full flex-col">
        <ListView entity="service-sites" :enable-default-actions="canCreate" :model="ServiceSite" />
    </div>
</template>

<script setup lang="ts">
    import { computed } from 'vue';
    import ListView from '@/components/list-views/ListView.vue';
    import ServiceSite from '@/models/field-service/ServiceSite.ts';
    import { useAuthStore } from '@/stores/auth';

    const canCreate = computed(() => useAuthStore().hasPermission('create service_sites'));
</script>
