<template>
    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold" :class="toneClass">
        {{ t('GENERAL_' + status.toUpperCase()) }}
    </span>
</template>

<script lang="ts" setup>
    import { computed } from 'vue';
    import { useI18n } from 'vue-i18n';

    const props = defineProps<{
        status: string;
    }>();

    const { t } = useI18n();
    const toneClass = computed(() => {
        if (props.status === 'handled') return 'bg-success-light text-success';
        if (props.status === 'in_review') return 'bg-warning-light text-warning';
        return 'bg-primary-light text-primary';
    });
</script>
