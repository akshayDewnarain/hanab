<template>
    <span :class="listViewScopeBadgeClass(kind)">
        <Icon :icon="LIST_VIEW_SCOPE_ICON[kind]" class="size-3" aria-hidden="true" />
        {{ label }}
    </span>
</template>

<script lang="ts" setup>
    import { computed } from 'vue';
    import { Icon } from '@iconify/vue';
    import { useI18n } from 'vue-i18n';
    import {
        LIST_VIEW_SCOPE_ICON,
        listViewScopeBadgeClass,
        type ListViewConfigKind,
    } from '@/modules/utils/listViewConfigUi';

    const props = defineProps<{
        kind: ListViewConfigKind;
    }>();

    const { t } = useI18n();
    const label = computed(() => {
        if (props.kind === 'global') return t('LIST_VIEW_SCOPE_GLOBAL');
        if (props.kind === 'personal') return t('LIST_VIEW_SCOPE_PERSONAL');
        return t('LIST_VIEW_GROUP_SYSTEM');
    });
</script>
