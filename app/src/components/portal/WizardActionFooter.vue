<template>
    <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-list-border pt-4">
        <button
            type="button"
            class="inline-flex h-10 cursor-pointer items-center gap-2 rounded-lg border border-list-border bg-list-surface px-4 text-sm font-semibold text-list-text focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
            @click="$emit('secondary')"
        >
            <Icon v-if="secondaryIcon" :icon="secondaryIcon" class="size-4" aria-hidden="true" />
            {{ secondaryLabel }}
        </button>
        <button
            type="button"
            class="inline-flex h-10 cursor-pointer items-center gap-2 rounded-lg bg-primary px-4 text-sm font-semibold text-on-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary disabled:cursor-not-allowed disabled:opacity-60"
            :disabled="primaryDisabled"
            @click="$emit('primary')"
        >
            <Icon v-if="busy" icon="material-symbols:progress-activity" class="size-4 animate-spin" aria-hidden="true" />
            {{ primaryLabel }}
            <Icon v-if="primaryIcon && !busy" :icon="primaryIcon" class="size-4" aria-hidden="true" />
        </button>
    </div>
</template>

<script lang="ts" setup>
    import { Icon } from '@iconify/vue';

    defineOptions({ name: 'wizard-action-footer' });

    defineProps<{
        secondaryLabel: string;
        primaryLabel: string;
        secondaryIcon?: string;
        primaryIcon?: string;
        primaryDisabled?: boolean;
        busy?: boolean;
    }>();

    defineEmits<{
        secondary: [];
        primary: [];
    }>();
</script>
