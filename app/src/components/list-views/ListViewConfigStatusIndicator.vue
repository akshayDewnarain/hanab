<template>
    <span
        class="inline-flex items-center gap-1 rounded-full px-1.5 py-0.5 text-[10px] font-semibold"
        :class="toneClass"
    >
        <span v-if="kind === 'modified'" class="size-1.5 rounded-full bg-list-view-modified-fg" aria-hidden="true" />
        <Icon v-else-if="icon" :icon="icon" class="size-3" aria-hidden="true" />
        {{ label }}
    </span>
</template>

<script lang="ts" setup>
    import { computed } from 'vue';
    import { Icon } from '@iconify/vue';
    import { useI18n } from 'vue-i18n';

    const props = defineProps<{
        kind: 'active' | 'default' | 'modified' | 'readonly';
    }>();

    const { t } = useI18n();
    const label = computed(() => {
        if (props.kind === 'active') return t('LIST_VIEW_ACTIVE');
        if (props.kind === 'default') return t('LIST_VIEW_DEFAULT');
        if (props.kind === 'modified') return t('LIST_VIEW_MODIFIED');
        return t('LIST_VIEW_READ_ONLY');
    });
    const icon = computed(() => {
        if (props.kind === 'active') return 'material-symbols:check-circle-outline-rounded';
        if (props.kind === 'default') return 'material-symbols:star-rounded';
        if (props.kind === 'readonly') return 'material-symbols:lock-outline';
        return '';
    });
    const toneClass = computed(() => {
        if (props.kind === 'active') return 'bg-list-view-active-bg text-list-view-active-fg';
        if (props.kind === 'default') return 'bg-list-view-modified-bg text-list-view-default';
        if (props.kind === 'modified') return 'bg-list-view-modified-bg text-list-view-modified-fg';
        return 'bg-list-view-system-bg text-list-view-system-fg';
    });
</script>
