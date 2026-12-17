<template>
    <div class="flex h-full w-full flex-col">
        <ListView entity="customers" :enable-default-actions="canCreate" :model="Customer" />
    </div>
</template>

<script setup lang="ts">
    import { computed } from 'vue';
    import ListView from '@/components/list-views/ListView.vue';
    import Customer from '@/models/field-service/Customer.ts';
    import { useAuthStore } from '@/stores/auth';

    const canCreate = computed(() => useAuthStore().hasPermission('create customers'));
</script>
