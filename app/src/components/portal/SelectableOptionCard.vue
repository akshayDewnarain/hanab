<template>
    <label
        class="flex h-full cursor-pointer flex-col gap-3 rounded-2xl border p-4 transition hover:border-primary/50 focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-primary"
        :class="selected ? 'border-primary bg-primary-light' : 'border-list-border bg-list-surface'"
    >
        <span class="flex items-start justify-between gap-3">
            <span class="grid size-10 place-items-center rounded-xl bg-list-canvas text-primary" aria-hidden="true">
                <Icon :icon="icon" class="size-5" />
            </span>
            <input
                class="mt-1 size-4 accent-primary"
                type="radio"
                :name="name"
                :value="value"
                :checked="selected"
                @change="$emit('select', value)"
            />
        </span>
        <span>
            <span class="block text-sm font-semibold text-list-text">{{ title }}</span>
            <span class="mt-1 block text-sm leading-5 text-list-text-muted">{{ description }}</span>
        </span>
    </label>
</template>

<script lang="ts" setup>
    import { Icon } from '@iconify/vue';

    defineOptions({ name: 'selectable-option-card' });

    defineProps<{
        name: string;
        value: string;
        title: string;
        description: string;
        icon: string;
        selected: boolean;
    }>();

    defineEmits<{
        select: [value: string];
    }>();
</script>
