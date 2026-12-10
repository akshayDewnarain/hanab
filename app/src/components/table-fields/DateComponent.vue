<template>
    <span class="inline-flex items-center gap-1.5 text-sm text-list-text-muted tabular-nums">
        <Icon class="size-3.5 shrink-0" icon="material-symbols:calendar-today-outline-rounded" aria-hidden="true" />
        {{ formattedDate }}
    </span>
</template>

<script lang="ts" setup>
    import { Icon } from '@iconify/vue';
    import dayjs from 'dayjs';
    import { computed } from 'vue';

    defineOptions({ name: 'DateComponent' });

    const props = defineProps<{
        value: string;
        options?: Record<string, string>;
    }>();

    const formattedDate = computed(() => {
        if (!props.value) return '—';
        const format = props.options?.format ?? 'DD MMM YYYY HH:mm';
        const parsed = dayjs(props.value);
        return parsed.isValid() ? parsed.format(format) : '—';
    });
</script>
